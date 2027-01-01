<?php

use App\Enums\CollectorDepositStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Filament\Resources\CollectorDepositResource\Pages\CreateCollectorDeposit;
use App\Models\CollectorDeposit;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\CollectorDepositService;
use App\Services\Billing\PaymentService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class]);
    Storage::fake('local');
});

function depUser(UserRole $role, string $name = 'User'): User
{
    $user = User::factory()->create(['name' => $name, 'is_active' => true]);
    $user->assignRole($role->value);

    return $user;
}

test('collector submits deposit via /lapangan, owner approves, and cash balance updates accurately', function () {
    $owner = depUser(UserRole::Owner, 'Owner');
    $collector = depUser(UserRole::Collector, 'Budi Kolektor');
    $pkg = Package::factory()->create(['price' => 200000]);
    $cust = Customer::factory()->create(['package_id' => $pkg->id, 'collector_id' => $collector->id]);

    app(BillingService::class)->createMonthlyInvoiceForPeriod($cust, now()->format('Y-m'));
    app(PaymentService::class)->recordPayment($cust, 200000, PaymentMethod::Cash, $collector);

    $svc = app(CollectorDepositService::class);
    $s1 = $svc->cashSummary($collector);
    expect($s1['total_cash_collected'])->toBe(200000)
        ->and($s1['cash_on_hand'])->toBe(200000)
        ->and($s1['unsubmitted_cash'])->toBe(200000);

    // Kolektor melihat ringkasan & ajukan setoran dengan bukti foto
    $this->actingAs($collector)->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Setoran Kas ke Owner / Admin')
        ->assertSee('Setor ke Owner / Admin');

    $proof = UploadedFile::fake()->image('bukti-setoran.png', 300, 300);
    $this->actingAs($collector)->post('/lapangan/deposits', [
        'amount' => 150000,
        'method' => 'transfer',
        'notes' => 'Setoran tahap 1',
        'proof' => $proof,
    ])->assertRedirect(route('field.pwa').'#setoran');

    $deposit = CollectorDeposit::query()->first();
    expect($deposit)->not->toBeNull()
        ->and($deposit->status)->toBe(CollectorDepositStatus::Pending)
        ->and($deposit->entry_source)->toBe('collector_app')
        ->and($deposit->amount)->toBe(150000)
        ->and($deposit->proof_path)->not->toBeNull()
        ->and(Storage::disk('local')->exists($deposit->proof_path))->toBeTrue();

    // Saat pending, cash_on_hand masih 200.000, unsubmitted_cash tinggal 50.000
    $s2 = $svc->cashSummary($collector);
    expect($s2['cash_on_hand'])->toBe(200000)
        ->and($s2['total_pending'])->toBe(150000)
        ->and($s2['unsubmitted_cash'])->toBe(50000);

    // Owner menyetujui setoran -> cash_on_hand turun jadi 50.000
    $svc->approve($deposit, $owner, 'Uang masuk BCA');
    $s3 = $svc->cashSummary($collector);
    expect($deposit->fresh()->status)->toBe(CollectorDepositStatus::Approved)
        ->and($deposit->fresh()->received_by)->toBe($owner->id)
        ->and($s3['total_approved'])->toBe(150000)
        ->and($s3['cash_on_hand'])->toBe(50000)
        ->and($s3['total_pending'])->toBe(0);

    // Double approve ditolak
    expect(fn () => $svc->approve($deposit->fresh(), $owner))
        ->toThrow(InvalidArgumentException::class);

    // Akses bukti privat: Owner & kolektor pemilik boleh, kolektor lain & teknisi ditolak
    $otherCollector = depUser(UserRole::Collector, 'Kolektor Lain');
    $tech = depUser(UserRole::Technician, 'Teknisi');
    $proofUrl = route('admin.downloads.collector-deposit-proof', $deposit);

    $this->actingAs($owner)->get($proofUrl)->assertSuccessful();
    $this->actingAs($collector)->get($proofUrl)->assertSuccessful();
    $this->actingAs($otherCollector)->get($proofUrl)->assertForbidden();
    $this->actingAs($tech)->get($proofUrl)->assertForbidden();
});

test('admin or owner can record deposit directly when collector does not bring phone', function () {
    $admin = depUser(UserRole::Admin, 'Rina Admin');
    $collector = depUser(UserRole::Collector, 'Andi Kolektor');
    $pkg = Package::factory()->create(['price' => 150000]);
    $cust = Customer::factory()->create(['package_id' => $pkg->id, 'collector_id' => $collector->id]);

    app(BillingService::class)->createMonthlyInvoiceForPeriod($cust, now()->format('Y-m'));
    app(PaymentService::class)->recordPayment($cust, 150000, PaymentMethod::Cash, $collector);

    Livewire::actingAs($admin)
        ->test(CreateCollectorDeposit::class)
        ->fillForm([
            'collector_id' => $collector->id,
            'amount' => 150000,
            'method' => 'cash',
            'notes' => 'Kolektor tidak bawa HP, setor tunai di kantor.',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $deposit = CollectorDeposit::query()->first();
    expect($deposit)->not->toBeNull()
        ->and($deposit->status)->toBe(CollectorDepositStatus::Approved)
        ->and($deposit->entry_source)->toBe('admin_manual')
        ->and($deposit->received_by)->toBe($admin->id)
        ->and($deposit->recorded_by)->toBe($admin->id)
        ->and($deposit->verified_at)->not->toBeNull();

    $summary = app(CollectorDepositService::class)->cashSummary($collector);
    expect($summary['cash_on_hand'])->toBe(0)
        ->and($summary['total_approved'])->toBe(150000);
});

test('reject deposit requires reason and keeps cash on hand intact', function () {
    $owner = depUser(UserRole::Owner, 'Owner');
    $collector = depUser(UserRole::Collector, 'Sari Kolektor');
    $svc = app(CollectorDepositService::class);

    $deposit = $svc->submitByCollector($collector, 100000, 'transfer');
    expect(fn () => $svc->reject($deposit, $owner, '   '))
        ->toThrow(InvalidArgumentException::class);

    $svc->reject($deposit, $owner, 'Uang belum masuk mutasi rekening.');
    expect($deposit->fresh()->status)->toBe(CollectorDepositStatus::Rejected)
        ->and($deposit->fresh()->reject_reason)->toBe('Uang belum masuk mutasi rekening.');
});

test('collector deposit admin pages enforce permissions', function () {
    $owner = depUser(UserRole::Owner);
    $admin = depUser(UserRole::Admin);
    $collector = depUser(UserRole::Collector);
    $tech = depUser(UserRole::Technician);

    $this->actingAs($owner)->get('/admin/collector-deposits')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/collector-deposits/create')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/collector-deposits')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/collector-deposits/create')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/collector-deposits')->assertForbidden();
    $this->actingAs($tech)->get('/admin/collector-deposits')->assertForbidden();
});
