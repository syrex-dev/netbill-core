<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringHeartbeat extends Model
{
    protected $primaryKey = 'check_key';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'check_key',
        'last_run_at',
        'last_status',
        'last_message',
        'updated_at',
    ];

    protected function casts(): array
    {
        return [
            'last_run_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public static function touchKey(string $key, string $status = 'ok', ?string $message = null): self
    {
        $now = now();

        return static::query()->updateOrCreate(
            ['check_key' => $key],
            [
                'last_run_at' => $now,
                'last_status' => $status,
                'last_message' => $message,
                'updated_at' => $now,
            ],
        );
    }
}
