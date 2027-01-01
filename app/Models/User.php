<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Models\Concerns\CausesActivity;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use CausesActivity, HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'is_active',
        'commission_percent',
        'commission_type',
        'commission_fixed_amount',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'commission_percent' => 'integer',
            'commission_fixed_amount' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'phone', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('user');
    }

    public function calculateCollectorCommission(int $collectedAmount, int $txCount): int
    {
        $type = (string) ($this->commission_type ?: 'fixed_per_tx');

        if ($type === 'fixed_per_tx' && (int) $this->commission_fixed_amount === 0 && (int) $this->commission_percent > 0) {
            $type = 'percent';
        }

        if ($type === 'fixed_per_tx') {
            return max(0, (int) $this->commission_fixed_amount) * max(0, $txCount);
        }

        if ($type === 'fixed_monthly') {
            return max(0, (int) $this->commission_fixed_amount);
        }

        $percent = max(0, min(100, (int) $this->commission_percent));

        return (int) round(max(0, $collectedAmount) * ($percent / 100));
    }

    public function commissionRateLabel(): string
    {
        $type = (string) ($this->commission_type ?: 'fixed_per_tx');

        if ($type === 'fixed_per_tx' && (int) $this->commission_fixed_amount === 0 && (int) $this->commission_percent > 0) {
            $type = 'percent';
        }

        return match ($type) {
            'fixed_per_tx' => \App\Support\Money::formatRupiah((int) $this->commission_fixed_amount).' / transaksi',
            'fixed_monthly' => \App\Support\Money::formatRupiah((int) $this->commission_fixed_amount).' / bulan',
            default => max(0, min(100, (int) $this->commission_percent)).'%',
        };
    }

    public function assignedAreas(): BelongsToMany
    {
        return $this->belongsToMany(Area::class, 'area_user');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && ($this->roles()->exists() || $this->permissions()->exists());
    }

    public function isOwner(): bool
    {
        return $this->hasRole(UserRole::Owner->value);
    }

    public function isCollectorOnly(): bool
    {
        return $this->hasRole(UserRole::Collector->value)
            && ! $this->hasAnyRole([
                UserRole::Owner->value,
                UserRole::Admin->value,
                UserRole::Technician->value,
            ]);
    }

    /**
     * Tentukan apakah akses data pengguna dibatasi ke wilayah tugasnya saja.
     */
    public function isAreaScoped(): bool
    {
        if ($this->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value, UserRole::Technician->value])) {
            return false;
        }

        if ($this->isCollectorOnly()) {
            return true;
        }

        return $this->assignedAreas()->exists();
    }
}
