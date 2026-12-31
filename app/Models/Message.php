<?php

namespace App\Models;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'invoice_id',
        'template_id',
        'type',
        'phone',
        'body',
        'status',
        'gateway_id',
        'idempotency_key',
        'scheduled_at',
        'sent_at',
        'delivered_at',
        'read_at',
        'attempts',
        'error',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => MessageType::class,
            'status' => MessageStatus::class,
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MessageTemplate::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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

        if ($user->can('whatsapp.send') || $user->can('whatsapp.send_invoice')) {
            if ($user->isAreaScoped()) {
                $areaIds = $user->assignedAreas()->pluck('areas.id');

                return $query->whereHas('customer', fn (Builder $q) => $q->whereIn('area_id', $areaIds));
            }

            return $query;
        }

        return $query->whereRaw('1 = 0');
    }
}
