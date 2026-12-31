<?php

use App\Contracts\RouterGateway;
use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Filament\Pages\RouterSyncPage;
use App\Jobs\SyncCustomerToRouterJob;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\MikroTik\CustomerRouterSyncService;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\MikroTikRouterGateway;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
});

function p10User(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

function p10Router(): Router
{
    return Router::query()->create([
        'name' => 'RB5009 Utama',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'tc-api',
        'password' => 'secret-pw',
        'read_only' => true,
        'isolation_profile' => 'isolir',
        'managed_comment_prefix' => 'TantriCell',
        'is_active' => true,
    ]);
}

test('diff accurately detects matched, only in router, only in web, profile mismatch, and status mismatch', function () {
    $router = p10Router();
    $pkg10 = Package::factory()->create(['name' => 'Paket 10M', 'speed_mbps' => 10, 'pppoe_profile' => 'profile-10m']);
    $pkg20 = Package::factory()->create(['name' => 'Paket 20M', 'speed_mbps' => 20, 'pppoe_profile' => 'profile-20m']);

    // FakeRouterGateway returns: slamet_ga (profile-20m, active, TantriCell:PLG-0001),
    // siti_ga (profile-10m, active, TantriCell:PLG-0002), manual_winbox (profile-20m, active, manual comment)
    Customer::factory()->create([
        'name' => 'Slamet',
        'package_id' => $pkg20->id,
        'router_id' => $router->id,
        'pppoe_username' => 'slamet_ga',
        'status' => CustomerStatus::Active,
    ]);

    // siti_ga: web says Stopped & pkg20, router says Active & profile-10m -> mismatch status (and profile skipped for Stopped)
    Customer::factory()->create([
        'name' => 'Siti',
        'package_id' => $pkg20->id,
        'router_id' => $router->id,
        'pppoe_username' => 'siti_ga',
        'status' => CustomerStatus::Stopped,
    ]);

    // manual_winbox: web says pkg10, router says profile-20m (manual Winbox comment -> is_managed = false)
    Customer::factory()->create([
        'name' => 'Manual User',
        'package_id' => $pkg10->id,
        'router_id' => $router->id,
        'pppoe_username' => 'manual_winbox',
        'status' => CustomerStatus::Active,
    ]);

    // only in web
    Customer::factory()->create([
        'name' => 'Web Only',
        'package_id' => $pkg10->id,
        'router_id' => $router->id,
        'pppoe_username' => 'web_only_user',
        'status' => CustomerStatus::Active,
    ]);

    $diff = app(CustomerRouterSyncService::class)->diff($router);

    expect($diff['success'])->toBeTrue()
        ->and($diff['matched_count'])->toBe(1)
        ->and($diff['only_in_router'])->toBeEmpty()
        ->and(collect($diff['only_in_web'])->pluck('pppoe_username')->all())->toBe(['web_only_user'])
        ->and(collect($diff['profile_mismatches'])->pluck('pppoe_username')->all())->toBe(['manual_winbox'])
        ->and($diff['profile_mismatches'][0]['is_managed'])->toBeFalse()
        ->and(collect($diff['status_mismatches'])->pluck('pppoe_username')->all())->toBe(['siti_ga'])
        ->and($diff['status_mismatches'][0]['is_managed'])->toBeTrue();
});

test('diff surfaces router secrets not yet in web with package auto-match suggestion', function () {
    $router = p10Router();
    $pkg20 = Package::factory()->create(['name' => 'Paket 20M', 'speed_mbps' => 20, 'pppoe_profile' => 'profile-20m']);

    $diff = app(CustomerRouterSyncService::class)->diff($router);

    expect($diff['only_in_router'])->toHaveCount(3);
    $slamet = collect($diff['only_in_router'])->firstWhere('name', 'slamet_ga');
    expect($slamet['suggested_package_id'])->toBe($pkg20->id)
        ->and($slamet['suggested_package_name'])->toBe('Paket 20M');
});

test('importSecrets creates customers with matched package and skips duplicates', function () {
    $router = p10Router();
    $pkg10 = Package::factory()->create(['name' => 'Paket 10M', 'speed_mbps' => 10, 'pppoe_profile' => 'profile-10m']);
    $pkg20 = Package::factory()->create(['name' => 'Paket 20M', 'speed_mbps' => 20, 'pppoe_profile' => 'profile-20m']);

    Customer::factory()->create([
        'package_id' => $pkg10->id,
        'router_id' => $router->id,
        'pppoe_username' => 'slamet_ga',
    ]);

    $res = app(CustomerRouterSyncService::class)->importSecrets($router, [
        ['username' => 'slamet_ga', 'profile' => 'profile-20m'],
        ['username' => 'siti_ga', 'profile' => 'profile-10m', 'name' => 'Siti Aminah'],
    ], 15);

    expect($res['created'])->toBe(1)
        ->and($res['skipped'])->toBe(1)
        ->and($res['errors'])->toBeEmpty();

    $imported = Customer::query()->where('pppoe_username', 'siti_ga')->first();
    expect($imported)->not->toBeNull()
        ->and($imported->name)->toBe('Siti Aminah')
        ->and($imported->package_id)->toBe($pkg10->id)
        ->and($imported->router_id)->toBe($router->id)
        ->and($imported->due_day)->toBe(15)
        ->and($imported->code)->not->toBeEmpty();
});

test('read_only router blocks all phase 10 write commands when simulation mode is off', function () {
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $router = p10Router();

    $gw = new MikroTikRouterGateway;
    $create = $gw->createPppoeSecret($router, 'user_baru', 'pw1234', 'profile-10m', 'TantriCell:PLG-0099');
    $update = $gw->updatePppoeSecretProfile($router, 'user_baru', 'profile-20m', 'TantriCell');
    $disable = $gw->setPppoeSecretDisabled($router, 'user_baru', true, 'TantriCell');

    expect($create['success'])->toBeFalse()->and($create['message'])->toContain('BACA SAJA')
        ->and($update['success'])->toBeFalse()->and($update['message'])->toContain('BACA SAJA')
        ->and($disable['success'])->toBeFalse()->and($disable['message'])->toContain('BACA SAJA');
});

test('syncCustomer logs all sync actions and disables secret instead of deleting', function () {
    $owner = p10User(UserRole::Owner);
    $router = p10Router();
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-20m']);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'budi_pppoe',
        'status' => CustomerStatus::Active,
    ]);

    $service = app(CustomerRouterSyncService::class);
    $service->syncCustomer($customer, 'create', $owner);
    $service->syncCustomer($customer, 'update_profile', $owner);
    $service->syncCustomer($customer, 'disable', $owner);
    $service->syncCustomer($customer, 'enable', $owner);

    $actions = RouterLog::query()->where('customer_id', $customer->id)->orderBy('id')->pluck('action')->all();
    expect($actions)->toBe(['sync_create', 'sync_update_profile', 'sync_disable', 'sync_enable']);

    $cmdActions = collect($this->fakeRouter->commands)->pluck('action')->all();
    expect($cmdActions)->toBe(['create_secret', 'update_profile', 'disable_secret', 'enable_secret']);
});

