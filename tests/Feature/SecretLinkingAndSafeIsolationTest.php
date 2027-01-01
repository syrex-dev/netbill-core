<?php

use App\Contracts\RouterGateway;
use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Filament\Pages\MatchSecretsPage;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\MikroTik\CustomerRouterSyncService;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\IsolationService;
use App\Services\MikroTik\MikroTikRouterGateway;
use Carbon\CarbonImmutable;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
});

function slUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

function slRouter(array $overrides = []): Router
{
    return Router::query()->create(array_merge([
        'name' => 'RB5009 Utama',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'tantricell-api',
        'password' => 'rahasia-api',
        'isolation_profile' => 'isolir',
        'managed_comment_prefix' => 'TantriCell',
        'read_only' => true,
        'is_active' => true,
    ], $overrides));
}

// ============================================================
// POIN 1: Secret tanpa penanda TantriCell & isolir otomatis mati default
// ============================================================

test('poin 1: auto isolation is disabled by default until enabled per customer', function () {
    Queue::fake();
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $this->fakeRouter->simulateResponses = false;

    $router = slRouter();
    $pkg = Package::factory()->create(['price' => 200000, 'pppoe_profile' => 'profile-20m']);

    $defaultCustomer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'manual_winbox',
        'due_day' => 1,
        'status' => CustomerStatus::Active,
        // auto_isolation_enabled TIDAK di-set -> harus default false
    ]);
    $optedInCustomer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'slamet_ga',
        'due_day' => 1,
        'status' => CustomerStatus::Active,
        'auto_isolation_enabled' => true,
    ]);

    expect($defaultCustomer->auto_isolation_enabled)->toBeFalse()
        ->and($defaultCustomer->fresh()->auto_isolation_enabled)->toBeFalse();

    $billing = app(BillingService::class);
    $billing->createMonthlyInvoiceForPeriod($defaultCustomer, '2026-12'); // JT 2026-12-01
    $billing->createMonthlyInvoiceForPeriod($optedInCustomer, '2026-12');

    // Telat 15 hari -> hanya pelanggan dengan auto_isolation_enabled = true yang diisolir
    $res = app(IsolationService::class)->autoIsolateOverdue(CarbonImmutable::parse('2026-12-16'));

    expect($res['isolated'])->toBe(1)
        ->and($defaultCustomer->fresh()->status)->toBe(CustomerStatus::Active)
        ->and($optedInCustomer->fresh()->status)->toBe(CustomerStatus::Isolated);
});

test('poin 1: manual isolation of Winbox secret without TantriCell prefix is allowed and exposes confirmation metadata', function () {
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $this->fakeRouter->simulateResponses = false;
    $router = slRouter(['read_only' => false]);
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-10m']);
    $customer = Customer::factory()->create([
        'name' => 'Pak Hendra Winbox',
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'manual_winbox', // FakeRouterGateway: profile-20m, comment "Dibuat manual di Winbox"
        'status' => CustomerStatus::Active,
    ]);

    $service = app(IsolationService::class);
    $confirmInfo = $service->inspectSecretForConfirmation($customer);

    expect($confirmInfo['has_secret'])->toBeTrue()
        ->and($confirmInfo['pppoe_username'])->toBe('manual_winbox')
        ->and($confirmInfo['profile'])->toBe('profile-20m')
        ->and($confirmInfo['is_managed'])->toBeFalse();

    $res = $service->isolateCustomer($customer, slUser(UserRole::Owner), null, false);

    expect($res['success'])->toBeTrue()
        ->and($customer->fresh()->status)->toBe(CustomerStatus::Isolated)
        ->and($customer->fresh()->original_pppoe_profile)->toBe('profile-20m');
});

// ============================================================
// POIN 2: Simpan profil asli secret sebelum isolir & pulihkan saat dibuka
// ============================================================

