<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouterAlert extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'router_id',
        'type',
        'severity',
        'message',
        'affected_count',
        'channel',
        'notified',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'affected_count' => 'integer',
            'notified' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }
}
