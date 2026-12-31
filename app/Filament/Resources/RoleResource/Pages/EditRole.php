<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Support\PermissionCatalog;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->visible(fn (Role $record): bool => ! PermissionCatalog::isSystemRole($record->name) && $record->users()->count() === 0),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->record;

        return array_merge($data, RoleResource::fillPermissionsState($role));
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Role $record */
        $targetName = PermissionCatalog::isSystemRole($record->name)
            ? $record->name
            : ($data['name'] ?? $record->name);

        $permissions = RoleResource::extractPermissions($data, $targetName);

        foreach ($permissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        $record->update(['name' => $targetName]);
        $record->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
