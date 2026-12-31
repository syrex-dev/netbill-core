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
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'email', 'phone', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('user');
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
