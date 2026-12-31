<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Odp;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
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
        return auth()->user()?->hasAnyRole([UserRole::Owner->value, UserRole::Admin->value, UserRole::Technician->value]) ?? false;
    }

    /**
     * @return list<array<string, mixed>>
     */
    #[Computed]
    public function odpMarkers(): array
    {
        return Odp::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(fn (Odp $o): array => [
                'code' => $o->code,
                'name' => $o->name,
                'lat' => (float) $o->latitude,
                'lng' => (float) $o->longitude,
                'used' => $o->used_ports,
                'total' => $o->total_ports,
                'available' => $o->available_ports,
            ])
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
            ->with('package')
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->get()
            ->map(fn (Customer $c): array => [
                'code' => $c->code,
                'name' => $c->name,
                'lat' => (float) $c->latitude,
                'lng' => (float) $c->longitude,
                'status' => $c->status->value,
                'status_label' => $c->status->label(),
                'is_online' => (bool) $c->is_online,
                'package' => $c->package?->name ?? '-',
            ])
            ->values()
            ->all();
    }

    #[Computed]
    public function odpsSummary()
    {
        return Odp::query()->with('area')->orderBy('code')->get();
    }
}
