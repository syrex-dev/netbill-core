<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Models\CustomerSessionEvent;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SessionEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessionEvents';

    protected static ?string $title = 'Riwayat Sesi PPPoE';

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return filled($ownerRecord->pppoe_username)
            && (auth()->user()?->can('routers.manage') || auth()->user()?->can('tickets.manage'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('occurred_at')->label('Waktu')->dateTime('d M Y H:i:s')->sortable(),
                TextColumn::make('event')
                    ->label('Peristiwa')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'connected' ? 'Tersambung' : 'Putus')
                    ->color(fn (string $state): string => $state === 'connected' ? 'success' : 'danger'),
                TextColumn::make('ip_address')->label('IP Address')->placeholder('-')->copyable(),
                TextColumn::make('uptime')->label('Uptime')->placeholder('-'),
                TextColumn::make('caller_id')->label('MAC / Caller ID')->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->emptyStateHeading('Belum ada riwayat sesi')
            ->emptyStateDescription('Perubahan koneksi PPPoE akan tercatat otomatis setiap siklus monitoring 5 menit.');
    }
}
