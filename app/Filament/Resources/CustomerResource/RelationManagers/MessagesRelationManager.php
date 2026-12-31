<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MessagesRelationManager extends RelationManager
{
    protected static string $relationship = 'messages';

    protected static ?string $title = 'Riwayat Pesan WA';

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        $user = auth()->user();

        return $user && ($user->can('whatsapp.send') || $user->can('whatsapp.send_invoice'));
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Tanggal')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn (MessageType $state): string => $state->label()),
                TextColumn::make('body')->label('Isi Pesan')->limit(50),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (MessageStatus $state): string => $state->label())
                    ->color(fn (MessageStatus $state): string => $state->color()),
                TextColumn::make('sent_at')->label('Terkirim')->dateTime('d M Y H:i')->placeholder('-'),
            ])
            ->defaultSort('id', 'desc');
    }
}
