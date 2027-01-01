<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Support\PhoneNormalizer;
use App\Support\SequenceGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Customer extends Model
{
    use HasFactory, LogsActivity;

    protected $attributes = [
        'auto_isolation_enabled' => false,
    ];

    protected $fillable = [
        'code',
        'name',
        'phone',
        'address',
        'area_id',
        'collector_id',
        'odp_id',
        'odp_port',
        'latitude',
        'longitude',
        'package_id',
        'router_id',
        'pppoe_username',
        'pppoe_password',
        'original_pppoe_profile',
        'due_day',
        'status',
        'is_online',
        'last_seen_at',
        'last_ip_address',
        'last_caller_id',
        'installed_at',
        'stopped_at',
        'stop_reason',
        'credit_balance',
        'isolation_exempt',
        'auto_isolation_enabled',
        'broadcast_opt_out',
        'notes',
    ];

    protected $hidden = [
        'pppoe_password',
    ];

    protected function casts(): array
    {
        return [
            'due_day' => 'integer',
            'odp_port' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'status' => CustomerStatus::class,
            'is_online' => 'boolean',
            'last_seen_at' => 'datetime',
            'installed_at' => 'date',
            'stopped_at' => 'date',
            'credit_balance' => 'integer',
            'isolation_exempt' => 'boolean',
            'auto_isolation_enabled' => 'boolean',
            'broadcast_opt_out' => 'boolean',
            'pppoe_password' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Customer $customer): void {
            if (blank($customer->code)) {
                $customer->code = SequenceGenerator::nextCustomerCode();
            }

            if ($customer->status === null) {
                $customer->status = CustomerStatus::Active;
            }
        });

        static::saving(function (Customer $customer): void {
            $customer->phone = PhoneNormalizer::normalize($customer->phone);

            if ($customer->pppoe_username !== null) {
                $trimmed = trim($customer->pppoe_username);
                $customer->pppoe_username = $trimmed === '' ? null : $trimmed;
            }

            if ($customer->status === CustomerStatus::Stopped && $customer->stopped_at === null) {
                $customer->stopped_at = now()->toDateString();
            } elseif ($customer->status !== CustomerStatus::Stopped && $customer->isDirty('status')) {
                $customer->stopped_at = null;
                $customer->stop_reason = null;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'name',
                'phone',
                'address',
                'area_id',
                'collector_id',
                'package_id',
                'router_id',
                'pppoe_username',
                'original_pppoe_profile',
                'due_day',
                'status',
                'stopped_at',
                'stop_reason',
                'isolation_exempt',
                'auto_isolation_enabled',
                'broadcast_opt_out',
                'notes',
            ])
            ->logOnlyDirty()
            ->useLogName('customer');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function odp(): BelongsTo
    {
        return $this->belongsTo(Odp::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function router(): BelongsTo
    {
        return $this->belongsTo(Router::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function balanceTransactions(): HasMany
    {
        return $this->hasMany(CustomerBalanceTransaction::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function sessionEvents(): HasMany
    {
        return $this->hasMany(CustomerSessionEvent::class);
    }

    public function trafficSamples(): HasMany
    {
        return $this->hasMany(CustomerTrafficSample::class);
    }

    /**
     * Cek apakah pelanggan ini ditugaskan ke kolektor tersebut (prioritas pemetaan langsung, fallback wilayah).
     */
    public function isAssignedToCollector(User $user): bool
    {
        if ($this->collector_id !== null) {
            return (int) $this->collector_id === (int) $user->id;
        }

        return $this->area_id !== null
            && $user->assignedAreas()->whereKey($this->area_id)->exists();
    }

    public static function applyCollectorVisibility(Builder $query, User $user): Builder
    {
        $areaIds = $user->assignedAreas()->pluck('areas.id');

        return $query->where(function (Builder $q) use ($user, $areaIds): void {
            $q->where('collector_id', $user->id)
                ->orWhere(function (Builder $sub) use ($areaIds): void {
                    $sub->whereNull('collector_id')
                        ->whereIn('area_id', $areaIds);
                });
        });
    }

    /**
     * Batasi daftar pelanggan sesuai pemetaan langsung kolektor atau wilayah tugas.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value, UserRole::Technician->value])) {
            return $query;
        }

        if ($user->isCollectorOnly()) {
            return self::applyCollectorVisibility($query, $user);
        }

        if ($user->can('customers.view')) {
            if ($user->isAreaScoped()) {
                return self::applyCollectorVisibility($query, $user);
            }

            return $query;
        }

        return $query->whereRaw('1 = 0');
    }
}
