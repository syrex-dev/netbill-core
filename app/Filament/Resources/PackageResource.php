<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PackageResource\Pages;
use App\Models\Package;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class PackageResource extends Resource
{
    protected static ?string $model = Package::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWifi;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Paket';

    protected static ?string $pluralModelLabel = 'Paket Internet';

    protected static ?string $navigationLabel = 'Paket Internet';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Paket Internet')
                ->columns(2)
                ->components([
                    TextInput::make('name')
                        ->label('Nama Paket')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(100)
                        ->placeholder('Contoh: Rumah 20 Mbps'),
                    TextInput::make('speed_mbps')
                        ->label('Kecepatan (Mbps)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->required()
                        ->suffix('Mbps'),
                    TextInput::make('price')
                        ->label('Harga Bulanan (Rupiah)')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->required()
                        ->prefix('Rp'),
                    TextInput::make('pppoe_profile')
                        ->label('Profil PPPoE MikroTik')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('Contoh: profile-20m'),
                    Toggle::make('is_active')
                        ->label('Paket Aktif')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('description')
                        ->label('Keterangan')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Paket')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('speed_mbps')
                    ->label('Kecepatan')
                    ->formatStateUsing(fn ($state): string => "{$state} Mbps")
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                    ->sortable(),
                TextColumn::make('pppoe_profile')
                    ->label('Profil PPPoE')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('customers_count')
                    ->label('Pelanggan')
                    ->counts('customers')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->defaultSort('speed_mbps')
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Status Paket')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalHeading('Hapus Paket')
                    ->modalDescription('Paket hanya dapat dihapus jika tidak dipakai pelanggan.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPackages::route('/'),
            'create' => Pages\CreatePackage::route('/create'),
            'edit' => Pages\EditPackage::route('/{record}/edit'),
        ];
    }
}
