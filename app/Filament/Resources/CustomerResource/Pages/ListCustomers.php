<?php

namespace App\Filament\Resources\CustomerResource\Pages;

use App\Enums\CustomerStatus;
use App\Filament\Pages\ExportData;
use App\Filament\Pages\ImportCustomers;
use App\Filament\Resources\CustomerResource;
use App\Models\Customer;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        $pendingAutoIsoCount = Customer::query()
            ->whereIn('status', [CustomerStatus::Active->value, CustomerStatus::Isolated->value])
            ->where('isolation_exempt', false)
            ->where('auto_isolation_enabled', false)
            ->count();

        return [
            Action::make('bulk_enable_auto_isolation')
                ->label("Isolir Otomatis Mati ({$pendingAutoIsoCount})")
                ->icon(Heroicon::OutlinedShieldExclamation)
                ->color('warning')
                ->visible(fn (): bool => $pendingAutoIsoCount > 0 && Gate::allows('customers.update'))
                ->requiresConfirmation()
                ->modalHeading('Aktifkan Isolir Otomatis Secara Massal?')
                ->modalDescription(function (): string {
                    $query = Customer::query()
                        ->whereIn('status', [CustomerStatus::Active->value, CustomerStatus::Isolated->value])
                        ->where('isolation_exempt', false)
                        ->where('auto_isolation_enabled', false)
                        ->orderBy('name');

                    $total = (clone $query)->count();
                    $sampleNames = (clone $query)->limit(8)->pluck('name')->implode(', ');
                    $more = $total > 8 ? ' dan '.($total - 8).' lainnya.' : '.';

                    return "Terdapat {$total} pelanggan aktif/isolir (tidak dikecualikan) dengan isolir otomatis mati. "
                        ."Pratinjau: {$sampleNames}{$more} "
                        .'Pastikan pemetaan secret PPPoE sudah benar sebelum mengaktifkan.';
                })
                ->modalSubmitActionLabel('Ya, Aktifkan Semua')
                ->action(function (): void {
                    abort_unless(Gate::allows('customers.update'), 403);

                    $updated = Customer::query()
                        ->whereIn('status', [CustomerStatus::Active->value, CustomerStatus::Isolated->value])
                        ->where('isolation_exempt', false)
                        ->where('auto_isolation_enabled', false)
                        ->update(['auto_isolation_enabled' => true]);

                    Notification::make()
                        ->title("Isolir otomatis diaktifkan untuk {$updated} pelanggan.")
                        ->success()
                        ->send();
                }),
            Action::make('import')
                ->label('Impor')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(ImportCustomers::getUrl())
                ->visible(fn (): bool => ImportCustomers::canAccess()),
            Action::make('export')
                ->label('Ekspor Excel')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->url(ExportData::getUrl())
                ->visible(fn (): bool => ExportData::canAccess()),
            CreateAction::make()->label('Tambah Pelanggan'),
        ];
    }
}
