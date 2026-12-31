<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use App\Enums\InvoiceStatus;
use App\Filament\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Riwayat Tagihan';

    public static function canViewForRecord($ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('invoices.view') ?? false;
    }

    public static function getBadge($ownerRecord, string $pageClass): ?string
    {
        $unpaid = $ownerRecord->invoices()->whereIn('status', ['unpaid', 'partial'])->count();

        return $unpaid > 0 ? (string) $unpaid : null;
    }

    public static function getBadgeColor($ownerRecord, string $pageClass): ?string
    {
        return 'danger';
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                TextColumn::make('number')->label('No. Tagihan')->searchable(),
                TextColumn::make('period')->label('Periode')->placeholder('-'),
                TextColumn::make('due_date')->label('Jatuh Tempo')->date('d M Y'),
                TextColumn::make('total')->label('Total')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                TextColumn::make('paid_amount')->label('Dibayar')->formatStateUsing(fn ($state): string => Money::formatRupiah($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (InvoiceStatus $state, Invoice $record): string => $record->is_overdue ? 'Menunggak' : $state->label())
                    ->color(fn (InvoiceStatus $state, Invoice $record): string => $record->is_overdue ? 'danger' : $state->color()),
            ])
            ->defaultSort('due_date', 'desc')
            ->recordActions([
                ViewAction::make()
                    ->url(fn (Invoice $record): string => InvoiceResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
