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

test('T5: /lapangan computes exact totals across all customers and uses server-side search and pagination', function () {
    $area = \App\Models\Area::factory()->create(['name' => 'Area Besar']);
    $pkg = Package::factory()->create(['price' => 100000]);
    $collector = aud2User(UserRole::Collector);
    $collector->assignedAreas()->attach($area->id);

    $billing = app(BillingService::class);

    // Buat 130 pelanggan (nama berurutan agar pelanggan terakhir pasti terpotong oleh limit 80/120 lama)
    $lastCustomer = null;
    for ($i = 1; $i <= 130; $i++) {
        $label = sprintf('Pelanggan-%03d', $i);
        $c = Customer::factory()->create([
            'name' => $i === 130 ? 'Zzz Pelanggan Terakhir 130' : $label,
            'area_id' => $area->id,
            'package_id' => $pkg->id,
            'due_day' => 10,
            'installed_at' => '2026-01-01',
            'status' => CustomerStatus::Active,
        ]);

        // 90 pelanggan pertama + pelanggan ke-130 punya tagihan Rp 100.000 => 90 penunggak = Rp 9.000.000
        if ($i <= 89 || $i === 130) {
            $billing->createMonthlyInvoiceForPeriod($c, '2026-12');
        }
        $lastCustomer = $c;
    }

    $response = $this->actingAs($collector)->get('/lapangan');
    $response->assertSuccessful()
        ->assertSee('Rp 9.000.000')
        ->assertSee('130');

    // Pencarian server menemukan pelanggan ke-130 baik di tab tagihan maupun tab pelanggan
    $searchResponse = $this->actingAs($collector)->get('/lapangan?bill_q=Terakhir&cust_q=Terakhir');
    $searchResponse->assertSuccessful()
        ->assertSee('Zzz Pelanggan Terakhir 130');
    expect($searchResponse->viewData('allMyCustomers'))->toHaveCount(1)
        ->and($searchResponse->viewData('unpaidCustomers'))->toHaveCount(1)
        ->and($searchResponse->viewData('totalDue'))->toBe(9000000)
        ->and($searchResponse->viewData('customerCounts')['all'])->toBe(130);

    // Tanpa pencarian, halaman dipaginasi (bukan langsung memuat 80/120)
    $pagedResponse = $this->actingAs($collector)->get('/lapangan?bill_page=1&cust_page=1');
    $pagedResponse->assertSuccessful();
    expect($pagedResponse->viewData('allMyCustomers')->count())->toBeLessThanOrEqual(25)
        ->and($pagedResponse->viewData('unpaidCustomers')->count())->toBeLessThanOrEqual(25);
});

test('T6: OTP request gives identical response during cooldown for registered and unregistered phones and enforces daily cap', function () {
    $pkg = Package::factory()->create();
    Customer::factory()->create([
        'phone' => '081234567890',
        'package_id' => $pkg->id,
        'status' => CustomerStatus::Active,
    ]);

    $auth = app(\App\Services\Portal\CustomerPortalAuthService::class);

    // 1. Cooldown tidak boleh membedakan nomor terdaftar vs tidak terdaftar
    $regFirst = $auth->requestOtp('081234567890');
    $regSecond = $auth->requestOtp('081234567890');

    $unregFirst = $auth->requestOtp('081299999999');
    $unregSecond = $auth->requestOtp('081299999999');

    expect($regFirst['sent'])->toBeTrue()
        ->and($regSecond['sent'])->toBe($unregSecond['sent'])
        ->and($regSecond['message'])->toBe($unregSecond['message'])
        ->and($regSecond)->not->toHaveKey('cooldown')
        ->and($unregFirst['sent'])->toBeTrue();

    // 2. Batas harian OTP per nomor (maks 5 per hari)
    $phone = '081255551111';
    Customer::factory()->create([
        'phone' => $phone,
        'package_id' => $pkg->id,
        'status' => CustomerStatus::Active,
    ]);

    for ($i = 0; $i < 5; $i++) {
        \Illuminate\Support\Facades\Cache::forget('portal_otp_cd:6281255551111');
        \App\Models\CustomerPortalOtp::query()
            ->where('phone', '6281255551111')
            ->update(['created_at' => now()->subMinutes(10)]);
        $auth->requestOtp($phone);
    }

    \Illuminate\Support\Facades\Cache::forget('portal_otp_cd:6281255551111');
    \App\Models\CustomerPortalOtp::query()
        ->where('phone', '6281255551111')
        ->update(['created_at' => now()->subMinutes(10)]);
    $sixth = $auth->requestOtp($phone);

    // OTP ke-6 tetap mengembalikan pesan generik tetapi tidak membuat OTP baru di DB
    expect($sixth['sent'])->toBeTrue()
        ->and($sixth['message'])->toBe($regFirst['message'])
        ->and(\App\Models\CustomerPortalOtp::query()->where('phone', '6281255551111')->count())->toBe(5);
});

