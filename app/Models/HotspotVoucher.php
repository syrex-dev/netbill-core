<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HotspotVoucher extends Model
{
    protected $fillable = [
        'batch_id',
        'router_id',
        'voucher_package_id',
        'reseller_id',
        'username',
        'password',
        'status',
        'price',
        'reseller_price',
        'expires_at',
        'sold_at',
        'used_at',
        'router_synced',
        'router_sync_error',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'reseller_price' => 'integer',
            'expires_at' => 'datetime',
            'sold_at' => 'datetime',
            'used_at' => 'datetime',
            'router_synced' => 'boolean',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(VoucherBatch::class, 'batch_id');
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

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'available' => 'Tersedia',
            'sold' => 'Terjual',
            'used' => 'Terpakai',
            'expired' => 'Kedaluwarsa',
            'disabled' => 'Nonaktif',
            default => $this->status,
        };
    }
}
