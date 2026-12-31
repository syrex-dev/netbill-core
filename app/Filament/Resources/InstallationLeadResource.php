<?php

namespace App\Filament\Resources;

use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Filament\Resources\InstallationLeadResource\Pages;
use App\Models\Customer;
use App\Models\InstallationLead;
use App\Models\Package;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class InstallationLeadResource extends Resource
{
    protected static ?string $model = InstallationLead::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|UnitEnum|null $navigationGroup = 'Pelanggan';

    protected static ?string $modelLabel = 'Calon Pelanggan';

    protected static ?string $pluralModelLabel = 'Pendaftaran & Jadwal Pasang';

    protected static ?string $navigationLabel = 'Jadwal Pasang';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value, UserRole::Technician->value]) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canViewAny()) {
            return null;
        }

        $count = InstallationLead::query()->where('status', 'new')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label('Daftar')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->description(fn ($record): string => (string) $record->phone),
                TextColumn::make('phone')->label('WhatsApp')->copyable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('area.name')->label('Wilayah')->placeholder('-'),
                TextColumn::make('package.name')->label('Paket')->placeholder('-'),
                TextColumn::make('registeredBy.name')->label('Didaftarkan')->placeholder('Mandiri')->toggleable(),
                TextColumn::make('collector.name')->label('Kolektor')->placeholder('-')->toggleable(),
                TextColumn::make('scheduled_at')->label('Jadwal Pasang')->dateTime('d M Y H:i')->placeholder('Belum dijadwalkan'),
                TextColumn::make('technician.name')->label('Teknisi')->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'new' => 'Baru',
                        'scheduled' => 'Dijadwalkan',
                        'installed' => 'Terpasang',
                        'cancelled' => 'Batal',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'info',
                        'scheduled' => 'warning',
                        'installed' => 'success',
                        'cancelled' => 'gray',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->options([
                    'new' => 'Baru',
                    'scheduled' => 'Dijadwalkan',
                    'installed' => 'Terpasang',
                    'cancelled' => 'Batal',
                ]),
            ])
            ->recordActions([
                Action::make('schedule')
                    ->label('Jadwalkan')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->color('warning')
                    ->visible(fn (InstallationLead $record): bool => in_array($record->status, ['new', 'scheduled'], true))
                    ->form([
                        DateTimePicker::make('scheduled_at')->label('Tanggal & Jam Pasang')->required(),
                        Select::make('technician_id')
                            ->label('Teknisi')
                            ->options(fn (): array => User::role(UserRole::Technician->value)->pluck('name', 'id')->all())
                            ->searchable(),
                    ])
                    ->action(function (InstallationLead $record, array $data): void {
                        $record->update([
                            'status' => 'scheduled',
                            'scheduled_at' => $data['scheduled_at'],
                            'technician_id' => $data['technician_id'] ?? null,
                        ]);
                        Notification::make()->title("Jadwal pemasangan {$record->name} disimpan")->success()->send();
                    }),
                Action::make('convert')
                    ->label('Jadikan Pelanggan')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (InstallationLead $record): bool => in_array($record->status, ['new', 'scheduled'], true)
                        && (auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false))
                    ->form([
                        Select::make('package_id')
                            ->label('Paket Aktif')
                            ->options(fn (): array => Package::query()->where('is_active', true)->pluck('name', 'id')->all())
                            ->default(fn (InstallationLead $record) => $record->package_id)
                            ->required(),
                        Select::make('collector_id')
                            ->label('Kolektor Penagihan (Opsional)')
                            ->options(fn (): array => User::query()
                                ->where('is_active', true)
                                ->whereHas('roles', fn ($q) => $q->where('name', UserRole::Collector->value))
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all())
                            ->default(fn (InstallationLead $record) => $record->collector_id)
                            ->searchable()
                            ->placeholder('Ikuti pemetaan wilayah'),
                        TextInput::make('due_day')->label('Tanggal Jatuh Tempo')->numeric()->integer()->minValue(1)->maxValue(31)->default(now()->day)->required(),
                        TextInput::make('pppoe_username')->label('Username PPPoE (Opsional)')->maxLength(100),
                    ])
                    ->action(function (InstallationLead $record, array $data): void {
                        abort_unless(auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false, 403);
                        $customer = Customer::query()->create([
                            'name' => $record->name,
                            'phone' => $record->phone,
                            'address' => $record->address,
                            'area_id' => $record->area_id,
                            'collector_id' => ! empty($data['collector_id']) ? (int) $data['collector_id'] : $record->collector_id,
                            'package_id' => $data['package_id'],
                            'pppoe_username' => $data['pppoe_username'] ?? null,
                            'latitude' => $record->latitude,
                            'longitude' => $record->longitude,
                            'due_day' => (int) $data['due_day'],
                            'installed_at' => now()->toDateString(),
                            'status' => CustomerStatus::Active,
                            'notes' => $record->notes,
                        ]);

                        $record->update([
                            'status' => 'installed',
                            'customer_id' => $customer->id,
                        ]);

                        Notification::make()
                            ->title("{$customer->name} berhasil menjadi pelanggan ({$customer->code})")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstallationLeads::route('/'),
        ];
    }
}
