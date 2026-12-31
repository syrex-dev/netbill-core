<?php

namespace App\Filament\Resources;

use App\Enums\ExpenseCategory;
use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\Expense;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan & Laporan';

    protected static ?string $modelLabel = 'Pengeluaran';

    protected static ?string $pluralModelLabel = 'Pengeluaran';

    protected static ?string $navigationLabel = 'Pengeluaran';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Catat Pengeluaran')
                ->columns(2)
                ->components([
                    Select::make('category')
                        ->label('Kategori')
                        ->options(ExpenseCategory::options())
                        ->required(),
                    TextInput::make('amount')
                        ->label('Nominal (Rp)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->prefix('Rp')
                        ->required(),
                    DatePicker::make('spent_at')
                        ->label('Tanggal Pengeluaran')
                        ->default(now())
                        ->required(),
                    FileUpload::make('receipt_path')
                        ->label('Bukti Nota (opsional)')
                        ->disk('local')
                        ->directory('expense-receipts')
                        ->visibility('private')
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                        ->maxSize(3072),
                    Textarea::make('note')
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
                TextColumn::make('spent_at')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (ExpenseCategory $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state): string => Money::formatRupiah($state))
                    ->sortable(),
                TextColumn::make('note')->label('Keterangan')->limit(50)->placeholder('-'),
                TextColumn::make('creator.name')->label('Dicatat Oleh')->placeholder('-'),
            ])
            ->defaultSort('spent_at', 'desc')
            ->filters([
                SelectFilter::make('category')->label('Kategori')->options(ExpenseCategory::options()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExpenses::route('/'),
            'create' => Pages\CreateExpense::route('/create'),
            'edit' => Pages\EditExpense::route('/{record}/edit'),
        ];
    }
}
