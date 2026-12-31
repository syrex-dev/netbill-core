<?php

namespace App\Models;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportDuplicateMode;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'file_name',
        'file_path',
        'duplicate_mode',
        'status',
        'mapping',
        'total',
        'success',
        'updated',
        'skipped',
        'failed',
        'warnings',
        'error_report_path',
        'summary',
        'user_id',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'duplicate_mode' => ImportDuplicateMode::class,
            'status' => ImportBatchStatus::class,
            'mapping' => 'array',
            'summary' => 'array',
            'total' => 'integer',
            'success' => 'integer',
            'updated' => 'integer',
            'skipped' => 'integer',
            'failed' => 'integer',
            'warnings' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
