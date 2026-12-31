<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerTrafficSample extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'router_id',
        'rx_bytes',
        'tx_bytes',
        'rx_delta_bytes',
        'tx_delta_bytes',
        'sampled_at',
    ];

    protected function casts(): array
    {
        return [
            'rx_bytes' => 'integer',
            'tx_bytes' => 'integer',
            'rx_delta_bytes' => 'integer',
            'tx_delta_bytes' => 'integer',
            'sampled_at' => 'datetime',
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
