<?php

namespace App\Models;

use App\Enums\CollectorDepositStatus;
use App\Support\SequenceGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class CollectorDeposit extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'code',
        'collector_id',
        'received_by',
        'recorded_by',
        'entry_source',
        'amount',
        'expected_cash_amount',
        'method',
        'proof_path',
        'status',
        'deposited_at',
        'verified_at',
        'notes',
        'reject_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'expected_cash_amount' => 'integer',
            'status' => CollectorDepositStatus::class,
            'deposited_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CollectorDeposit $deposit): void {
            if (blank($deposit->code)) {
                $deposit->code = SequenceGenerator::nextCollectorDepositCode($deposit->deposited_at);
            }
            if ($deposit->deposited_at === null) {
                $deposit->deposited_at = now();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['collector_id', 'amount', 'method', 'status', 'received_by', 'entry_source', 'reject_reason'])
            ->logOnlyDirty()
            ->useLogName('collector_deposit');
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function sourceLabel(): string
    {
        return $this->entry_source === 'admin_manual'
            ? 'Input Admin/Owner'
            : 'Via HP Kolektor';
    }

    public function methodLabel(): string
    {
        return $this->method === 'transfer' ? 'Transfer' : 'Tunai';
    }
}
