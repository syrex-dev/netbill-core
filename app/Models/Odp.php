<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Odp extends Model
{
    protected $fillable = [
        'code',
        'name',
        'area_id',
        'total_ports',
        'latitude',
        'longitude',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'total_ports' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function getUsedPortsAttribute(): int
    {
        return $this->customers()
            ->whereIn('status', [CustomerStatus::Active->value, CustomerStatus::Isolated->value])
            ->count();
    }

    public function getAvailablePortsAttribute(): int
    {
        return max(0, (int) $this->total_ports - $this->used_ports);
    }
}
