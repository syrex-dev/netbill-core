<?php

use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Filament\Pages\CommissionReportPage;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class]);
});

test('collector commission supports fixed rupiah per tx, fixed monthly, and percent modes', function () {
    $collector = User::factory()->create(['is_active' => true, 'commission_type' => 'fixed_per_tx', 'commission_fixed_amount' => 5000]);
    expect($collector->calculateCollectorCommission(500000, 3))->toBe(15000)
        ->and($collector->commissionRateLabel())->toBe('Rp 5.000 / transaksi');

    $collector->update(['commission_type' => 'fixed_monthly', 'commission_fixed_amount' => 100000]);
    expect($collector->fresh()->calculateCollectorCommission(500000, 3))->toBe(100000)
        ->and($collector->fresh()->commissionRateLabel())->toBe('Rp 100.000 / bulan');

    $collector->update(['commission_type' => 'percent', 'commission_percent' => 10]);
    expect($collector->fresh()->calculateCollectorCommission(500000, 3))->toBe(50000)
        ->and($collector->fresh()->commissionRateLabel())->toBe('10%');
});

test('owner can configure collector rupiah commission directly from CommissionReportPage', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole(UserRole::Owner->value);

    $collector = User::factory()->create(['name' => 'Budi Kolektor', 'is_active' => true, 'commission_type' => 'fixed_per_tx', 'commission_fixed_amount' => 0]);
    $collector->assignRole(UserRole::Collector->value);

    $pkg = Package::factory()->create(['price' => 150000]);
    $c1 = Customer::factory()->create(['package_id' => $pkg->id, 'collector_id' => $collector->id]);
    $c2 = Customer::factory()->create(['package_id' => $pkg->id, 'collector_id' => $collector->id]);
    app(BillingService::class)->createMonthlyInvoiceForPeriod($c1, now()->format('Y-m'));
    app(BillingService::class)->createMonthlyInvoiceForPeriod($c2, now()->format('Y-m'));
    app(PaymentService::class)->recordPayment($c1, 150000, PaymentMethod::Cash, $collector);
    app(PaymentService::class)->recordPayment($c2, 150000, PaymentMethod::Cash, $collector);

    Livewire::actingAs($owner)
        ->test(CommissionReportPage::class)
        ->assertSee('Budi Kolektor')
        ->call('openCommissionModal', $collector->id)
        ->set('editCommissionType', 'fixed_per_tx')
        ->call('applyQuickAmount', 5000)
        ->call('saveCommission')
        ->assertSee('Rp 5.000 / transaksi')
        ->assertSee('Rp 10.000');

    expect($collector->fresh()->commission_type)->toBe('fixed_per_tx')
        ->and($collector->fresh()->commission_fixed_amount)->toBe(5000);

    $this->actingAs($collector->fresh())->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Rp 5.000 / transaksi')
        ->assertSee('Rp 10.000');
});
