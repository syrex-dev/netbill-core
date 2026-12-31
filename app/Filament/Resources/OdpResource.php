<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\OdpResource\Pages;
use App\Models\Area;
use App\Models\Odp;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class OdpResource extends Resource
{
    protected static ?string $model = Odp::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $modelLabel = 'ODP';

    protected static ?string $pluralModelLabel = 'Data ODP & Kapasitas Port';

    protected static ?string $navigationLabel = 'ODP & Port';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value, UserRole::Technician->value]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode ODP')->required()->unique(ignoreRecord: true)->maxLength(40)->placeholder('ODP-RT01-A'),
            TextInput::make('name')->label('Nama ODP')->required()->maxLength(120)->placeholder('Tiang Depan Masjid'),
            Select::make('area_id')
                ->label('Wilayah')
                ->relationship('area', 'name')
                ->getOptionLabelFromRecordUsing(fn (Area $record): string => $record->display_name)
                ->searchable()
                ->preload(),
            TextInput::make('total_ports')->label('Kapasitas Port')->numeric()->integer()->minValue(1)->maxValue(256)->default(8)->required(),
            TextInput::make('latitude')->label('Latitude')->numeric(),
            TextInput::make('longitude')->label('Longitude')->numeric(),
            Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable()->copyable(),
                TextColumn::make('name')->label('Nama ODP')->searchable(),
                TextColumn::make('area.name')->label('Wilayah')->placeholder('-'),
                TextColumn::make('used_ports')
                    ->label('Port Terpakai')
                    ->state(fn (Odp $record): string => "{$record->used_ports} / {$record->total_ports}")
                    ->badge()
                    ->color(fn (Odp $record): string => $record->available_ports === 0 ? 'danger' : ($record->available_ports <= 2 ? 'warning' : 'success')),
                TextColumn::make('available_ports')
                    ->label('Sisa Port')
                    ->state(fn (Odp $record): int => $record->available_ports),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Ubah'),
                DeleteAction::make()->iconButton()->tooltip('Hapus'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOdps::route('/'),
        ];
    }
}
