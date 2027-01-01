<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Support\PermissionCatalog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?string $navigationLabel = 'Pengguna';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        $directPermSections = [];
        foreach (PermissionCatalog::groups() as $groupKey => $group) {
            $directPermSections[] = Section::make($group['label'])
                ->compact()
                ->components([
                    CheckboxList::make("direct_perm_{$groupKey}")
                        ->hiddenLabel()
                        ->options($group['permissions'])
                        ->bulkToggleable()
                        ->columns(1),
                ]);
        }

        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    Section::make('Informasi Akun')
                        ->description('Data identitas dan kredensial login panel admin.')
                        ->columnSpan(['default' => 1, 'lg' => 2])
                        ->columns(['default' => 1, 'md' => 2])
                        ->components([
                            TextInput::make('name')
                                ->label('Nama Lengkap')
                                ->required()
                                ->maxLength(150),
                            TextInput::make('email')
                                ->label('Email')
                                ->email()
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(150),
                            TextInput::make('phone')
                                ->label('Nomor WhatsApp')
                                ->tel()
                                ->maxLength(20)
                                ->placeholder('081234567890'),
                            TextInput::make('password')
                                ->label('Kata Sandi')
                                ->password()
                                ->revealable()
                                ->required(fn (string $operation): bool => $operation === 'create')
                                ->minLength(8)
                                ->dehydrated(fn (?string $state): bool => filled($state))
                                ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                                ->helperText('Minimal 8 karakter. Kosongkan saat edit bila tidak diubah.'),
                            Select::make('roles')
                                ->label('Peran (RBAC Dinamis)')
                                ->relationship('roles', 'name')
                                ->getOptionLabelFromRecordUsing(fn (Role $record): string => PermissionCatalog::roleLabel($record->name))
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->required()
                                ->helperText('Atur atau buat peran baru di menu Peran & Hak Akses.'),
                            Select::make('assignedAreas')
                                ->label('Wilayah Tugas')
                                ->relationship('assignedAreas', 'name')
                                ->getOptionLabelFromRecordUsing(fn ($record): string => $record->display_name)
                                ->multiple()
                                ->preload()
                                ->searchable()
                                ->helperText('Wajib diisi untuk Kolektor atau peran yang dibatasi per wilayah.'),
                        ]),

                    Section::make('Status, Komisi & Ringkasan')
                        ->columnSpan(1)
                        ->components([
                            Toggle::make('is_active')
                                ->label('Akun Aktif')
                                ->default(true)
                                ->inline(false)
                                ->disabled(fn (?User $record): bool => $record !== null && $record->id === auth()->id())
                                ->helperText('Akun nonaktif langsung ditolak masuk ke panel admin.'),
                            Select::make('commission_type')
                                ->label('Jenis Komisi Kolektor')
                                ->options([
                                    'fixed_per_tx' => 'Nominal Rupiah per Transaksi (Paling Mudah)',
                                    'fixed_monthly' => 'Nominal Tetap per Bulan (Flat)',
                                    'percent' => 'Persentase (%) dari Tunai Tertagih',
                                ])
                                ->default('fixed_per_tx')
                                ->live()
                                ->required(),
                            TextInput::make('commission_fixed_amount')
                                ->label(fn (callable $get): string => $get('commission_type') === 'fixed_monthly'
                                    ? 'Nominal Komisi Flat per Bulan (Rp)'
                                    : 'Nominal Komisi per Transaksi (Rp)')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->default(0)
                                ->prefix('Rp')
                                ->visible(fn (callable $get): bool => in_array($get('commission_type') ?? 'fixed_per_tx', ['fixed_per_tx', 'fixed_monthly'], true))
                                ->helperText(fn (callable $get): string => $get('commission_type') === 'fixed_monthly'
                                    ? 'Contoh: 100000 = kolektor mendapat Rp 100.000 tetap setiap bulan.'
                                    : 'Contoh: 5000 = setiap 1 pembayaran tunai yang berhasil ditagih mendapat Rp 5.000.'),
                            TextInput::make('commission_percent')
                                ->label('Persentase Komisi (%)')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->maxValue(50)
                                ->default(0)
                                ->suffix('%')
                                ->visible(fn (callable $get): bool => $get('commission_type') === 'percent')
                                ->helperText('Persentase komisi dari pembayaran tunai door-to-door yang dicatat.'),
                            Placeholder::make('effective_summary')
                                ->label('Ringkasan Hak Akses Saat Ini')
                                ->content(function (?User $record): string {
                                    if (! $record) {
                                        return 'Disimpan setelah pengguna dibuat.';
                                    }

                                    $roleCount = $record->roles()->count();
                                    $directCount = $record->permissions()->count();
                                    $effectiveCount = $record->getAllPermissions()->count();

                                    return "{$roleCount} peran · {$directCount} izin langsung · {$effectiveCount} total izin efektif";
                                }),
                        ]),
                ]),

            Section::make('Hak Akses Tambahan (Izin Langsung — Opsional)')
                ->description('Berikan izin khusus hanya untuk pengguna ini di luar izin bawaan perannya, tanpa perlu membuat peran baru.')
                ->columnSpanFull()
                ->collapsed()
                ->collapsible()
                ->components([
                    Grid::make(['default' => 1, 'md' => 2, 'xl' => 4])
                        ->extraAttributes(['class' => 'tc-rbac-grid'])
                        ->schema($directPermSections),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Pengguna')
                    ->searchable()
                    ->sortable()
                    ->description(fn (User $record): string => implode(' · ', array_filter([
                        $record->email,
                        $record->phone,
                    ]))),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('roles.name')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PermissionCatalog::roleLabel($state))
                    ->color(fn (string $state): string => PermissionCatalog::roleColor($state)),
                TextColumn::make('permissions_count')
                    ->label('Izin Langsung')
                    ->counts('permissions')
                    ->state(fn (User $record): ?string => ($c = (int) ($record->permissions_count ?? $record->permissions()->count())) > 0 ? "+{$c} khusus" : null)
                    ->placeholder('-')
                    ->badge()
                    ->color('warning')
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('assignedAreas.name')
                    ->label('Wilayah Tugas')
                    ->badge()
                    ->separator(', ')
                    ->placeholder('-'),
                TextColumn::make('commission_percent')
                    ->label('Komisi')
                    ->formatStateUsing(fn ($state, User $record): string => $record->commissionRateLabel())
                    ->alignCenter()
                    ->sortable()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('roles')
                    ->label('Peran')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Role $record): string => PermissionCatalog::roleLabel($record->name)),
                TernaryFilter::make('is_active')
                    ->label('Status Akun')
                    ->trueLabel('Aktif')
                    ->falseLabel('Nonaktif'),
            ])
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Ubah & Atur Akses'),
                ActionGroup::make([
                    Action::make('toggle_active')
                        ->label(fn (User $record): string => $record->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun')
                        ->icon(fn (User $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                        ->color(fn (User $record): string => $record->is_active ? 'warning' : 'success')
                        ->requiresConfirmation()
                        ->visible(fn (User $record): bool => $record->id !== auth()->id())
                        ->action(function (User $record): void {
                            abort_unless(auth()->user()?->can('update', $record) ?? false, 403);
                            $record->update(['is_active' => ! $record->is_active]);
                            Notification::make()
                                ->title($record->is_active ? "Akun {$record->name} diaktifkan" : "Akun {$record->name} dinonaktifkan")
                                ->success()
                                ->send();
                        }),
                    DeleteAction::make()
                        ->modalHeading('Hapus Pengguna'),
                ])->tooltip('Aksi Lainnya'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public static function extractDirectPermissions(array $data): array
    {
        $selected = [];
        $valid = PermissionCatalog::all();

        foreach (array_keys(PermissionCatalog::groups()) as $groupKey) {
            $items = $data["direct_perm_{$groupKey}"] ?? [];
            if (is_array($items)) {
                foreach ($items as $name) {
                    if (is_string($name) && in_array($name, $valid, true)) {
                        $selected[] = $name;
                    }
                }
            }
        }

        return array_values(array_unique($selected));
    }

    /**
     * @return array<string, list<string>>
     */
    public static function fillDirectPermissionsState(User $user): array
    {
        $direct = $user->permissions()->pluck('name')->all();
        $state = [];

        foreach (PermissionCatalog::groups() as $groupKey => $group) {
            $groupNames = array_keys($group['permissions']);
            $state["direct_perm_{$groupKey}"] = array_values(array_intersect($groupNames, $direct));
        }

        return $state;
    }
}
