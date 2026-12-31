<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Payment extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'receipt_number',
        'customer_id',
        'amount',
        'unallocated_amount',
        'method',
        'proof_path',
        'received_by',
        'paid_at',
        'notes',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'unallocated_amount' => 'integer',
            'method' => PaymentMethod::class,
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['receipt_number', 'customer_id', 'amount', 'method', 'voided_at', 'void_reason'])
            ->logOnlyDirty()
            ->useLogName('payment');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function getFormattedAmountAttribute(): string
    {
        return Money::formatRupiah($this->amount);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value])) {
            return $query;
        }

        if ($user->isCollectorOnly()) {
            $areaIds = $user->assignedAreas()->pluck('areas.id');

            return $query->whereHas('customer', fn (Builder $q) => $q->whereIn('area_id', $areaIds));
        }

        if ($user->can('payments.record') || $user->can('payments.record_cash')) {
            if ($user->isAreaScoped()) {
                $areaIds = $user->assignedAreas()->pluck('areas.id');

                return $query->whereHas('customer', fn (Builder $q) => $q->whereIn('area_id', $areaIds));
            }

            return $query;
        }

        return $query->whereRaw('1 = 0');
    }
}
