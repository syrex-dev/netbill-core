<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\UserRole;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Invoice extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'number',
        'customer_id',
        'type',
        'period',
        'due_date',
        'subtotal',
        'discount_amount',
        'total',
        'paid_amount',
        'credit_applied_amount',
        'status',
        'public_token',
        'issued_at',
        'notes',
        'voided_at',
        'void_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => InvoiceType::class,
            'due_date' => 'date',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'credit_applied_amount' => 'integer',
            'status' => InvoiceStatus::class,
            'issued_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice): void {
            if (blank($invoice->public_token)) {
                $invoice->public_token = Str::random(40);
            }

            if ($invoice->issued_at === null) {
                $invoice->issued_at = now();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['status', 'total', 'paid_amount', 'due_date', 'voided_at', 'void_reason'])
            ->logOnlyDirty()
            ->useLogName('invoice');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function getRemainingAmountAttribute(): int
    {
        if ($this->status === InvoiceStatus::Cancelled) {
            return 0;
        }

        return max(0, (int) $this->total - (int) $this->paid_amount);
    }

    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, [InvoiceStatus::Unpaid, InvoiceStatus::Partial], true)
            && $this->due_date !== null
            && $this->due_date->lt(today());
    }

    public function getFormattedTotalAttribute(): string
    {
        return Money::formatRupiah($this->total);
    }

    public function getFormattedRemainingAttribute(): string
    {
        return Money::formatRupiah($this->remaining_amount);
    }

    public function getPublicUrlAttribute(): string
    {
        return route('public.invoice.show', ['token' => $this->public_token]);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value])
            ->whereDate('due_date', '<', today());
    }

    public function scopeUnsettled(Builder $query): Builder
    {
        return $query->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value]);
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

        if ($user->can('invoices.view')) {
            if ($user->isAreaScoped()) {
                $areaIds = $user->assignedAreas()->pluck('areas.id');

                return $query->whereHas('customer', fn (Builder $q) => $q->whereIn('area_id', $areaIds));
            }

            return $query;
        }

        return $query->whereRaw('1 = 0');
    }
}