test('SyncCustomerToRouterJob skips retry on permanent refusal and retries transient failures', function () {
    $router = p10Router();
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-10m']);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'uji_job',
    ]);

    // Transient failure -> throws RuntimeException so queue retries
    $this->fakeRouter->shouldFail = true;
    $this->fakeRouter->failureMessage = 'Koneksi timeout ke router.';
    expect(fn () => (new SyncCustomerToRouterJob($customer->id, 'update_profile'))->handle(app(CustomerRouterSyncService::class)))
        ->toThrow(RuntimeException::class, 'timeout');

    // Permanent refusal (read-only) -> returns cleanly without throwing
    $this->fakeRouter->failureMessage = "Router 'RB5009' berada dalam mode BACA SAJA (read-only).";
    (new SyncCustomerToRouterJob($customer->id, 'update_profile'))->handle(app(CustomerRouterSyncService::class));

    // Permanent refusal (unmanaged Winbox secret) -> returns cleanly without throwing
    $this->fakeRouter->failureMessage = "Secret 'uji_job' tidak memiliki penanda 'TantriCell'.";
    (new SyncCustomerToRouterJob($customer->id, 'update_profile'))->handle(app(CustomerRouterSyncService::class));

    expect(RouterLog::query()->where('customer_id', $customer->id)->count())->toBe(3);
});

test('router sync page is restricted to owner and blocks dispatching unmanaged secrets', function () {
    $owner = p10User(UserRole::Owner);
    $admin = p10User(UserRole::Admin);
    $collector = p10User(UserRole::Collector);
    $tech = p10User(UserRole::Technician);
    $router = p10Router();

    $this->actingAs($owner)->get('/admin/router-sync')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/router-sync')->assertForbidden();
    $this->actingAs($collector)->get('/admin/router-sync')->assertForbidden();
    $this->actingAs($tech)->get('/admin/router-sync')->assertForbidden();

    $pkg10 = Package::factory()->create(['name' => 'Paket 10M', 'speed_mbps' => 10, 'pppoe_profile' => 'profile-10m']);
    $manualCustomer = Customer::factory()->create([
        'package_id' => $pkg10->id,
        'router_id' => $router->id,
        'pppoe_username' => 'manual_winbox',
        'status' => CustomerStatus::Active,
    ]);

    Queue::fake();

    Livewire::actingAs($owner)
        ->test(RouterSyncPage::class)
        ->set('routerId', (string) $router->id)
        ->call('compare')
        ->set('selectedProfileIds', [$manualCustomer->id])
        ->call('confirmDispatchProfiles');

    // manual_winbox has is_managed = false, so job MUST NOT be dispatched
    Queue::assertNotPushed(SyncCustomerToRouterJob::class);

    // Import selected secrets with preview
    Livewire::actingAs($owner)
        ->test(RouterSyncPage::class)
        ->set('routerId', (string) $router->id)
        ->call('compare')
        ->set('selectedSecrets', ['slamet_ga'])
        ->set('defaultDueDay', 20)
        ->call('openPreview', 'import')
        ->assertSet('pendingPreview', 'import')
        ->call('confirmImport');

    expect(Customer::query()->where('pppoe_username', 'slamet_ga')->where('due_day', 20)->exists())->toBeTrue();
});
