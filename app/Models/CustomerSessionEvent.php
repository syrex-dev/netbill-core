<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerSessionEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'router_id',
        'pppoe_username',
        'event',
        'ip_address',
        'caller_id',
        'uptime',
        'rx_bytes',
        'tx_bytes',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'rx_bytes' => 'integer',
            'tx_bytes' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
