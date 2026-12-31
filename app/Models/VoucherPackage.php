<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VoucherPackage extends Model
{
    protected $fillable = [
        'name',
        'mikrotik_profile',
        'duration_hours',
        'validity_days',
        'price',
        'reseller_price',
        'speed_label',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'duration_hours' => 'integer',
            'validity_days' => 'integer',
            'price' => 'integer',
            'reseller_price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(VoucherBatch::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(HotspotVoucher::class);
    }

    public function getDurationLabelAttribute(): string
    {
        if ($this->duration_hours >= 24 && $this->duration_hours % 24 === 0) {
            return ($this->duration_hours / 24).' Hari';
        }

        return "{$this->duration_hours} Jam";
    }
}
