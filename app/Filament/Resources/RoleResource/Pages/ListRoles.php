<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('users')
                ->label('Kelola Pengguna')
                ->icon(Heroicon::OutlinedUserGroup)
                ->color('gray')
                ->url(UserResource::getUrl('index')),
            CreateAction::make()->label('Buat Peran Baru'),
        ];
    }
}