test('T7: Permissions-Policy allows same-origin geolocation for /daftar and /lapangan GPS buttons', function () {
    $response = $this->get('/daftar');
    $response->assertSuccessful();
    expect($response->headers->get('Permissions-Policy'))->toContain('geolocation=(self)');

    $owner = aud2User(UserRole::Owner);
    $fieldResponse = $this->actingAs($owner)->get('/lapangan');
    $fieldResponse->assertSuccessful();
    expect($fieldResponse->headers->get('Permissions-Policy'))->toContain('geolocation=(self)');
});

test('T8: MikroTik TLS defaults to encrypted port 8729 with verify_ssl enabled and never sets ADH:ALL cipher', function () {
    $router = new Router([
        'name' => 'RB5009 Baru',
        'host' => '10.77.0.1',
        'username' => 'api',
        'password' => 'secret',
    ]);

    expect($router->port)->toBe(8729)
        ->and($router->use_ssl)->toBeTrue()
        ->and($router->verify_ssl)->toBeTrue();

    // Cek default DB langsung setelah insert tanpa spesifikasi port/use_ssl/verify_ssl
    $id = \Illuminate\Support\Facades\DB::table('routers')->insertGetId([
        'name' => 'RB5009 DB Default',
        'host' => '10.77.0.2',
        'username' => 'api',
        'password' => encrypt('secret'),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $row = \Illuminate\Support\Facades\DB::table('routers')->where('id', $id)->first();
    expect((int) $row->port)->toBe(8729)
        ->and((bool) $row->use_ssl)->toBeTrue()
        ->and((bool) $row->verify_ssl)->toBeTrue();

    // Pastikan MikroTikRouterGateway tidak lagi memakai cipher ADH:ALL yang rentan MITM
    $gatewaySource = file_get_contents(app_path('Services/MikroTik/MikroTikRouterGateway.php'));
    expect($gatewaySource)->not->toContain('ADH:ALL');
});

test('T9: creating a PPPoE secret saves generated password encrypted on customer and returns it without logging plaintext', function () {
    $router = Router::query()->create([
        'name' => 'RB5009',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'verify_ssl' => true,
        'username' => 'api',
        'password' => 'secret',
        'isolation_profile' => 'isolir',
        'read_only' => false,
        'is_active' => true,
    ]);
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-20m']);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'pelanggan_baru_t9',
        'status' => CustomerStatus::Active,
    ]);

    $res = app(\App\Services\MikroTik\CustomerRouterSyncService::class)->syncCustomer($customer, 'create', aud2User(UserRole::Owner));

    expect($res['success'])->toBeTrue()
        ->and($res['generated_password'] ?? null)->not->toBeNull()
        ->and(strlen((string) $res['generated_password']))->toBeGreaterThanOrEqual(12);

    $generatedPassword = (string) $res['generated_password'];
    $rawDbValue = \Illuminate\Support\Facades\DB::table('customers')->where('id', $customer->id)->value('pppoe_password');

    expect($rawDbValue)->not->toBeNull()
        ->and($rawDbValue)->not->toBe($generatedPassword)
        ->and($customer->fresh()->pppoe_password)->toBe($generatedPassword)
        ->and($customer->fresh()->toArray())->not->toHaveKey('pppoe_password');

    // Password plaintext tidak boleh bocor ke RouterLog
    $log = RouterLog::query()->where('customer_id', $customer->id)->where('action', 'sync_create')->first();
    expect($log)->not->toBeNull()
        ->and($log->message)->not->toContain($generatedPassword);
});

test('T10: backup script includes DB, uploaded files, and APP_KEY; restore guide targets a clean empty database', function () {
    $backupScript = file_get_contents(base_path('scripts/backup-db.sh'));
    $deployDoc = file_get_contents(base_path('docs/DEPLOY.md'));

    expect($backupScript)->toContain('pg_dump')
        ->and($backupScript)->toContain('storage/app')
        ->and($backupScript)->toContain('APP_KEY')
        ->and($backupScript)->toContain('chmod 600');

    expect($deployDoc)->toContain('createdb')
        ->and($deployDoc)->toContain('storage/app')
        ->and($deployDoc)->toContain('APP_KEY')
        ->and($deployDoc)->toContain('ON_ERROR_STOP=1');
});
