<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manage_roles')
                ->label('Peran & Hak Akses')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->url(RoleResource::getUrl('index')),
            CreateAction::make()->label('Tambah Pengguna'),
        ];
    }
}
