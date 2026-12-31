<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\VoucherResellerResource\Pages;
use App\Models\VoucherReseller;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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

class VoucherResellerResource extends Resource
{
    protected static ?string $model = VoucherReseller::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Hotspot & Voucher';

    protected static ?string $modelLabel = 'Reseller Voucher';

    protected static ?string $pluralModelLabel = 'Reseller Voucher';

    protected static ?string $navigationLabel = 'Reseller';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value]) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama Reseller / Konter')->required()->maxLength(120),
            TextInput::make('phone')->label('Nomor WhatsApp')->tel()->required()->maxLength(25),
            TextInput::make('commission_percent')->label('Komisi Default (%)')->numeric()->integer()->minValue(0)->maxValue(50)->default(10),
            Textarea::make('address')->label('Alamat')->rows(2)->columnSpanFull(),
            Textarea::make('notes')->label('Catatan')->rows(2)->columnSpanFull(),
            Toggle::make('is_active')->label('Aktif')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Reseller')->searchable()->sortable(),
                TextColumn::make('phone')->label('WhatsApp')->copyable(),
                TextColumn::make('commission_percent')->label('Komisi')->suffix('%'),
                TextColumn::make('vouchers_count')->counts('vouchers')->label('Total Voucher'),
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
            'index' => Pages\ListVoucherResellers::route('/'),
        ];
    }
}
