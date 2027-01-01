<?php

namespace App\Services\WhatsApp;

use App\Enums\InvoiceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Setting;
use App\Support\Money;
use App\Support\PhoneNormalizer;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;

class WhatsAppMessageService
{
    public function renderTemplate(string $body, Customer $customer, ?Invoice $invoice = null): string
    {
        $replacements = [
            '{nama}' => $customer->name,
            '{periode}' => $invoice?->period ?? '-',
            '{total}' => $invoice ? Money::formatRupiah($invoice->remaining_amount > 0 ? $invoice->remaining_amount : $invoice->total) : '-',
            '{jatuh_tempo}' => $invoice?->due_date?->translatedFormat('d F Y') ?? '-',
            '{link_tagihan}' => $invoice ? $invoice->public_url : '-',
        ];

        return strtr($body, $replacements);
    }

    /**
     * Hitung jadwal pengiriman berikutnya dalam jam 08.00–20.00 WIB,
     * dengan jeda acak 8–20 detik dan menghormati batas harian.
     */
    public function calculateScheduledAt(?CarbonInterface $base = null): CarbonImmutable
    {
        $startHour = (string) Setting::getValue('whatsapp.send_start_hour', '08:00');
        $endHour = (string) Setting::getValue('whatsapp.send_end_hour', '20:00');
        $minDelay = max(0, (int) Setting::getValue('whatsapp.delay_min_seconds', 8));
        $maxDelay = max($minDelay, (int) Setting::getValue('whatsapp.delay_max_seconds', 20));
        $dailyLimit = max(1, (int) Setting::getValue('whatsapp.daily_limit', 200));

        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = $base ? CarbonImmutable::instance($base)->setTimezone($tz) : CarbonImmutable::now($tz);

        $lastQueued = Message::query()
            ->where('status', MessageStatus::Queued->value)
            ->whereNotNull('scheduled_at')
            ->max('scheduled_at');

        $cursor = $now;
        if ($lastQueued) {
            $lastDt = CarbonImmutable::parse($lastQueued, $tz);
            if ($lastDt->gt($cursor)) {
                $cursor = $lastDt;
            }
        }

        $delaySeconds = $minDelay === $maxDelay ? $minDelay : random_int($minDelay, $maxDelay);
        $candidate = $cursor->addSeconds($delaySeconds);

        // Pastikan berada di dalam jendela jam kirim [startHour, endHour] dan di bawah batas harian
        for ($i = 0; $i < 30; $i++) {
            $windowStart = $this->applyTime($candidate, $startHour);
            $windowEnd = $this->applyTime($candidate, $endHour);

            if ($candidate->lt($windowStart)) {
                $candidate = $windowStart->addSeconds($delaySeconds);
            } elseif ($candidate->gt($windowEnd)) {
                $candidate = $this->applyTime($candidate->addDay(), $startHour)->addSeconds($delaySeconds);
            }

            $dayCount = Message::query()
                ->whereNotIn('status', [MessageStatus::Cancelled->value, MessageStatus::Failed->value])
                ->whereDate('scheduled_at', $candidate->toDateString())
                ->count();

            if ($dayCount < $dailyLimit) {
                break;
            }

            $candidate = $this->applyTime($candidate->addDay(), $startHour)->addSeconds($delaySeconds);
        }

        return $candidate;
    }

    public function isWithinSendWindow(?CarbonInterface $at = null): bool
    {
        $tz = config('app.timezone', 'Asia/Jakarta');
        $now = $at ? CarbonImmutable::instance($at)->setTimezone($tz) : CarbonImmutable::now($tz);
        $startHour = (string) Setting::getValue('whatsapp.send_start_hour', '08:00');
        $endHour = (string) Setting::getValue('whatsapp.send_end_hour', '20:00');

        return $now->gte($this->applyTime($now, $startHour))
            && $now->lte($this->applyTime($now, $endHour));
    }

    public function enqueue(
        Customer $customer,
        MessageType $type,
        string $body,
        ?Invoice $invoice = null,
        ?MessageTemplate $template = null,
        ?string $idempotencyKey = null,
        ?int $createdBy = null,
        bool $dispatchImmediately = false,
    ): ?Message {
        // Hormati opt-out pengumuman (broadcast)
        if ($type === MessageType::Broadcast && $customer->broadcast_opt_out) {
            return null;
        }

        $phone = PhoneNormalizer::normalize($customer->phone);
        if ($phone === '') {
            return null;
        }

        if ($idempotencyKey !== null) {
            $exists = Message::query()->where('idempotency_key', $idempotencyKey)->exists();
            if ($exists) {
                return null;
            }
        }

        $scheduledAt = $dispatchImmediately ? CarbonImmutable::now() : $this->calculateScheduledAt();

        try {
            $message = Message::query()->create([
                'customer_id' => $customer->id,
                'invoice_id' => $invoice?->id,
                'template_id' => $template?->id,
                'type' => $type,
                'phone' => $phone,
                'body' => $body,
                'status' => MessageStatus::Queued,
                'idempotency_key' => $idempotencyKey,
                'scheduled_at' => $scheduledAt,
                'created_by' => $createdBy,
            ]);
        } catch (UniqueConstraintViolationException) {
            return null;
        }

        $job = SendWhatsAppMessageJob::dispatch($message->id);
        if (! $dispatchImmediately && $scheduledAt->isFuture()) {
            $job->delay($scheduledAt);
        }

        return $message;
    }

