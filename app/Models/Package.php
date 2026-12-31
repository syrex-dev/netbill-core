<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Package extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'speed_mbps',
        'price',
        'pppoe_profile',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'speed_mbps' => 'integer',
            'price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'speed_mbps', 'price', 'pppoe_profile', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('package');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function getFormattedPriceAttribute(): string
    {
        return Money::formatRupiah($this->price);
    }
}
