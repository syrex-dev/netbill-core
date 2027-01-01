<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Support\SequenceGenerator;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Ticket extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'code',
        'customer_id',
        'router_id',
        'odp_id',
        'technician_id',
        'category',
        'priority',
        'status',
        'source',
        'incident_id',
        'description',
        'resolution_note',
        'resolved_at',
        'closed_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            if (blank($ticket->code)) {
                $ticket->code = SequenceGenerator::nextTicketCode();
            }

            if ($ticket->status === null) {
                $ticket->status = TicketStatus::Open;
            }
        });

        static::saving(function (Ticket $ticket): void {
            if ($ticket->status === TicketStatus::Resolved && $ticket->resolved_at === null) {
                $ticket->resolved_at = now();
            }
            if ($ticket->status === TicketStatus::Closed && $ticket->closed_at === null) {
                $ticket->resolved_at = $ticket->resolved_at ?? now();
                $ticket->closed_at = now();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['technician_id', 'priority', 'status', 'resolution_note'])
            ->logOnlyDirty()
            ->useLogName('ticket');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function odp(): BelongsTo
    {
        return $this->belongsTo(Odp::class);
    }

    public function incident(): BelongsTo
    {
        return $this->belongsTo(MonitoringIncident::class, 'incident_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }
}
