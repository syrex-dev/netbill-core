<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VoucherReseller extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'address',
        'commission_percent',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'commission_percent' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (VoucherReseller $reseller): void {
            $reseller->phone = PhoneNormalizer::normalize($reseller->phone);
        });
    }

    public function batches(): HasMany
    {
        return $this->hasMany(VoucherBatch::class, 'reseller_id');
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(HotspotVoucher::class, 'reseller_id');
    }
}
