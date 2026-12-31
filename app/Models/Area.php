<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Area extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'rt',
        'rw',
        'odp',
        'description',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'rt', 'rw', 'odp', 'description'])
            ->logOnlyDirty()
            ->useLogName('area');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function odps(): HasMany
    {
        return $this->hasMany(Odp::class);
    }

    public function collectors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'area_user');
    }

    public function getDisplayNameAttribute(): string
    {
        $parts = [$this->name];

        if ($this->rt || $this->rw) {
            $rt = $this->rt ? "RT {$this->rt}" : '';
            $rw = $this->rw ? "RW {$this->rw}" : '';
            $parts[] = trim("{$rt}/{$rw}", '/');
        }

        if ($this->odp) {
            $parts[] = "ODP {$this->odp}";
        }

        return implode(' - ', $parts);
    }
}