test('poin 2: isolating saves actual secret profile and unisolating restores that exact profile instead of package profile', function () {
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $this->fakeRouter->simulateResponses = false;
    $router = slRouter(['read_only' => false]);
    // Paket di web adalah profile-10m, tetapi secret asli di router memakai profile-20m!
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-10m']);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'manual_winbox', // Di FakeRouterGateway profil aslinya adalah 'profile-20m'
        'status' => CustomerStatus::Active,
    ]);

    $owner = slUser(UserRole::Owner);
    $service = app(IsolationService::class);

    $isoRes = $service->isolateCustomer($customer, $owner, null, false);
    $customer->refresh();

    expect($isoRes['success'])->toBeTrue()
        ->and($customer->status)->toBe(CustomerStatus::Isolated)
        ->and($customer->original_pppoe_profile)->toBe('profile-20m');

    // Buka isolir -> harus mengembalikan ke 'profile-20m' (bukan 'profile-10m'!)
    $unisoRes = $service->unisolateCustomer($customer, $owner);
    $customer->refresh();

    $lastCmd = end($this->fakeRouter->commands);

    expect($unisoRes['success'])->toBeTrue()
        ->and($customer->status)->toBe(CustomerStatus::Active)
        ->and($customer->original_pppoe_profile)->toBeNull()
        ->and($lastCmd['action'])->toBe('unisolate')
        ->and($lastCmd['profile'])->toBe('profile-20m');
});

// ============================================================
// POIN 3: Jika perintah ditolak/gagal (mis. read_only), status web tidak berubah
// ============================================================

test('poin 3: failed or read_only rejected router command does NOT change customer status or original profile', function () {
    $router = slRouter(['read_only' => true]);
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-10m']);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'slamet_ga',
        'status' => CustomerStatus::Active,
        'original_pppoe_profile' => null,
    ]);

    // Simulasi penolakan read_only dari gateway nyata
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $realGw = new MikroTikRouterGateway;
    $denied = $realGw->isolate($router, 'slamet_ga', 'isolir');
    expect($denied['success'])->toBeFalse()
        ->and($denied['message'])->toContain('BACA SAJA');

    // Simulasi IsolationService saat gateway menolak / gagal
    $this->fakeRouter->shouldFail = true;
    $this->fakeRouter->failureMessage = 'Router berada dalam mode BACA SAJA (read-only).';
    $res = app(IsolationService::class)->isolateCustomer($customer, slUser(UserRole::Owner), null, false);
    $customer->refresh();

    expect($res['success'])->toBeFalse()
        ->and($customer->status)->toBe(CustomerStatus::Active)
        ->and($customer->original_pppoe_profile)->toBeNull()
        ->and(RouterLog::query()->where('customer_id', $customer->id)->where('result', 'failed')->exists())->toBeTrue();
});

// ============================================================
// Bagian 12.6: Unik per router, link/unlink web-only, saran & konfirmasi
// ============================================================

test('same pppoe secret can exist on different routers but NOT twice on the same router', function () {
    $routerA = slRouter(['name' => 'Router A', 'host' => '10.77.0.1']);
    $routerB = slRouter(['name' => 'Router B', 'host' => '10.77.0.2']);
    $pkg = Package::factory()->create();

    Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $routerA->id,
        'pppoe_username' => 'shared_name',
    ]);

    // Router berbeda -> BOLEH
    $onB = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $routerB->id,
        'pppoe_username' => 'shared_name',
    ]);
    expect($onB->id)->not->toBeNull();

    // Router sama -> DITOLAK oleh unique index per router
    expect(fn () => Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $routerA->id,
        'pppoe_username' => 'shared_name',
    ]))->toThrow(QueryException::class);
});

