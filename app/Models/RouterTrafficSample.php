<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterTrafficSample extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'router_id',
        'interface_name',
        'rx_bytes',
        'tx_bytes',
        'rx_delta_bytes',
        'tx_delta_bytes',
        'rx_bps',
        'tx_bps',
        'sampled_at',
    ];

    protected function casts(): array
    {
        return [
            'rx_bytes' => 'integer',
            'tx_bytes' => 'integer',
            'rx_delta_bytes' => 'integer',
            'tx_delta_bytes' => 'integer',
            'rx_bps' => 'integer',
            'tx_bps' => 'integer',
            'sampled_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
