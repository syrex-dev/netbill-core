<?php

namespace App\Filament\Resources\RouterResource\Pages;

use App\Contracts\RouterGateway;
use App\Filament\Pages\RouterMonitoringPage;
use App\Filament\Pages\RouterSyncPage;
use App\Filament\Resources\RouterResource;
use App\Models\Customer;
use App\Models\Router;
use App\Services\MikroTik\IsolationService;
use App\Services\MikroTik\RouterOsV7Guide;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Computed;

class ViewRouter extends ViewRecord
{
    protected static string $resource = RouterResource::class;

    protected string $view = 'filament.resources.router-resource.pages.view-router';

    public string $activeTab = 'summary';

    /** @var array<string, mixed> */
    public array $systemInfo = [];

    /** @var list<array<string, mixed>> */
    public array $interfaces = [];

    /** @var list<array<string, mixed>> */
    public array $profiles = [];

    /** @var list<array<string, mixed>> */
    public array $secrets = [];

    /** @var list<array<string, mixed>> */
    public array $sessions = [];

    /** @var array<string, string> */
    public array $managedUsernames = [];

    public ?string $lastError = null;

    public bool $isSimulated = true;

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->loadSnapshot();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('monitoring')
                ->label('Monitoring')
                ->icon(Heroicon::OutlinedChartBarSquare)
                ->color('gray')
                ->url(fn (): string => RouterMonitoringPage::getUrl(['router' => $this->record->id])),
            Action::make('sync_customers')
                ->label('Sinkronisasi Pelanggan')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->color('primary')
                ->url(fn (): string => RouterSyncPage::getUrl(['router' => $this->record->id])),
            Action::make('refresh_snapshot')
                ->label('Muat Ulang Data')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('info')
                ->action(function (): void {
                    $log = app(IsolationService::class)->testConnection($this->record, auth()->user());
                    $this->record->refresh();
                    $this->loadSnapshot();

                    Notification::make()
                        ->title($log->result === 'success' ? 'Data router diperbarui' : 'Gagal membaca router')
                        ->body($log->message)
                        ->{$log->result === 'success' ? 'success' : 'danger'}()
                        ->send();
                }),
            EditAction::make(),
        ];
    }

    public function loadSnapshot(): void
    {
        /** @var Router $router */
        $router = $this->record;
        $gateway = app(RouterGateway::class);

        $sys = $gateway->getSystemInfo($router);
        $this->isSimulated = $sys['simulated'];
        $this->lastError = $sys['success'] ? null : $sys['message'];
        $this->systemInfo = $sys['data'] ?? [];

        if (! $sys['success']) {
            $this->interfaces = [];
            $this->profiles = [];
            $this->secrets = [];
            $this->sessions = [];

            return;
        }

        $this->interfaces = $gateway->getInterfaces($router)['data'] ?? [];
        $this->profiles = $gateway->getPppoeProfiles($router)['data'] ?? [];
        $this->secrets = $gateway->getPppoeSecrets($router)['data'] ?? [];
        $this->sessions = $gateway->getActiveSessions($router)['data'] ?? [];

        $this->managedUsernames = Customer::query()
            ->whereNotNull('pppoe_username')
            ->pluck('code', 'pppoe_username')
            ->all();
    }

    #[Computed]
    public function winboxScript(): string
    {
        return RouterOsV7Guide::buildScript($this->record);
    }

    public function formatBytes(int|float|null $bytes): string
    {
        $bytes = (float) ($bytes ?? 0);
        if ($bytes >= 1073741824) {
            return round($bytes / 1073741824, 2).' GB';
        }
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return (int) $bytes.' B';
    }
}
