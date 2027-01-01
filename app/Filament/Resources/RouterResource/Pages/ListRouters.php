<?php

namespace App\Filament\Resources\RouterResource\Pages;

use App\Filament\Resources\RouterResource;
use App\Models\Setting;
use App\Services\MikroTik\IsolationService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRouters extends ListRecords
{
    protected static string $resource = RouterResource::class;

    protected function getHeaderActions(): array
    {
        $isSimulated = (bool) Setting::getValue('mikrotik.simulation_mode', true);

        return [
            Action::make('toggle_simulation')
                ->label($isSimulated ? 'Mode Simulasi: AKTIF' : 'Mode Simulasi: NONAKTIF')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color($isSimulated ? 'info' : 'danger')
                ->requiresConfirmation()
                ->modalHeading($isSimulated ? 'Matikan Mode Simulasi?' : 'Aktifkan Mode Simulasi?')
                ->modalDescription($isSimulated
                    ? 'Perhatian: perintah isolir/buka isolir akan dikirim langsung ke router MikroTik asli!'
                    : 'Mode simulasi akan diaktifkan kembali sehingga router asli tidak disentuh.')
                ->action(function () use ($isSimulated): void {
                    Setting::setValue('mikrotik.simulation_mode', ! $isSimulated, 'mikrotik');
                    Notification::make()
                        ->title(! $isSimulated ? 'Mode simulasi diaktifkan' : 'Mode simulasi dimatikan')
                        ->success()
                        ->send();
                }),
            Action::make('auto_isolate')
                ->label('Jalankan Isolir Otomatis')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('warning')
                ->requiresConfirmation()
                ->action(function (): void {
                    $res = app(IsolationService::class)->autoIsolateOverdue();
                    Notification::make()
                        ->title('Proses isolir selesai')
                        ->body("{$res['isolated']} pelanggan diisolir, {$res['simulated']} disimulasikan (status tidak berubah), {$res['skipped']} dilewati.")
                        ->success()
                        ->send();
                }),
            CreateAction::make()->label('Tambah Router'),
        ];
    }
}
