<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Setting;
use App\Models\VoucherBatch;
use Illuminate\View\View;

class HotspotBatchPrintController extends Controller
{
    public function __invoke(VoucherBatch $batch): View
    {
        abort_unless(auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false, 403);

        $batch->load(['package', 'reseller', 'vouchers' => fn ($q) => $q->orderBy('id')]);

        return view('hotspot.print-batch', [
            'batch' => $batch,
            'businessName' => (string) Setting::getValue('business.name', 'TantriCell'),
        ]);
    }
}
