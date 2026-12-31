<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $user */
        $user = $this->record;

        return array_merge($data, UserResource::fillDirectPermissionsState($user));
    }

    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->record;

        // Cegah pemilik mencabut peran Owner atau menonaktifkan akun sendiri
        if ($user->id === auth()->id()) {
            if (! $user->is_active) {
                $user->update(['is_active' => true]);
            }
            if (! $user->hasRole(UserRole::Owner->value)) {
                $user->assignRole(UserRole::Owner->value);
            }
        }

        $directPerms = UserResource::extractDirectPermissions($this->data ?? []);

        foreach ($directPerms as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $user->syncPermissions($directPerms);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
