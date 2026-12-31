<?php

namespace App\Filament\Resources;

use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Filament\Resources\MessageResource\Pages;
use App\Models\Message;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class MessageResource extends Resource
{
    protected static ?string $model = Message::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'WhatsApp';

    protected static ?string $modelLabel = 'Pesan WhatsApp';

    protected static ?string $pluralModelLabel = 'Riwayat & Antrean Pesan';

    protected static ?string $navigationLabel = 'Riwayat Pesan';

    protected static ?int $navigationSort = 4;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['customer', 'invoice']);
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        return $query->visibleTo($user);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('customer.name')->label('Pelanggan')->searchable()->placeholder('-'),
                TextColumn::make('phone')->label('Nomor WA')->searchable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (MessageType $state): string => $state->label()),
                TextColumn::make('body')->label('Isi Pesan')->limit(40)->tooltip(fn (Message $record): string => $record->body)->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('scheduled_at')->label('Jadwal Kirim')->dateTime('d M Y H:i')->sortable()->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('sent_at')->label('Terkirim')->dateTime('d M Y H:i')->sortable()->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (MessageStatus $state): string => $state->label())
                    ->color(fn (MessageStatus $state): string => $state->color())
                    ->sortable(),
                TextColumn::make('error')->label('Keterangan')->limit(30)->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->options(MessageStatus::options()),
                SelectFilter::make('type')->label('Jenis')->options(MessageType::options()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMessages::route('/'),
        ];
    }
}
