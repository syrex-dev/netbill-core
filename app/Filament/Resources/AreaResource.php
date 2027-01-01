<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AreaResource\Pages;
use App\Models\Area;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class AreaResource extends Resource
{
    protected static ?string $model = Area::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Wilayah';

    protected static ?string $pluralModelLabel = 'Wilayah & ODP';

    protected static ?string $navigationLabel = 'Wilayah';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->components([
                    Section::make('Informasi Wilayah')
                        ->description('Atur nama wilayah, RT/RW, kode ODP utama, dan penugasan kolektor untuk pembagian area tagihan.')
                        ->columnSpan(['default' => 1, 'lg' => 2])
                        ->columns(['default' => 1, 'md' => 2])
                        ->components([
                            TextInput::make('name')
                                ->label('Nama Wilayah')
                                ->required()
                                ->maxLength(100)
                                ->placeholder('Contoh: Cluster Melati / Perumahan Griya Asri')
                                ->columnSpanFull(),
                            TextInput::make('rt')
                                ->label('RT')
                                ->maxLength(10)
                                ->placeholder('01'),
                            TextInput::make('rw')
                                ->label('RW')
                                ->maxLength(10)
                                ->placeholder('02'),
                            TextInput::make('odp')
                                ->label('Kode / Lokasi ODP')
                                ->maxLength(100)
                                ->placeholder('ODP-CM-01'),
                            Select::make('collectors')
                                ->label('Kolektor Wilayah')
                                ->relationship(
                                    name: 'collectors',
                                    titleAttribute: 'name',
                                    modifyQueryUsing: fn ($query) => $query->role('kolektor'),
                                )
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->placeholder('Pilih kolektor yang ditugaskan...')
                                ->helperText('Kolektor hanya dapat melihat pelanggan dan tagihan di wilayah yang ditugaskan.'),
                            Textarea::make('description')
                                ->label('Keterangan')
                                ->placeholder('Catatan patokan lokasi, tiang distribusi, atau jadwal kunjungan...')
                                ->rows(4)
                                ->columnSpanFull(),
                        ]),

                    Section::make('Ringkasan Wilayah')
                        ->columnSpan(['default' => 1, 'lg' => 1])
                        ->components([
                            Placeholder::make('area_live_summary')
                                ->hiddenLabel()
                                ->content(fn (?Area $record) => view('filament.resources.area.area-summary', [
                                    'record' => $record,
                                ])),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Wilayah')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('rt')
                    ->label('RT')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('rw')
                    ->label('RW')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('odp')
                    ->label('ODP')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('collectors.name')
                    ->label('Kolektor')
                    ->badge()
                    ->separator(', ')
                    ->placeholder('Belum ada'),
                TextColumn::make('customers_count')
                    ->label('Pelanggan')
                    ->counts('customers')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Ubah'),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Hapus')
                    ->modalHeading('Hapus Wilayah')
                    ->modalDescription('Wilayah hanya dapat dihapus jika tidak memiliki pelanggan.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAreas::route('/'),
            'create' => Pages\CreateArea::route('/create'),
            'edit' => Pages\EditArea::route('/{record}/edit'),
        ];
    }
}
