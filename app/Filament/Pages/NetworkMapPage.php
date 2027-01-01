<?php

namespace App\Filament\Pages;

use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Filament\Resources\CustomerResource;
use App\Filament\Resources\InstallationLeadResource;
use App\Filament\Resources\OdpResource;
use App\Models\Area;
use App\Models\Customer;
use App\Models\InstallationLead;
use App\Models\Odp;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use UnitEnum;

class NetworkMapPage extends Page
{
    protected string $view = 'filament.pages.network-map-page';

    protected static ?string $slug = 'network-map';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Operasional';

    protected static ?string $navigationLabel = 'Peta Pelanggan & ODP';

    protected static ?string $title = 'Peta Sebaran Pelanggan & ODP';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        return $user?->hasAnyRole([
            UserRole::Owner->value,
            UserRole::Admin->value,
            UserRole::Technician->value,
        ]) ?? false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function odpMarkers(): array
    {
        return Odp::query()
            ->with(['area', 'customers:id,odp_id,status,is_online'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('code')
            ->get()
            ->map(function (Odp $o): array {
                $activeCustomers = $o->customers->whereIn('status', [CustomerStatus::Active, CustomerStatus::Isolated]);
                $used = $activeCustomers->count();
                $total = max(0, (int) $o->total_ports);
                $available = max(0, $total - $used);
                $onlineCount = $activeCustomers->where('is_online', true)->count();
                $isolatedCount = $activeCustomers->where('status', CustomerStatus::Isolated)->count();

                return [
                    'id' => $o->id,
                    'code' => $o->code,
                    'name' => $o->name,
                    'area_id' => $o->area_id,
                    'area' => $o->area?->name ?? '-',
                    'lat' => (float) $o->latitude,
                    'lng' => (float) $o->longitude,
                    'used' => $used,
                    'total' => $total,
                    'available' => $available,
                    'utilization' => $total > 0 ? (int) min(100, round(($used / $total) * 100)) : 0,
                    'online' => $onlineCount,
                    'isolated' => $isolatedCount,
                    'notes' => $o->notes ?? '',
                    'edit_url' => OdpResource::getUrl('edit', ['record' => $o->id]),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function customerMarkers(): array
    {
        return Customer::query()
            ->with(['package:id,name', 'area:id,name', 'odp:id,code,latitude,longitude'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderBy('name')
            ->get()
            ->map(fn (Customer $c): array => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->name,
                'phone' => $c->phone,
                'address' => $c->address ?? '',
                'pppoe' => $c->pppoe_username ?? '',
                'area_id' => $c->area_id,
                'area' => $c->area?->name ?? '-',
                'odp_id' => $c->odp_id,
                'odp_code' => $c->odp?->code ?? '-',
                'odp_port' => $c->odp_port,
                'odp_lat' => $c->odp?->latitude !== null ? (float) $c->odp->latitude : null,
                'odp_lng' => $c->odp?->longitude !== null ? (float) $c->odp->longitude : null,
                'lat' => (float) $c->latitude,
                'lng' => (float) $c->longitude,
                'status' => $c->status->value,
                'status_label' => $c->status->label(),
                'is_online' => (bool) $c->is_online,
                'package' => $c->package?->name ?? '-',
                'ip' => $c->last_ip_address ?? '',
                'view_url' => CustomerResource::getUrl('view', ['record' => $c->id]),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function leadMarkers(): array
    {
        return InstallationLead::query()
            ->with(['area:id,name', 'package:id,name'])
            ->whereIn('status', ['new', 'scheduled'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderByDesc('id')
            ->get()
            ->map(fn (InstallationLead $l): array => [
                'id' => $l->id,
                'name' => $l->name,
                'phone' => $l->phone,
                'address' => $l->address ?? '',
                'area_id' => $l->area_id,
                'area' => $l->area?->name ?? '-',
                'package' => $l->package?->name ?? '-',
                'status' => $l->status,
                'status_label' => $l->status_label,
                'scheduled_at' => $l->scheduled_at?->format('d M Y H:i'),
                'lat' => (float) $l->latitude,
                'lng' => (float) $l->longitude,
                'manage_url' => InstallationLeadResource::getUrl('index'),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    #[Computed]
    public function areaOptions(): array
    {
        return Area::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Area $a): array => ['id' => $a->id, 'name' => $a->name])
            ->values()
            ->all();
    }

    /**
     * @return array<string, int>
     */
    #[Computed]
    public function networkStats(): array
    {
        $odps = $this->odpMarkers;
        $customers = $this->customerMarkers;

        $totalPorts = (int) collect($odps)->sum('total');
        $usedPorts = (int) collect($odps)->sum('used');
        $online = collect($customers)->where('status', '!=', CustomerStatus::Stopped->value)->where('is_online', true)->count();
        $offline = collect($customers)->where('status', CustomerStatus::Active->value)->where('is_online', false)->count();
        $isolated = collect($customers)->where('status', CustomerStatus::Isolated->value)->count();

        return [
            'odp_count' => count($odps),
            'total_ports' => $totalPorts,
            'used_ports' => $usedPorts,
            'available_ports' => max(0, $totalPorts - $usedPorts),
            'port_pct' => $totalPorts > 0 ? (int) min(100, round(($usedPorts / $totalPorts) * 100)) : 0,
            'customer_count' => count($customers),
            'online' => $online,
            'offline' => $offline,
            'isolated' => $isolated,
            'leads' => count($this->leadMarkers),
        ];
    }

    #[Computed]
    public function odpsSummary()
    {
        return Odp::query()
            ->with(['area', 'customers:id,odp_id,status,is_online'])
            ->orderBy('code')
            ->get();
    }
}
