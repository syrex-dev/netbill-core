<?php

namespace App\Console\Commands;

use App\Services\Hotspot\HotspotVoucherService;
use Illuminate\Console\Command;

class ExpireHotspotVouchersCommand extends Command
{
    protected $signature = 'hotspot:expire-vouchers';

    protected $description = 'Tandai voucher hotspot yang telah melewati masa aktif sebagai kedaluwarsa.';

    public function handle(HotspotVoucherService $service): int
    {
        $count = $service->expireOverdueVouchers();
        $this->info("Voucher kedaluwarsa diperbarui: {$count}");

        return self::SUCCESS;
    }
}
