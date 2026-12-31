<?php

namespace App\Models;

use App\Support\SequenceGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VoucherBatch extends Model
{
    protected $fillable = [
        'code',
        'router_id',
        'voucher_package_id',
        'reseller_id',
        'quantity',
        'unit_price',
        'unit_reseller_price',
        'created_by',
        'notes',
        'synced_to_router',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price' => 'integer',
            'unit_reseller_price' => 'integer',
            'synced_to_router' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VoucherBatch $batch): void {
            if (blank($batch->code)) {
                $batch->code = SequenceGenerator::nextVoucherBatchCode();
            }
        });
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(VoucherPackage::class, 'voucher_package_id');
    }

    public function reseller(): BelongsTo
    {
        return $this->belongsTo(VoucherReseller::class, 'reseller_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(HotspotVoucher::class, 'batch_id');
    }
}
