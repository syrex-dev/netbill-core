<?php

namespace App\Filament\Resources\InstallationLeadResource\Pages;

use App\Filament\Pages\NetworkMapPage;
use App\Filament\Resources\InstallationLeadResource;
use App\Models\InstallationLead;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListInstallationLeads extends ListRecords
{
    protected static string $resource = InstallationLeadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open_map')
                ->label('Peta Calon Pasang')
                ->icon(Heroicon::OutlinedMap)
                ->color('gray')
                ->visible(fn (): bool => NetworkMapPage::canAccess())
                ->url(NetworkMapPage::getUrl()),
            Action::make('public_form')
                ->label('Form Daftar Publik')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('primary')
                ->url(route('public.register'), shouldOpenInNewTab: true),
        ];
    }

    public function getTabs(): array
    {
        $counts = InstallationLead::query()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status');

        $total = (int) $counts->sum();
        $newCount = (int) ($counts['new'] ?? 0);
        $scheduledCount = (int) ($counts['scheduled'] ?? 0);
        $installedCount = (int) ($counts['installed'] ?? 0);
        $cancelledCount = (int) ($counts['cancelled'] ?? 0);

        return [
            'all' => Tab::make('Semua')
                ->badge($total > 0 ? $total : null),
            'new' => Tab::make('Baru')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'new'))
                ->badge($newCount > 0 ? $newCount : null)
                ->badgeColor('info'),
            'scheduled' => Tab::make('Dijadwalkan')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'scheduled'))
                ->badge($scheduledCount > 0 ? $scheduledCount : null)
                ->badgeColor('warning'),
            'installed' => Tab::make('Terpasang')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'installed'))
                ->badge($installedCount > 0 ? $installedCount : null)
                ->badgeColor('success'),
            'cancelled' => Tab::make('Batal')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'cancelled'))
                ->badge($cancelledCount > 0 ? $cancelledCount : null)
                ->badgeColor('gray'),
        ];
    }
}
