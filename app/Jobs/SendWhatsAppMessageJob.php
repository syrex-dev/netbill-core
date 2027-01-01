<?php

namespace App\Jobs;

use App\Contracts\WhatsAppGateway;
use App\Enums\InvoiceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Models\Message;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendWhatsAppMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** @var list<int> */
    public array $backoff = [60];

    public int $timeout = 60;

    public function __construct(
        public int $messageId,
    ) {}

    public function handle(WhatsAppGateway $gateway): void
    {
        $message = Message::query()->with(['invoice', 'customer'])->find($this->messageId);
        if (! $message || $message->status !== MessageStatus::Queued) {
            return;
        }

        // Aturan #8: batal otomatis bila pengingat tagihan ternyata sudah lunas / dibatalkan
        if (
            $message->type->isInvoiceReminder()
            && $message->invoice
            && in_array($message->invoice->status, [InvoiceStatus::Paid, InvoiceStatus::Cancelled], true)
        ) {
            $message->update([
                'status' => MessageStatus::Cancelled,
                'error' => 'Dibatalkan otomatis karena tagihan sudah lunas atau dibatalkan.',
            ]);

            return;
        }

        // Hormati opt-out pengumuman jika diubah setelah pesan masuk antrean
        if ($message->type === MessageType::Broadcast && $message->customer?->broadcast_opt_out) {
            $message->update([
                'status' => MessageStatus::Cancelled,
                'error' => 'Dibatalkan karena pelanggan berhenti menerima pengumuman.',
            ]);

            return;
        }

        // S1: Jangan kirim pesan antrean secara beruntun di luar jam kirim (mis. setelah worker mati semalaman)
        $waService = app(\App\Services\WhatsApp\WhatsAppMessageService::class);
        if (! $waService->isWithinSendWindow()) {
            $nextSlot = $waService->calculateScheduledAt();
            $message->update(['scheduled_at' => $nextSlot]);
            $delaySeconds = max(60, (int) now()->diffInSeconds($nextSlot, false));
            $this->release($delaySeconds);

            return;
        }

        $message->increment('attempts');

        $result = $gateway->sendText($message->phone, $message->body);

        if ($result['success']) {
            $message->update([
                'status' => MessageStatus::Sent,
                'gateway_id' => $result['gateway_id'],
                'sent_at' => now(),
                'error' => null,
            ]);

            return;
        }

        $errorMessage = $result['error'] ?? 'Gagal mengirim pesan WhatsApp.';

        // AUD-06: retry otomatis bila masih ada sisa percobaan
        if ($this->attempts() < $this->tries) {
            $message->update(['error' => $errorMessage]);
            $this->release($this->backoff[0] ?? 60);

            return;
        }

        $message->update([
            'status' => MessageStatus::Failed,
            'error' => $errorMessage,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Message::query()
            ->whereKey($this->messageId)
            ->where('status', MessageStatus::Queued->value)
            ->update([
                'status' => MessageStatus::Failed,
                'error' => $exception?->getMessage() ?? 'Gagal mengirim pesan setelah batas percobaan.',
            ]);
    }
}
