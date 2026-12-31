<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Router extends Model
{
    use HasFactory, LogsActivity;

    protected $attributes = [
        'port' => 8729,
        'winbox_port' => 8291,
        'use_ssl' => true,
        'verify_ssl' => false,
        'read_only' => true,
        'is_active' => true,
        'managed_comment_prefix' => 'TantriCell',
    ];

    protected $fillable = [
        'name',
        'host',
        'port',
        'winbox_port',
        'use_ssl',
        'verify_ssl',
        'username',
        'password',
        'isolation_profile',
        'managed_comment_prefix',
        'is_active',
        'read_only',
        'last_checked_at',
        'last_status',
        'last_identity',
        'last_routeros_version',
        'last_board_name',
        'last_architecture',
        'last_uptime',
        'last_cpu_load',
        'last_free_memory',
        'last_total_memory',
        'last_error',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'port' => 'integer',
            'winbox_port' => 'integer',
            'use_ssl' => 'boolean',
            'verify_ssl' => 'boolean',
            'password' => 'encrypted',
            'is_active' => 'boolean',
            'read_only' => 'boolean',
            'last_checked_at' => 'datetime',
            'last_cpu_load' => 'integer',
            'last_free_memory' => 'integer',
            'last_total_memory' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'host', 'port', 'use_ssl', 'is_active', 'read_only', 'isolation_profile'])
            ->logOnlyDirty()
            ->useLogName('router');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RouterLog::class);
    }

    public function trafficSamples(): HasMany
    {
        return $this->hasMany(RouterTrafficSample::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(RouterAlert::class);
    }

    public function backups(): HasMany
    {
        return $this->hasMany(RouterBackup::class);
    }

    public function sessionEvents(): HasMany
    {
        return $this->hasMany(CustomerSessionEvent::class);
    }

    public function getWinboxAddressAttribute(): string
    {
        $port = (int) ($this->winbox_port ?: 8291);

        return $port === 8291 ? $this->host : "{$this->host}:{$port}";
    }

    public function getFormattedStatusAttribute(): string
    {
        return match ($this->last_status) {
            'online' => 'Online',
            'simulated' => 'Simulasi',
            'offline' => 'Offline',
            default => 'Belum diuji',
        };
    }

    public function getMemorySummaryAttribute(): ?string
    {
        if (! $this->last_total_memory || $this->last_total_memory <= 0) {
            return null;
        }

        $used = max(0, $this->last_total_memory - (int) ($this->last_free_memory ?? 0));
        $totalMb = round($this->last_total_memory / 1048576, 1);
        $usedMb = round($used / 1048576, 1);
        $pct = round(($used / $this->last_total_memory) * 100);

        return "{$usedMb} / {$totalMb} MB ({$pct}%)";
    }
}
