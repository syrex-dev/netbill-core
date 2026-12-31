<?php

namespace App\Console\Commands;

use App\Services\WhatsApp\WhatsAppMessageService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class QueueWhatsAppRemindersCommand extends Command
{
    protected $signature = 'whatsapp:queue-reminders {--date= : Tanggal acuan (YYYY-MM-DD)}';

    protected $description = 'Masukkan pengingat tagihan WhatsApp (tagihan baru, H-3, hari H, H+3) ke antrean';

    public function handle(WhatsAppMessageService $service): int
    {
        $asOf = $this->option('date') ? CarbonImmutable::parse((string) $this->option('date')) : null;
        $result = $service->queueInvoiceReminders($asOf);

        $this->info("Selesai: {$result['queued']} pesan dimasukkan ke antrean, {$result['skipped']} dilewati.");

        return self::SUCCESS;
    }
}