    /**
     * Antrekan pengingat otomatis H-3, Hari H, H+3, dan tagihan baru yang belum pernah dikirim.
     *
     * @return array{queued: int, skipped: int}
     */
    public function queueInvoiceReminders(?CarbonInterface $asOf = null): array
    {
        $today = $asOf ? CarbonImmutable::instance($asOf)->startOfDay() : CarbonImmutable::today();

        $templates = MessageTemplate::query()
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (MessageTemplate $t): string => $t->type->value);

        $queued = 0;
        $skipped = 0;

        Invoice::query()
            ->with('customer')
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
            ->chunkById(200, function ($invoices) use ($today, $templates, &$queued, &$skipped): void {
                foreach ($invoices as $invoice) {
                    if (! $invoice->customer || ! $invoice->due_date) {
                        $skipped++;

                        continue;
                    }

                    $diffDays = (int) $today->diffInDays(CarbonImmutable::instance($invoice->due_date)->startOfDay(), false);

                    $type = match ($diffDays) {
                        7 => MessageType::InvoiceCreated,
                        3 => MessageType::ReminderHMinus3,
                        0 => MessageType::ReminderDue,
                        -3 => MessageType::ReminderHPlus3,
                        default => null,
                    };

                    if (! $type) {
                        continue;
                    }

                    $template = $templates->get($type->value);
                    if (! $template) {
                        $skipped++;

                        continue;
                    }

                    $key = "invoice:{$invoice->id}:type:{$type->value}";
                    $body = $this->renderTemplate($template->body, $invoice->customer, $invoice);

                    $msg = $this->enqueue(
                        customer: $invoice->customer,
                        type: $type,
                        body: $body,
                        invoice: $invoice,
                        template: $template,
                        idempotencyKey: $key,
                    );

                    if ($msg) {
                        $queued++;
                    } else {
                        $skipped++;
                    }
                }
            });

        return [
            'queued' => $queued,
            'skipped' => $skipped,
        ];
    }

    /**
     * Perbarui status pesan berdasarkan webhook message.ack dari WAHA.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload): bool
    {
        $event = (string) ($payload['event'] ?? '');
        if ($event !== 'message.ack') {
            return false;
        }

        $data = (array) ($payload['payload'] ?? []);
        $gatewayId = $data['id'] ?? null;
        if (is_array($gatewayId)) {
            $gatewayId = $gatewayId['_serialized'] ?? ($gatewayId['id'] ?? null);
        }

        if (! $gatewayId) {
            return false;
        }

        $message = Message::query()->where('gateway_id', (string) $gatewayId)->first();
        if (! $message) {
            return false;
        }

        $ack = $data['ack'] ?? ($data['ackName'] ?? null);
        $targetStatus = match (true) {
            in_array($ack, [-1, 'ERROR'], true) => MessageStatus::Failed,
            in_array($ack, [1, 'SERVER'], true) => MessageStatus::Sent,
            in_array($ack, [2, 'DEVICE'], true) => MessageStatus::Delivered,
            in_array($ack, [3, 4, 'READ', 'PLAYED'], true) => MessageStatus::Read,
            default => null,
        };

        if (! $targetStatus) {
            return false;
        }

        // Progresi status monotonik agar event terlambat tidak menurunkan status Read -> Sent
        $rank = [
            MessageStatus::Queued->value => 0,
            MessageStatus::Sent->value => 1,
            MessageStatus::Delivered->value => 2,
            MessageStatus::Read->value => 3,
            MessageStatus::Failed->value => 99,
            MessageStatus::Cancelled->value => 99,
        ];

        $currentRank = $rank[$message->status->value] ?? 0;
        $targetRank = $rank[$targetStatus->value] ?? 0;

        if ($targetRank <= $currentRank && $targetStatus !== MessageStatus::Failed) {
            return true;
        }

        $updates = ['status' => $targetStatus];
        if ($targetStatus === MessageStatus::Sent && $message->sent_at === null) {
            $updates['sent_at'] = now();
        } elseif ($targetStatus === MessageStatus::Delivered && $message->delivered_at === null) {
            $updates['delivered_at'] = now();
        } elseif ($targetStatus === MessageStatus::Read && $message->read_at === null) {
            $updates['delivered_at'] = $message->delivered_at ?? now();
            $updates['read_at'] = now();
        }

        $message->update($updates);

        return true;
    }

    private function applyTime(CarbonImmutable $date, string $hhmm): CarbonImmutable
    {
        [$hour, $minute] = array_pad(explode(':', trim($hhmm)), 2, '0');

        return $date->setTime((int) $hour, (int) $minute, 0);
    }
}
