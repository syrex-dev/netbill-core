<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppGateway;
use App\Enums\InvoiceStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\Ticket;
use App\Support\Money;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

class WhatsAppAutoReplyService
{
    public function __construct(
        private readonly WhatsAppGateway $whatsapp,
    ) {}

    /**
     * Tangani pesan masuk dari webhook WAHA:
     * - "cek tagihan" => kirim ringkasan tagihan belum lunas
     * - "lapor gangguan <pesan>" => buat tiket gangguan & balas nomor tiket
     *
     * @param  array<string, mixed>  $payload
     * @return array{replied: bool, action: ?string, message: ?string}
     */
    public function handleIncoming(array $payload): array
    {
        if ((string) ($payload['event'] ?? '') !== 'message') {
            return ['replied' => false, 'action' => null, 'message' => null];
        }

        $data = (array) ($payload['payload'] ?? []);
        if (! empty($data['fromMe'])) {
            return ['replied' => false, 'action' => null, 'message' => null];
        }

        $from = (string) ($data['from'] ?? '');
        if ($from === '' || str_contains($from, '@g.us')) {
            return ['replied' => false, 'action' => null, 'message' => null];
        }

        // S2: Jangan mengubah identifier @lid menjadi nomor telepon palsu; gunakan alt JID bila tersedia dari WAHA
        if (str_ends_with(strtolower($from), '@lid')) {
            $altJid = (string) (
                $data['fromAlt']
                ?? $data['participantAlt']
                ?? data_get($data, '_data.key.remoteJidAlt')
                ?? data_get($data, '_data.key.participantAlt')
                ?? ''
            );

            if ($altJid === '' || str_ends_with(strtolower($altJid), '@lid')) {
                return ['replied' => false, 'action' => 'ignored_lid', 'message' => null];
            }

            $from = $altJid;
        }

        $rawPhone = preg_replace('/@(c\.us|s\.whatsapp\.net)$/i', '', $from) ?? '';
        $phone = PhoneNormalizer::normalize($rawPhone);
        $text = trim((string) ($data['body'] ?? ''));

        if ($phone === '' || $text === '') {
            return ['replied' => false, 'action' => null, 'message' => null];
        }

        // S2: Batasi balasan otomatis maks 5 pesan per menit per nomor pengirim
        $rateKey = "wa_autoreply:{$phone}";
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            return ['replied' => false, 'action' => 'rate_limited', 'message' => null];
        }
        RateLimiter::hit($rateKey, 60);

        $lower = Str::lower($text);
        $customer = Customer::query()->where('phone', $phone)->orderBy('id')->first();
        $businessName = (string) Setting::getValue('business.name', 'TantriCell');

        if (str_contains($lower, 'cek tagihan')) {
            if (! $customer) {
                $reply = "Halo, nomor Anda belum terdaftar sebagai pelanggan {$businessName}. Silakan hubungi admin untuk informasi lebih lanjut.";
            } else {
                $openInvoices = Invoice::query()
                    ->where('customer_id', $customer->id)
                    ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
                    ->orderBy('due_date')
                    ->get();

                if ($openInvoices->isEmpty()) {
                    $reply = "Halo *{$customer->name}* ({$customer->code}), saat ini tidak ada tagihan belum lunas. Terima kasih!";
                } else {
                    $lines = ["Halo *{$customer->name}* ({$customer->code}), berikut tagihan belum lunas Anda:"];
                    $grandTotal = 0;
                    foreach ($openInvoices as $inv) {
                        $rem = $inv->remaining_amount;
                        $grandTotal += $rem;
                        $lines[] = "- {$inv->number} ({$inv->period}): ".Money::formatRupiah($rem).' (JT: '.$inv->due_date?->format('d/m/Y').')';
                    }
                    $lines[] = "\nTotal: *".Money::formatRupiah($grandTotal).'*';
                    $lines[] = 'Bayar lewat kolektor door-to-door atau konfirmasi transfer di: '.url('/portal');
                    $reply = implode("\n", $lines);
                }
            }

            $this->safeSend($phone, $reply);

            return ['replied' => true, 'action' => 'check_invoice', 'message' => $reply];
        }

        if (str_starts_with($lower, 'lapor gangguan') || str_starts_with($lower, 'lapor ')) {
            if (! $customer) {
                $reply = "Maaf, nomor Anda belum terdaftar di {$businessName} sehingga tiket otomatis belum dapat dibuat. Silakan hubungi admin.";
                $this->safeSend($phone, $reply);

                return ['replied' => true, 'action' => 'report_unregistered', 'message' => $reply];
            }

            $desc = trim((string) preg_replace('/^lapor(\s+gangguan)?\s*:?\s*/i', '', $text));
            if ($desc === '') {
                $reply = "Mohon sertakan keluhan Anda. Contoh:\n*lapor gangguan lampu LOS merah*";
                $this->safeSend($phone, $reply);

                return ['replied' => true, 'action' => 'report_incomplete', 'message' => $reply];
            }

            $recentDuplicate = Ticket::query()
                ->where('customer_id', $customer->id)
                ->where('description', $desc)
                ->where('created_at', '>=', now()->subMinutes(5))
                ->orderByDesc('id')
                ->first();

            if ($recentDuplicate) {
                $reply = "Laporan gangguan Anda sebelumnya sudah tercatat dengan kode tiket *{$recentDuplicate->code}*. Tim teknisi kami sedang menindaklanjuti.";
                $this->safeSend($phone, $reply);

                return ['replied' => true, 'action' => 'ticket_duplicate_skipped', 'message' => $reply];
            }

            $ticket = Ticket::query()->create([
                'customer_id' => $customer->id,
                'category' => 'Laporan WhatsApp',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::Open,
                'description' => $desc,
            ]);

            $reply = "Terima kasih *{$customer->name}*, laporan gangguan Anda sudah tercatat dengan kode tiket *{$ticket->code}*.\nTim teknisi kami akan segera menindaklanjuti.";
            $this->safeSend($phone, $reply);

            return ['replied' => true, 'action' => 'ticket_created', 'message' => $reply];
        }

        return ['replied' => false, 'action' => null, 'message' => null];
    }

    private function safeSend(string $phone, string $body): void
    {
        try {
            $this->whatsapp->sendText($phone, $body);
        } catch (Throwable) {
            // Jangan gagalkan respons webhook jika pengiriman balasan sementara error
        }
    }
}