test('linking and unlinking secrets only update web database, never write to router, and never expose password', function () {
    $router = slRouter(['read_only' => true]);
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-20m']);

    $customer = Customer::factory()->create([
        'name' => 'Slamet Riyadi',
        'package_id' => $pkg->id,
        'router_id' => null,
        'pppoe_username' => null,
    ]);

    $service = app(CustomerRouterSyncService::class);
    $overview = $service->matchingOverview($router);

    expect($overview['success'])->toBeTrue()
        ->and(count($overview['unlinked_secrets']))->toBe(3)
        ->and(count($overview['unlinked_customers']))->toBe(1);

    // Pastikan password tidak pernah ada pada payload secret
    foreach ($overview['unlinked_secrets'] as $s) {
        expect($s)->not->toHaveKey('password');
    }

    // Saran kecocokan untuk "Slamet Riyadi" harus menyarankan "slamet_ga"
    $custSuggestions = $overview['unlinked_customers'][0]['suggestions'];
    expect($custSuggestions)->not->toBeEmpty()
        ->and($custSuggestions[0]['name'])->toBe('slamet_ga');

    // Tidak ada penghubungan otomatis!
    expect($customer->fresh()->pppoe_username)->toBeNull();

    // Hubungkan secara manual (web-only)
    $linkRes = $service->linkSecret($customer, $router, 'slamet_ga', $custSuggestions[0]);
    expect($linkRes['success'])->toBeTrue()
        ->and($customer->fresh()->pppoe_username)->toBe('slamet_ga')
        ->and($customer->fresh()->router_id)->toBe($router->id)
        ->and($this->fakeRouter->commands)->toBeEmpty(); // TIDAK ADA perintah tulis ke router!

    // Pelanggan lain di router yang sama tidak boleh memakai secret yang sama
    $other = Customer::factory()->create(['package_id' => $pkg->id, 'router_id' => null, 'pppoe_username' => null]);
    $conflictRes = $service->linkSecret($other, $router, 'slamet_ga');
    expect($conflictRes['success'])->toBeFalse();

    // Lepas secret -> web saja, pelanggan tidak terhapus
    $unlinkRes = $service->unlinkSecret($customer->fresh());
    expect($unlinkRes['success'])->toBeTrue()
        ->and($customer->fresh()->pppoe_username)->toBeNull()
        ->and($customer->fresh()->is_online)->toBeFalse()
        ->and($this->fakeRouter->commands)->toBeEmpty();
});

test('MatchSecretsPage renders for owner, forbids collector, confirms link manually, and converts unlinked secret into customer', function () {
    $owner = slUser(UserRole::Owner);
    $collector = slUser(UserRole::Collector);
    $router = slRouter();
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-20m']);
    $customer = Customer::factory()->create([
        'name' => 'Slamet Riyadi',
        'package_id' => $pkg->id,
        'router_id' => null,
        'pppoe_username' => null,
    ]);

    $this->actingAs($collector)->get('/admin/match-secrets')->assertForbidden();

    $this->actingAs($owner);
    $component = Livewire::test(MatchSecretsPage::class)
        ->assertSuccessful()
        ->call('requestLink', $customer->id, 'slamet_ga')
        ->assertSet('pendingLink.secret_name', 'slamet_ga');

    // Sebelum konfirmasi, belum terhubung
    expect($customer->fresh()->pppoe_username)->toBeNull();

    // Setelah konfirmasi, terhubung & tidak menulis ke router
    $component->call('confirmLink');
    expect($customer->fresh()->pppoe_username)->toBe('slamet_ga')
        ->and($this->fakeRouter->commands)->toBeEmpty();

    // Secret tanpa pelanggan langsung dijadikan pelanggan baru
    $component->call('openNewCustomerModal', 'manual_winbox')
        ->set('newCustomerForm.name', 'Pelanggan Manual Baru')
        ->set('newCustomerForm.phone', '081234567890')
        ->call('confirmCreateCustomerFromSecret');

    expect(Customer::query()->where('pppoe_username', 'manual_winbox')->where('router_id', $router->id)->exists())->toBeTrue();
});
