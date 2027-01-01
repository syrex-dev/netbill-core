<?php

use App\Contracts\RouterGateway;
use App\Enums\CustomerStatus;
use App\Enums\MessageType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Jobs\UnisolateCustomerJob;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\IsolationService;
use App\Services\MikroTik\MikroTikRouterGateway;
use Carbon\CarbonImmutable;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
});

function mtUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('router password is stored encrypted in database', function () {
    $router = Router::query()->create([
        'name' => 'MikroTik Utama',
        'host' => '192.168.88.1',
        'port' => 8728,
        'username' => 'admin',
        'password' => 'rahasia-super-aman',
        'isolation_profile' => 'isolir',
    ]);

    $rawPassword = DB::table('routers')->where('id', $router->id)->value('password');
    expect($rawPassword)->not->toBe('rahasia-super-aman')
        ->and($router->fresh()->password)->toBe('rahasia-super-aman');
});

test('real mikrotik gateway simulation mode does not touch router', function () {
    Setting::setValue('mikrotik.simulation_mode', true, 'mikrotik');
    $router = Router::query()->create([
        'name' => 'Router Test',
        'host' => '10.255.255.1', // tidak bisa dijangkau
        'port' => 8728,
        'username' => 'api',
        'password' => 'secret',
        'isolation_profile' => 'isolir',
    ]);

    $gw = new MikroTikRouterGateway;
    $test = $gw->testConnection($router);
    $iso = $gw->isolate($router, 'user01', 'isolir');
    $uniso = $gw->unisolate($router, 'user01', 'profile-20m');

    expect($test['success'])->toBeTrue()->and($test['simulated'])->toBeTrue()
        ->and($iso['success'])->toBeTrue()->and($iso['simulated'])->toBeTrue()
        ->and($uniso['success'])->toBeTrue()->and($uniso['simulated'])->toBeTrue();
});

test('auto isolate respects 7 day grace period and isolation_exempt flag, logs commands, and queues WA notice', function () {
    Queue::fake();
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $this->fakeRouter->simulateResponses = false;

    $router = Router::query()->create([
        'name' => 'RB750Gr3',
        'host' => '192.168.88.1',
        'port' => 8728,
        'username' => 'admin',
        'password' => 'pass',
        'isolation_profile' => 'isolir',
        'is_active' => true,
    ]);
    $pkg = Package::factory()->create(['price' => 200000, 'pppoe_profile' => 'profile-20m']);

    $overdueCustomer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'budi_pppoe',
        'due_day' => 1,
        'status' => CustomerStatus::Active,
        'isolation_exempt' => false,
        'auto_isolation_enabled' => true,
    ]);
    $exemptCustomer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'vip_pppoe',
        'due_day' => 1,
        'status' => CustomerStatus::Active,
        'isolation_exempt' => true,
        'auto_isolation_enabled' => true,
    ]);

    $billing = app(BillingService::class);
    $billing->createMonthlyInvoiceForPeriod($overdueCustomer, '2026-12'); // JT 2026-12-01
    $billing->createMonthlyInvoiceForPeriod($exemptCustomer, '2026-12');

    // Baru telat 5 hari -> belum boleh isolir
    $res5 = app(IsolationService::class)->autoIsolateOverdue(CarbonImmutable::parse('2026-12-06'));
    expect($res5['isolated'])->toBe(0)
        ->and($overdueCustomer->fresh()->status)->toBe(CustomerStatus::Active);

    // Telat 10 hari -> isolir pelanggan normal, lewati yang dikecualikan
    $res10 = app(IsolationService::class)->autoIsolateOverdue(CarbonImmutable::parse('2026-12-11'));
    expect($res10['isolated'])->toBe(1)
        ->and($overdueCustomer->fresh()->status)->toBe(CustomerStatus::Isolated)
        ->and($exemptCustomer->fresh()->status)->toBe(CustomerStatus::Active)
        ->and(RouterLog::query()->where('action', 'isolate')->where('customer_id', $overdueCustomer->id)->exists())->toBeTrue()
        ->and(Message::query()->where('type', MessageType::Isolated->value)->where('customer_id', $overdueCustomer->id)->exists())->toBeTrue();
});

test('paying off all overdue invoices automatically unisolates customer', function () {
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $this->fakeRouter->simulateResponses = false;
    $router = Router::query()->create([
        'name' => 'RB750Gr3',
        'host' => '192.168.88.1',
        'port' => 8728,
        'username' => 'admin',
        'password' => 'pass',
        'isolation_profile' => 'isolir',
        'is_active' => true,
    ]);
    $pkg = Package::factory()->create(['price' => 150000, 'pppoe_profile' => 'profile-10m']);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'siti_pppoe',
        'due_day' => 1,
        'status' => CustomerStatus::Isolated,
    ]);

    // Tagihan bulan lalu (menunggak)
    app(BillingService::class)->createMonthlyInvoiceForPeriod($customer, now()->subMonth()->format('Y-m'));

    // Lunasi tagihan -> otomatis mengantrekan UnisolateCustomerJob (AUD-05)
    Queue::fake();
    app(PaymentService::class)->recordPayment($customer, 150000, PaymentMethod::Cash, mtUser(UserRole::Owner));

    Queue::assertPushed(UnisolateCustomerJob::class, fn (UnisolateCustomerJob $job): bool => $job->customerId === $customer->id);

    // Jalankan job -> status menjadi Aktif & log tercatat
    (new UnisolateCustomerJob($customer->id))->handle(app(IsolationService::class));

    expect($customer->fresh()->status)->toBe(CustomerStatus::Active)
        ->and(RouterLog::query()->where('action', 'unisolate')->where('customer_id', $customer->id)->exists())->toBeTrue();
});

test('router and log pages are restricted to owner', function () {
    $owner = mtUser(UserRole::Owner);
    $admin = mtUser(UserRole::Admin);
    $collector = mtUser(UserRole::Collector);
    $tech = mtUser(UserRole::Technician);

    $this->actingAs($owner)->get('/admin/routers')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/router-logs')->assertSuccessful();

    foreach ([$admin, $collector, $tech] as $user) {
        $this->actingAs($user)->get('/admin/routers')->assertForbidden();
        $this->actingAs($user)->get('/admin/router-logs')->assertForbidden();
    }
});
