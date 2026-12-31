<?php

namespace App\Filament\Resources;

use App\Enums\DeviceStatus;
use App\Filament\Resources\DeviceResource\Pages;
use App\Models\Customer;
use App\Models\Device;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;
use UnitEnum;

class DeviceResource extends Resource
{
    protected static ?string $model = Device::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $modelLabel = 'Perangkat';

    protected static ?string $pluralModelLabel = 'Inventaris Perangkat';

    protected static ?string $navigationLabel = 'Inventaris Perangkat';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Detail Perangkat')
                ->columns(2)
                ->components([
                    TextInput::make('name')
                        ->label('Nama Perangkat')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('ONT ZTE F609'),
                    Select::make('type')
                        ->label('Jenis')
                        ->options([
                            'ONT / Modem' => 'ONT / Modem',
                            'Router' => 'Router',
                            'Switch' => 'Switch',
                            'Access Point' => 'Access Point',
                            'ODP / Splitter' => 'ODP / Splitter',
                            'Lainnya' => 'Lainnya',
                        ])
                        ->required(),
                    TextInput::make('brand')->label('Merek')->maxLength(50),
                    TextInput::make('model')->label('Model')->maxLength(100),
                    TextInput::make('serial_number')
                        ->label('Serial Number / MAC')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(100),
                    Select::make('status')
                        ->label('Status')
                        ->options(DeviceStatus::options())
                        ->default(DeviceStatus::Available->value)
                        ->required(),
                    DatePicker::make('purchased_at')->label('Tanggal Beli'),
                    TextInput::make('price')
                        ->label('Harga Beli (Rp)')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->prefix('Rp'),
                    Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('serial_number')->label('Serial Number')->searchable()->sortable()->copyable(),
                TextColumn::make('name')
                    ->label('Perangkat')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Device $record): string => trim("{$record->type} {$record->brand} {$record->model}")),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (DeviceStatus $state): string => $state->label())
                    ->color(fn (DeviceStatus $state): string => $state->color())
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Dipinjam oleh')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state): string => $state ? Money::formatRupiah($state) : '-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->options(DeviceStatus::options()),
            ])
            ->recordActions([
                Action::make('loan')
                    ->label('Pinjamkan')
                    ->icon(Heroicon::OutlinedArrowRightCircle)
                    ->color('info')
                    ->visible(fn (Device $record): bool => $record->status === DeviceStatus::Available)
                    ->form([
                        Select::make('customer_id')
                            ->label('Pelanggan Peminjam')
                            ->options(fn (): array => Customer::query()->orderBy('name')->get()
                                ->mapWithKeys(fn (Customer $c): array => [$c->id => "{$c->code} — {$c->name}"])->all())
                            ->searchable()
                            ->required(),
                        Textarea::make('note')->label('Catatan Peminjaman')->rows(2),
                    ])
                    ->action(function (Device $record, array $data): void {
                        try {
                            $customer = Customer::query()->findOrFail($data['customer_id']);
                            $record->loanTo($customer, auth()->user(), $data['note'] ?? null);
                            Notification::make()->title("Perangkat dipinjamkan ke {$customer->name}")->success()->send();
                        } catch (Throwable $e) {
                            Notification::make()->title('Gagal meminjamkan perangkat')->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('return')
                    ->label('Kembalikan')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('success')
                    ->visible(fn (Device $record): bool => $record->status === DeviceStatus::Loaned)
                    ->form([
                        Select::make('next_status')
                            ->label('Kondisi Saat Kembali')
                            ->options([
                                DeviceStatus::Available->value => 'Tersedia (Baik)',
                                DeviceStatus::Damaged->value => 'Rusak',
                            ])
                            ->default(DeviceStatus::Available->value)
                            ->required(),
                        Textarea::make('note')->label('Catatan Pengembalian')->rows(2),
                    ])
                    ->action(function (Device $record, array $data): void {
                        $record->markReturned(DeviceStatus::from($data['next_status']), $data['note'] ?? null);
                        Notification::make()->title('Perangkat berhasil dikembalikan')->success()->send();
                    }),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDevices::route('/'),
            'create' => Pages\CreateDevice::route('/create'),
            'edit' => Pages\EditDevice::route('/{record}/edit'),
        ];
    }
}
