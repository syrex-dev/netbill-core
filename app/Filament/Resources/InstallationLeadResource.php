<?php

namespace App\Filament\Resources;

use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Filament\Resources\InstallationLeadResource\Pages;
use App\Models\Customer;
use App\Models\InstallationLead;
use App\Models\Odp;
use App\Models\Package;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value, UserRole::Technician->value]) ?? false;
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
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['area', 'package', 'registeredBy', 'collector', 'technician', 'customer']))
            ->columns([
                TextColumn::make('name')
                    ->label('Calon Pelanggan')
                    ->weight(FontWeight::SemiBold)
                    ->searchable(['name', 'phone', 'address'])
                    ->description(fn (InstallationLead $record): string => $record->phone.' · '.Str::limit((string) ($record->address ?: '-'), 38)),

                TextColumn::make('package.name')
                    ->label('Paket & Wilayah')
                    ->placeholder('-')
                    ->description(fn (InstallationLead $record): string => ($record->area?->name ?? 'Tanpa wilayah').' · Daftar '.$record->created_at?->format('d M Y')),

                TextColumn::make('registeredBy.name')
                    ->label('Pendaftar / Kolektor')
                    ->placeholder('Mandiri')
                    ->description(function (InstallationLead $record): ?string {
                        if (! $record->collector) {
                            return null;
                        }
                        if ($record->registeredBy && $record->registeredBy->id === $record->collector->id) {
                            return 'Kolektor sama';
                        }

                        return 'Kolektor: '.$record->collector->name;
                    })
                    ->toggleable(),

                TextColumn::make('scheduled_at')
                    ->label('Jadwal & Teknisi')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Belum dijadwalkan')
                    ->sortable()
                    ->description(fn (InstallationLead $record): string => $record->technician?->name ?? 'Teknisi belum ditugaskan'),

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

                TextColumn::make('phone')
                    ->label('WhatsApp')
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('address')
                    ->label('Alamat Lengkap')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('area_id')
                    ->label('Wilayah')
                    ->relationship('area', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('package_id')
                    ->label('Paket')
                    ->relationship('package', 'name')
                    ->preload(),
                SelectFilter::make('technician_id')
                    ->label('Teknisi')
                    ->options(fn (): array => User::role(UserRole::Technician->value)->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('collector_id')
                    ->label('Kolektor')
                    ->options(fn (): array => User::role(UserRole::Collector->value)->orderBy('name')->pluck('name', 'id')->all()),
            ])
            ->recordActions([
                Action::make('schedule')
                    ->label(fn (InstallationLead $record): string => $record->status === 'scheduled' ? 'Ubah Jadwal' : 'Jadwalkan')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->color(fn (InstallationLead $record): string => $record->status === 'scheduled' ? 'gray' : 'warning')
                    ->visible(fn (InstallationLead $record): bool => in_array($record->status, ['new', 'scheduled'], true))
                    ->form([
                        DateTimePicker::make('scheduled_at')
                            ->label('Tanggal & Jam Pasang')
                            ->default(fn (InstallationLead $record) => $record->scheduled_at ?? now()->addDay()->setTime(9, 0))
                            ->required(),
                        Select::make('technician_id')
                            ->label('Teknisi')
                            ->options(fn (): array => User::role(UserRole::Technician->value)->orderBy('name')->pluck('name', 'id')->all())
                            ->default(fn (InstallationLead $record) => $record->technician_id)
                            ->searchable(),
                        Textarea::make('notes')
                            ->label('Catatan Lapangan')
                            ->rows(2)
                            ->default(fn (InstallationLead $record) => $record->notes),
                    ])
                    ->action(function (InstallationLead $record, array $data, $livewire): void {
                        $record->update([
                            'status' => 'scheduled',
                            'scheduled_at' => $data['scheduled_at'],
                            'technician_id' => $data['technician_id'] ?? null,
                            'notes' => $data['notes'] ?? $record->notes,
                        ]);
                        Notification::make()->title("Jadwal pemasangan {$record->name} disimpan")->success()->send();
                        $livewire->redirect(static::getUrl('index'), navigate: true);
                    }),

                ActionGroup::make([
                    Action::make('convert')
                        ->label('Jadikan Pelanggan')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(function (InstallationLead $record): bool {
                            /** @var User|null $user */
                            $user = Auth::user();

                            return in_array($record->status, ['new', 'scheduled'], true)
                                && ($user?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false);
                        })
                        ->form([
                            Select::make('package_id')
                                ->label('Paket Aktif')
                                ->options(fn (): array => Package::query()->where('is_active', true)->orderBy('speed_mbps')->pluck('name', 'id')->all())
                                ->default(fn (InstallationLead $record) => $record->package_id)
                                ->required(),
                            Select::make('odp_id')
                                ->label('ODP Terpasang (Opsional)')
                                ->options(fn (): array => Odp::query()->orderBy('code')->get()->mapWithKeys(fn (Odp $o) => [$o->id => "{$o->code} - {$o->name} (sisa {$o->available_ports} port)"])->all())
                                ->searchable()
                                ->placeholder('Pilih ODP jika sudah terpasang'),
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
                            TextInput::make('due_day')
                                ->label('Tanggal Jatuh Tempo')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(31)
                                ->default(now()->day)
                                ->required(),
                            TextInput::make('pppoe_username')
                                ->label('Username PPPoE (Opsional)')
                                ->maxLength(100),
                        ])
                        ->action(function (InstallationLead $record, array $data, $livewire): void {
                            /** @var User|null $user */
                            $user = Auth::user();
                            abort_unless($user?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false, 403);

                            $customer = Customer::query()->create([
                                'name' => $record->name,
                                'phone' => $record->phone,
                                'address' => $record->address,
                                'area_id' => $record->area_id,
                                'odp_id' => ! empty($data['odp_id']) ? (int) $data['odp_id'] : null,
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
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        }),

                    Action::make('view_customer')
                        ->label('Lihat Pelanggan')
                        ->icon(Heroicon::OutlinedUser)
                        ->color('success')
                        ->visible(fn (InstallationLead $record): bool => $record->customer_id !== null)
                        ->url(fn (InstallationLead $record): string => CustomerResource::getUrl('view', ['record' => $record->customer_id])),

                    Action::make('whatsapp')
                        ->label('Chat WhatsApp')
                        ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                        ->color('success')
                        ->url(function (InstallationLead $record): string {
                            $msg = "Halo {$record->name}, kami dari tim pemasangan internet mengonfirmasi pendaftaran Anda.";

                            return 'https://wa.me/'.$record->phone.'?text='.rawurlencode($msg);
                        }, shouldOpenInNewTab: true),

                    Action::make('maps')
                        ->label('Buka Google Maps')
                        ->icon(Heroicon::OutlinedMapPin)
                        ->color('info')
                        ->visible(fn (InstallationLead $record): bool => $record->latitude !== null && $record->longitude !== null)
                        ->url(fn (InstallationLead $record): string => "https://maps.google.com/?q={$record->latitude},{$record->longitude}", shouldOpenInNewTab: true),

                    Action::make('cancel')
                        ->label('Batalkan')
                        ->icon(Heroicon::OutlinedXCircle)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(function (InstallationLead $record): bool {
                            /** @var User|null $user */
                            $user = Auth::user();

                            return in_array($record->status, ['new', 'scheduled'], true)
                                && ($user?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false);
                        })
                        ->action(function (InstallationLead $record, $livewire): void {
                            $record->update(['status' => 'cancelled']);
                            Notification::make()->title("Pendaftaran {$record->name} dibatalkan")->warning()->send();
                            $livewire->redirect(static::getUrl('index'), navigate: true);
                        }),
                ])->tooltip('Aksi Lainnya'),
            ])
            ->emptyStateHeading('Belum ada pendaftaran pasang baru')
            ->emptyStateDescription('Bagikan link pendaftaran publik atau input dari aplikasi kolektor (/lapangan).');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstallationLeads::route('/'),
        ];
    }
}
