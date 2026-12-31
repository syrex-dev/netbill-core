<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\VoucherPackageResource\Pages;
use App\Models\VoucherPackage;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class VoucherPackageResource extends Resource
{
    protected static ?string $model = VoucherPackage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Hotspot & Voucher';

    protected static ?string $modelLabel = 'Paket Voucher';

    protected static ?string $pluralModelLabel = 'Paket Voucher';

    protected static ?string $navigationLabel = 'Paket Voucher';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Paket')->required()->maxLength(100)->placeholder('Voucher 1 Hari'),
            TextInput::make('mikrotik_profile')->label('Profil Hotspot MikroTik')->required()->maxLength(100)->placeholder('hs-1hari'),
            TextInput::make('speed_label')->label('Label Kecepatan')->maxLength(40)->placeholder('5 Mbps'),
            TextInput::make('duration_hours')->label('Durasi Pakai (jam)')->numeric()->integer()->minValue(1)->default(24)->required(),
            TextInput::make('validity_days')->label('Masa Aktif (hari)')->numeric()->integer()->minValue(1)->default(30)->required(),
            TextInput::make('price')->label('Harga Jual (Rp)')->numeric()->integer()->minValue(500)->required(),
            TextInput::make('reseller_price')->label('Harga Reseller (Rp)')->numeric()->integer()->minValue(500)->required(),
            Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Paket')->searchable()->sortable(),
                TextColumn::make('mikrotik_profile')->label('Profil MikroTik'),
                TextColumn::make('duration_label')->label('Durasi'),
                TextColumn::make('validity_days')->label('Masa Aktif')->suffix(' hari'),
                TextColumn::make('price')->label('Harga Jual')->formatStateUsing(fn ($state): string => Money::formatRupiah($state))->sortable(),
                TextColumn::make('reseller_price')->label('Harga Reseller')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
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
            'index' => Pages\ListVoucherPackages::route('/'),
        ];
    }
}
