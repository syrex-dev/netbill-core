<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'router_id',
        'customer_id',
        'pppoe_username',
        'action',
        'simulated',
        'result',
        'message',
        'executed_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'simulated' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }
}
