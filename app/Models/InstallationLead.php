<?php

namespace App\Models;

use App\Support\PhoneNormalizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InstallationLead extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'address',
        'area_id',
        'package_id',
        'latitude',
        'longitude',
        'notes',
        'status',
        'scheduled_at',
        'technician_id',
        'registered_by',
        'collector_id',
        'customer_id',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'scheduled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (InstallationLead $lead): void {
            $lead->phone = PhoneNormalizer::normalize($lead->phone);
        });
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'new' => 'Pendaftar Baru',
            'scheduled' => 'Dijadwalkan',
            'installed' => 'Terpasang',
            'cancelled' => 'Batal',
            default => $this->status,
        };
    }
}
