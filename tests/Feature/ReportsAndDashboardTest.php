<?php

use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Package;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use App\Services\Reports\ReportService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class]);
});

function reportUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('profit and loss, revenue breakdown, arrears, and collector deposits calculate accurately', function () {
    $owner = reportUser(UserRole::Owner);
    $collectorA = reportUser(UserRole::Collector);
    $collectorB = reportUser(UserRole::Collector);

    $areaA = Area::factory()->create(['name' => 'Griya Asri']);
    $areaB = Area::factory()->create(['name' => 'Krajan']);
    $collectorA->assignedAreas()->attach($areaA);
    $collectorB->assignedAreas()->attach($areaB);
    $pkg = Package::factory()->create(['name' => 'Rumah 20 Mbps', 'price' => 200000]);

    $custA = Customer::factory()->create(['area_id' => $areaA->id, 'package_id' => $pkg->id, 'due_day' => 10]);
    $custB = Customer::factory()->create(['area_id' => $areaB->id, 'package_id' => $pkg->id, 'due_day' => 1]);

    $billing = app(BillingService::class);
    $payments = app(PaymentService::class);

    $billing->createMonthlyInvoiceForPeriod($custA, '2026-12');
    $billing->createMonthlyInvoiceForPeriod($custB, '2026-11'); // Menunggak

    $paidAt = CarbonImmutable::parse('2026-12-15 10:00:00');
    $payments->recordPayment($custA, 200000, PaymentMethod::Cash, $collectorA, $paidAt);
    $payments->recordPayment($custB, 50000, PaymentMethod::Cash, $collectorB, $paidAt);

    // Voided payment tidak boleh masuk laporan
    $voided = $payments->recordPayment($custA, 100000, PaymentMethod::Transfer, $owner, $paidAt);
    $payments->voidPayment($voided, 'Salah input', $owner);

    Expense::query()->create([
        'category' => ExpenseCategory::Bandwidth,
        'amount' => 120000,
        'spent_at' => '2026-12-05',
        'note' => 'ISP induk',
        'created_by' => $owner->id,
    ]);

    $reports = app(ReportService::class);
    $pl = $reports->profitAndLoss('2026-12');

    expect($pl['income'])->toBe(250000)
        ->and($pl['total_expenses'])->toBe(120000)
        ->and($pl['net_profit'])->toBe(130000)
        ->and($pl['payment_count'])->toBe(2);

    // Tunggakan: custB sisa 150.000
    $arrears = $reports->arrears();
    expect($arrears['count'])->toBe(1)
        ->and($arrears['total_arrears'])->toBe(150000);

    // Kolektor hanya melihat setorannya sendiri
    $depCollectorA = $reports->collectorDeposits($collectorA, '2026-12-01', '2026-12-31');
    expect($depCollectorA['grand_total'])->toBe(200000)
        ->and($depCollectorA['rows'])->toHaveCount(1);

    $depOwner = $reports->collectorDeposits($owner, '2026-12-01', '2026-12-31');
    expect($depOwner['grand_total'])->toBe(250000)
        ->and($depOwner['rows'])->toHaveCount(2);

    // Grafik 12 bulan memiliki 12 label dan 12 nilai
    $chart = $reports->incomeLast12Months();
    expect($chart['labels'])->toHaveCount(12)
        ->and($chart['values'])->toHaveCount(12);
});

test('finance, expense, and report export permissions match PRD role matrix', function () {
    $owner = reportUser(UserRole::Owner);
    $admin = reportUser(UserRole::Admin);
    $collector = reportUser(UserRole::Collector);
    $tech = reportUser(UserRole::Technician);

    // Dashboard admin untuk Owner & Admin; staf lapangan (Kolektor & Teknisi) diarahkan ke /lapangan (S7)
    $this->actingAs($owner)->get('/admin')->assertSuccessful();
    $this->actingAs($admin)->get('/admin')->assertSuccessful();
    $this->actingAs($collector)->get('/admin')->assertRedirect('/lapangan');
    $this->actingAs($tech)->get('/admin')->assertRedirect('/lapangan');

    // Pengeluaran khusus Owner
    $this->actingAs($owner)->get('/admin/expenses')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/expenses')->assertForbidden();
    $this->actingAs($collector)->get('/admin/expenses')->assertForbidden();
    $this->actingAs($tech)->get('/admin/expenses')->assertForbidden();

    // Halaman laporan: Owner, Admin, Kolektor boleh; Teknisi tidak
    $this->actingAs($owner)->get('/admin/reports')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/reports')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/reports')->assertSuccessful();
    $this->actingAs($tech)->get('/admin/reports')->assertForbidden();

    // Ekspor Excel & PDF
    $this->actingAs($owner)->get('/admin/downloads/reports/profit-loss/xlsx')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/downloads/reports/profit-loss/pdf')->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');
    $this->actingAs($admin)->get('/admin/downloads/reports/profit-loss/pdf')->assertForbidden();
    $this->actingAs($admin)->get('/admin/downloads/reports/arrears/xlsx')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/downloads/reports/collector-deposits/pdf')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/downloads/reports/revenue/xlsx')->assertForbidden();
});
