<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Filament\Resources\TicketResource;
use App\Models\Ticket;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TicketsRelationManager extends RelationManager
{
    protected static string $relationship = 'tickets';

    protected static ?string $title = 'Riwayat Tiket';

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('tickets.manage') ?? false;
    }

    public static function getBadge($ownerRecord, string $pageClass): ?string
    {
        $open = $ownerRecord->tickets()->whereIn('status', ['open', 'in_progress'])->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getBadgeColor($ownerRecord, string $pageClass): ?string
    {
        return 'warning';
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable(),
                TextColumn::make('category')->label('Kategori'),
                TextColumn::make('priority')
                    ->label('Prioritas')
                    ->badge()
                    ->formatStateUsing(fn (TicketPriority $state): string => $state->label())
                    ->color(fn (TicketPriority $state): string => $state->color()),
                TextColumn::make('technician.name')->label('Teknisi')->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (TicketStatus $state): string => $state->label())
                    ->color(fn (TicketStatus $state): string => $state->color()),
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i'),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Ticket $record): string => TicketResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
