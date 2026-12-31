<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\RoleResource\Pages;
use App\Support\PermissionCatalog;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use UnitEnum;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $modelLabel = 'Peran';

    protected static ?string $pluralModelLabel = 'Peran & Hak Akses';

    protected static ?string $navigationLabel = 'Peran & Hak Akses';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('users.manage') ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        $permissionSections = [];
        foreach (PermissionCatalog::groups() as $groupKey => $group) {
            $permissionSections[] = Section::make($group['label'])
                ->description($group['description'])
                ->compact()
                ->components([
                    CheckboxList::make("perm_{$groupKey}")
                        ->hiddenLabel()
                        ->options($group['permissions'])
                        ->bulkToggleable()
                        ->columns(1)
                        ->dehydrated(true),
                ]);
        }

        return $schema->components([
            Section::make('Informasi Peran')
                ->description('Buat peran kustom sesuai kebutuhan tim (mis. supervisor, cs, kolektor_senior). Peran bawaan (Owner, Admin, Kolektor, Teknisi) tetap dilindungi.')
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->components([
                    TextInput::make('name')
                        ->label('Nama Teknis Peran (slug)')
                        ->required()
                        ->maxLength(64)
                        ->unique(ignoreRecord: true)
                        ->placeholder('contoh: supervisor')
                        ->helperText('Huruf kecil, angka, tanda hubung (-) atau garis bawah (_).')
                        ->regex('/^[a-z0-9_-]+$/')
                        ->dehydrateStateUsing(fn (?string $state): string => Str::lower(trim((string) $state)))
                        ->disabled(fn (?Role $record): bool => $record !== null && PermissionCatalog::isSystemRole($record->name)),
                    TextInput::make('guard_name')
                        ->label('Guard')
                        ->default('web')
                        ->disabled()
                        ->dehydrated(true),
                ]),

            Section::make('Matriks Hak Akses per Modul')
                ->description('Centang izin yang dimiliki peran ini. Klik "Pilih semua" pada tiap modul untuk pengaturan cepat.')
                ->columnSpanFull()
                ->components([
                    Grid::make(['default' => 1, 'md' => 2, 'xl' => 4])
                        ->extraAttributes(['class' => 'tc-rbac-grid'])
                        ->schema($permissionSections),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Peran')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PermissionCatalog::roleLabel($state))
                    ->color(fn (string $state): string => PermissionCatalog::roleColor($state))
                    ->description(fn (Role $record): string => PermissionCatalog::isSystemRole($record->name)
                        ? "Bawaan sistem · {$record->name}"
                        : "Peran kustom · {$record->name}"),
                TextColumn::make('users_count')
                    ->label('Pengguna')
                    ->counts('users')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                TextColumn::make('permissions_count')
                    ->label('Jumlah Izin')
                    ->counts('permissions')
                    ->formatStateUsing(fn (int $state): string => "{$state} / ".count(PermissionCatalog::all()).' izin')
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Atur Hak Akses'),
                DeleteAction::make()
                    ->iconButton()
                    ->tooltip('Hapus Peran')
                    ->visible(fn (Role $record): bool => ! PermissionCatalog::isSystemRole($record->name) && $record->users()->count() === 0)
                    ->modalHeading('Hapus Peran Kustom'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }

    /**
     * Ekstrak daftar nama permission dari seluruh field checkbox grup.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public static function extractPermissions(array $data, ?string $roleName = null): array
    {
        $selected = [];
        $valid = PermissionCatalog::all();

        foreach (array_keys(PermissionCatalog::groups()) as $groupKey) {
            $items = $data["perm_{$groupKey}"] ?? [];
            if (is_array($items)) {
                foreach ($items as $name) {
                    if (is_string($name) && in_array($name, $valid, true)) {
                        $selected[] = $name;
                    }
                }
            }
        }

        // Kunci pengaman: peran Owner selalu menyimpan hak kelola pengguna & pengaturan
        if ($roleName === UserRole::Owner->value) {
            $selected[] = 'users.manage';
            $selected[] = 'settings.manage';
        }

        return array_values(array_unique($selected));
    }

    /**
     * Isi state checkbox grup dari permission yang dimiliki role saat ini.
     *
     * @return array<string, list<string>>
     */
    public static function fillPermissionsState(Role $role): array
    {
        $current = $role->permissions()->pluck('name')->all();
        $state = [];

        foreach (PermissionCatalog::groups() as $groupKey => $group) {
            $groupNames = array_keys($group['permissions']);
            $state["perm_{$groupKey}"] = array_values(array_intersect($groupNames, $current));
        }

        return $state;
    }
}
