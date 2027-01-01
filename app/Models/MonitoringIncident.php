<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MonitoringIncident extends Model
{
    protected $fillable = [
        'incident_key',
        'category',
        'severity',
        'status',
        'router_id',
        'odp_id',
        'area_id',
        'customer_id',
        'location_label',
        'affected_count',
        'affected_customers',
        'suspected_cause',
        'consecutive_hits',
        'consecutive_ok',
        'first_seen_at',
        'opened_at',
        'last_seen_at',
        'recovered_at',
        'duration_seconds',
        'ticket_id',
        'last_notified_at',
        'recovery_notified_at',
    ];

    protected function casts(): array
    {
        return [
            'affected_count' => 'integer',
            'affected_customers' => 'array',
            'consecutive_hits' => 'integer',
            'consecutive_ok' => 'integer',
            'duration_seconds' => 'integer',
            'first_seen_at' => 'datetime',
            'opened_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'recovered_at' => 'datetime',
            'last_notified_at' => 'datetime',
            'recovery_notified_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function odp(): BelongsTo
    {
        return $this->belongsTo(Odp::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function categoryLabel(): string
    {
        return match ($this->category) {
            'router_offline' => 'Router Offline',
            'wan_down' => 'Internet Utama (WAN) Mati',
            'netwatch_down' => 'Perangkat Netwatch Down',
            'odp_down' => 'Gangguan Massal ODP',
            'area_down' => 'Gangguan Massal Area',
            'flapping_customer' => 'Pelanggan Putus-Nyambung (Flapping)',
            'flapping_odp' => 'Flapping Massal ODP',
            'router_cpu' => 'CPU Router Tinggi',
            'router_temp' => 'Suhu Router Tinggi',
            'router_voltage' => 'Voltase Router Abnormal',
            'olt_pon_down' => 'Port PON OLT Mati',
            'olt_optical_bad' => 'Redaman ONT Buruk',
            'watchdog_stale' => 'Pengecekan Aplikasi Terhenti',
            default => ucfirst(str_replace('_', ' ', $this->category)),
        };
    }
}
