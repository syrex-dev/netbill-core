<?php

use App\Contracts\RouterGateway;
use App\Enums\CustomerStatus;
use App\Enums\MessageType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\IsolationService;
use Carbon\CarbonImmutable;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
});

function aud2User(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('T1: real mode without active router or pppoe username fails isolation and unisolation without changing status or queueing WA', function () {
    Queue::fake();
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');

    $pkg = Package::factory()->create(['price' => 150000, 'pppoe_profile' => 'p10']);

    // Kasus 1: tidak ada router aktif sama sekali
    $customerNoRouter = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => null,
        'pppoe_username' => 'user_no_router',
        'status' => CustomerStatus::Active,
        'auto_isolation_enabled' => true,
    ]);

    $service = app(IsolationService::class);
    $resNoRouter = $service->isolateCustomer($customerNoRouter, aud2User(UserRole::Owner), null, true);

    expect($resNoRouter['success'])->toBeFalse()
        ->and($customerNoRouter->fresh()->status)->toBe(CustomerStatus::Active)
        ->and(Message::query()->where('customer_id', $customerNoRouter->id)->where('type', MessageType::Isolated->value)->exists())->toBeFalse()
        ->and(RouterLog::query()->where('customer_id', $customerNoRouter->id)->where('result', 'failed')->where('simulated', false)->exists())->toBeTrue();

    // Kasus 2: router ada, tetapi username PPPoE kosong
    $router = Router::query()->create([
        'name' => 'RB5009',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'verify_ssl' => true,
        'username' => 'api',
        'password' => 'secret',
        'isolation_profile' => 'isolir',
        'is_active' => true,
    ]);

    $customerNoUser = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => null,
        'status' => CustomerStatus::Active,
        'auto_isolation_enabled' => true,
    ]);

    $resNoUser = $service->isolateCustomer($customerNoUser, aud2User(UserRole::Owner), null, true);

    expect($resNoUser['success'])->toBeFalse()
        ->and($customerNoUser->fresh()->status)->toBe(CustomerStatus::Active)
        ->and(Message::query()->where('customer_id', $customerNoUser->id)->where('type', MessageType::Isolated->value)->exists())->toBeFalse()
        ->and(RouterLog::query()->where('customer_id', $customerNoUser->id)->where('result', 'failed')->where('simulated', false)->exists())->toBeTrue();

    // Kasus 3: buka isolir tanpa username di mode asli juga wajib gagal
    $customerIsolatedNoUser = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => '',
        'status' => CustomerStatus::Isolated,
    ]);

    $resUniso = $service->unisolateCustomer($customerIsolatedNoUser, aud2User(UserRole::Owner));

    expect($resUniso['success'])->toBeFalse()
        ->and($customerIsolatedNoUser->fresh()->status)->toBe(CustomerStatus::Isolated);
});

test('T2: simulation mode logs simulated command without marking customer isolated or queueing real WA notice', function () {
    Queue::fake();
    Setting::setValue('mikrotik.simulation_mode', true, 'mikrotik');

    $router = Router::query()->create([
        'name' => 'RB5009 Sim',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'verify_ssl' => true,
        'username' => 'api',
        'password' => 'secret',
        'isolation_profile' => 'isolir',
        'is_active' => true,
    ]);
    $pkg = Package::factory()->create(['price' => 200000, 'pppoe_profile' => 'profile-20m']);

    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'slamet_ga',
        'due_day' => 1,
        'status' => CustomerStatus::Active,
        'auto_isolation_enabled' => true,
        'original_pppoe_profile' => null,
    ]);

    app(BillingService::class)->createMonthlyInvoiceForPeriod($customer, '2026-12');

    // Manual isolate di mode simulasi
    $manualRes = app(IsolationService::class)->isolateCustomer($customer, aud2User(UserRole::Owner), null, true);

    expect($manualRes['success'])->toBeTrue()
        ->and($manualRes['simulated'] ?? false)->toBeTrue()
        ->and($customer->fresh()->status)->toBe(CustomerStatus::Active)
        ->and($customer->fresh()->original_pppoe_profile)->toBeNull()
        ->and(Message::query()->where('customer_id', $customer->id)->where('type', MessageType::Isolated->value)->exists())->toBeFalse()
        ->and(RouterLog::query()->where('customer_id', $customer->id)->where('action', 'isolate')->where('simulated', true)->exists())->toBeTrue();

    // Auto isolate di mode simulasi
    $autoRes = app(IsolationService::class)->autoIsolateOverdue(CarbonImmutable::parse('2026-12-20'));

    expect($autoRes['isolated'])->toBe(0)
        ->and($customer->fresh()->status)->toBe(CustomerStatus::Active)
        ->and(Message::query()->where('customer_id', $customer->id)->where('type', MessageType::Isolated->value)->exists())->toBeFalse();
});

test('T4: generateMonthlyInvoices catches up missed due dates when scheduler was down past due date', function () {
    $pkg = Package::factory()->create(['price' => 175000]);

    // Pelanggan dipasang sejak Oktober, jatuh tempo tgl 5
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'due_day' => 5,
        'installed_at' => '2026-10-01',
        'status' => CustomerStatus::Active,
    ]);

    // Scheduler baru hidup tgl 8 Desember (lewat jatuh tempo 5 Desember)
    $billing = app(BillingService::class);
    $res = $billing->generateMonthlyInvoices(CarbonImmutable::parse('2026-12-08'));

    expect($res['created'])->toBeGreaterThanOrEqual(1)
        ->and(\App\Models\Invoice::query()
            ->where('customer_id', $customer->id)
            ->where('period', '2026-12')
            ->exists())->toBeTrue();

    // Kasus lintas bulan: pelanggan dipasang Oktober, JT tgl 30, scheduler hidup 2 Desember
    $crossMonthCustomer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'due_day' => 30,
        'installed_at' => '2026-10-01',
        'status' => CustomerStatus::Active,
    ]);

    $billing->generateMonthlyInvoices(CarbonImmutable::parse('2026-12-02'));

    expect(\App\Models\Invoice::query()
        ->where('customer_id', $crossMonthCustomer->id)
        ->where('period', '2026-11')
        ->exists())->toBeTrue();

    // Pelanggan baru dipasang 2026-12-06 tidak boleh ditagih retroaktif untuk tgl 5 Desember
    $newCustomer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'due_day' => 5,
        'installed_at' => '2026-12-06',
        'status' => CustomerStatus::Active,
    ]);

    $billing->generateMonthlyInvoices(CarbonImmutable::parse('2026-12-08'));

    expect(\App\Models\Invoice::query()
        ->where('customer_id', $newCustomer->id)
        ->where('period', '2026-12')
        ->exists())->toBeFalse();
});
