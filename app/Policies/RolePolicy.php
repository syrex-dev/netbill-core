<?php

namespace App\Policies;

use App\Models\User;
use App\Support\PermissionCatalog;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('users.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('users.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('users.manage');
    }

    public function delete(User $user, Role $role): bool
    {
        if (! $user->can('users.manage')) {
            return false;
        }

        // Peran bawaan sistem atau peran yang masih dipakai pengguna tidak boleh dihapus
        if (PermissionCatalog::isSystemRole($role->name)) {
            return false;
        }

        return $role->users()->count() === 0;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
