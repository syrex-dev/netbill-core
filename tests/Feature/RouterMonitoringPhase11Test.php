<?php

use App\Contracts\RouterGateway;
use App\Contracts\WhatsAppGateway;
use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Filament\Pages\RouterMonitoringPage;
use App\Models\Customer;
use App\Models\CustomerSessionEvent;
use App\Models\CustomerTrafficSample;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterAlert;
use App\Models\RouterBackup;
use App\Models\RouterTrafficSample;
use App\Models\Setting;
use App\Models\User;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\MikroTikRouterGateway;
use App\Services\MikroTik\RouterMonitoringService;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->fakeWa = new FakeWhatsAppGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
    $this->app->instance(WhatsAppGateway::class, $this->fakeWa);
    Storage::fake('local');
});

function p11User(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

function p11Router(): Router
{
    return Router::query()->create([
        'name' => 'RB5009 Monitor',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'tc-ro',
        'password' => 'secret-pw',
        'read_only' => true,
        'is_active' => true,
    ]);
}

test('pollRouter tracks online/offline status, session events, interface traffic deltas, and handles counter reset', function () {
    $router = p11Router();
    $pkg = Package::factory()->create(['pppoe_profile' => 'profile-20m']);
    $slamet = Customer::factory()->create([
        'name' => 'Slamet',
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'slamet_ga',
        'status' => CustomerStatus::Active,
        'is_online' => false,
    ]);

    $service = app(RouterMonitoringService::class);

    // Poll 1: slamet_ga connects
    $this->fakeRouter->customInterfaces = [
        ['name' => 'ether1-WAN', 'type' => 'ether', 'running' => true, 'disabled' => false, 'rx_byte' => 1000, 'tx_byte' => 2000, 'comment' => ''],
        ['name' => '<pppoe-slamet_ga>', 'type' => 'pppoe-in', 'running' => true, 'disabled' => false, 'rx_byte' => 500000, 'tx_byte' => 900000, 'comment' => ''],
    ];
    $this->fakeRouter->customSessions = [
        ['name' => 'slamet_ga', 'address' => '10.10.0.12', 'uptime' => '1h', 'caller_id' => 'AA:BB:CC:00:00:01', 'service' => 'pppoe'],
    ];

    $r1 = $service->pollRouter($router);
    $slamet->refresh();

    expect($r1['success'])->toBeTrue()
        ->and($r1['online_count'])->toBe(1)
        ->and($r1['connected_events'])->toBe(1)
        ->and($slamet->is_online)->toBeTrue()
        ->and($slamet->last_ip_address)->toBe('10.10.0.12')
        ->and($slamet->last_seen_at)->not->toBeNull();

    // Poll 2: bytes increase -> positive delta
    $this->fakeRouter->customInterfaces = [
        ['name' => 'ether1-WAN', 'type' => 'ether', 'running' => true, 'disabled' => false, 'rx_byte' => 10000, 'tx_byte' => 22000, 'comment' => ''],
        ['name' => '<pppoe-slamet_ga>', 'type' => 'pppoe-in', 'running' => true, 'disabled' => false, 'rx_byte' => 800000, 'tx_byte' => 1500000, 'comment' => ''],
    ];
    $service->pollRouter($router);

    $latestIface = RouterTrafficSample::query()->where('router_id', $router->id)->orderByDesc('id')->first();
    $latestCust = CustomerTrafficSample::query()->where('customer_id', $slamet->id)->orderByDesc('id')->first();

    expect($latestIface->rx_delta_bytes)->toBe(9000)
        ->and($latestIface->tx_delta_bytes)->toBe(20000)
        ->and($latestCust->rx_delta_bytes)->toBe(300000)
        ->and($latestCust->tx_delta_bytes)->toBe(600000);

    // Poll 3: router counter reset + slamet disconnects
    $this->fakeRouter->customInterfaces = [
        ['name' => 'ether1-WAN', 'type' => 'ether', 'running' => true, 'disabled' => false, 'rx_byte' => 500, 'tx_byte' => 700, 'comment' => ''],
    ];
    $this->fakeRouter->customSessions = [];
    $r3 = $service->pollRouter($router);
    $slamet->refresh();

    $resetSample = RouterTrafficSample::query()->where('router_id', $router->id)->orderByDesc('id')->first();
    expect($resetSample->rx_delta_bytes)->toBe(500)
        ->and($r3['disconnected_events'])->toBe(1)
        ->and($slamet->is_online)->toBeFalse()
        ->and(CustomerSessionEvent::query()->where('customer_id', $slamet->id)->orderBy('id')->pluck('event')->all())->toBe(['connected', 'disconnected']);
});

test('offline alert and recovery alert respect cooldown anti-spam and send WA to owner', function () {
    Setting::setValue('monitoring.owner_whatsapp', '081234567890', 'monitoring');
    Setting::setValue('monitoring.alert_cooldown_minutes', 30, 'monitoring');

    $router = p11Router();
    $service = app(RouterMonitoringService::class);

    $this->fakeRouter->shouldFail = true;
    $this->fakeRouter->failureMessage = 'Timeout ke router';

    // First offline poll -> alert & WA sent
    $service->pollRouter($router);
    expect(RouterAlert::query()->where('type', 'router_offline')->count())->toBe(1)
        ->and($this->fakeWa->sentMessages)->toHaveCount(1)
        ->and($this->fakeWa->sentMessages[0]['phone'])->toBe('6281234567890');

    // Second offline poll within cooldown -> NO duplicate alert or WA
    $service->pollRouter($router);
    expect(RouterAlert::query()->where('type', 'router_offline')->count())->toBe(1)
        ->and($this->fakeWa->sentMessages)->toHaveCount(1);

    // Back online -> recovery alert
    $this->fakeRouter->shouldFail = false;
    $service->pollRouter($router);
    expect(RouterAlert::query()->where('type', 'router_recovered')->count())->toBe(1)
        ->and($this->fakeWa->sentMessages)->toHaveCount(2);
});

test('mass disconnect alert fires when simultaneous disconnects reach threshold', function () {
    Setting::setValue('monitoring.owner_whatsapp', '6281234567890', 'monitoring');
    Setting::setValue('monitoring.mass_disconnect_threshold', 3, 'monitoring');

    $router = p11Router();
    $pkg = Package::factory()->create();
    Customer::factory()->count(3)->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'status' => CustomerStatus::Active,
        'is_online' => true,
    ]);

    $this->fakeRouter->customSessions = [];
    app(RouterMonitoringService::class)->pollRouter($router);

    $alert = RouterAlert::query()->where('type', 'mass_disconnect')->first();
    expect($alert)->not->toBeNull()
        ->and($alert->affected_count)->toBe(3)
        ->and($alert->notified)->toBeTrue();
});

test('backupRouter encrypts config on private disk, allows owner download only, and prunes old backups', function () {
    Setting::setValue('monitoring.backup_retention_days', 7, 'monitoring');

    $owner = p11User(UserRole::Owner);
    $admin = p11User(UserRole::Admin);
    $router = p11Router();
    $service = app(RouterMonitoringService::class);

    // Seed an expired backup to verify pruning
    Storage::disk('local')->put("router-backups/{$router->id}/old.rsc.enc", 'old-data');
    $expired = RouterBackup::query()->create([
        'router_id' => $router->id,
        'filename' => 'old.rsc',
        'storage_path' => "router-backups/{$router->id}/old.rsc.enc",
        'size_bytes' => 8,
        'checksum_sha256' => hash('sha256', 'old-data'),
        'simulated' => true,
        'status' => 'success',
        'created_at' => now()->subDays(10),
    ]);

    $backup = $service->backupRouter($router, $owner);
    $rawStored = Storage::disk('local')->get($backup->storage_path);

    // Stored file must be encrypted (not plaintext RouterOS script)
    expect($backup->status)->toBe('success')
        ->and($rawStored)->not->toContain('/system identity')
        ->and($service->decryptBackup($backup))->toContain('/system identity')
        ->and(RouterBackup::query()->find($expired->id))->toBeNull()
        ->and(Storage::disk('local')->exists("router-backups/{$router->id}/old.rsc.enc"))->toBeFalse();

    // Download authorization: Owner allowed, Admin forbidden
    $url = route('admin.downloads.router-backup', $backup);
    $this->actingAs($owner)->get($url)->assertSuccessful()->assertSee('/system identity');
    $this->actingAs($admin)->get($url)->assertForbidden();
});

test('exportConfig refuses read_only router when simulation mode is off', function () {
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $router = p11Router();

    $res = (new MikroTikRouterGateway)->exportConfig($router);
    expect($res['success'])->toBeFalse()
        ->and($res['message'])->toContain('BACA SAJA');
});

test('monitoring page is owner only and supports pollNow and backupNow plus artisan commands', function () {
    $owner = p11User(UserRole::Owner);
    $admin = p11User(UserRole::Admin);
    $collector = p11User(UserRole::Collector);
    $tech = p11User(UserRole::Technician);
    $router = p11Router();

    $this->actingAs($owner)->get('/admin/router-monitoring')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/router-monitoring')->assertForbidden();
    $this->actingAs($collector)->get('/admin/router-monitoring')->assertForbidden();
    $this->actingAs($tech)->get('/admin/router-monitoring')->assertForbidden();

    Livewire::actingAs($owner)
        ->test(RouterMonitoringPage::class)
        ->set('routerId', (string) $router->id)
        ->call('pollNow')
        ->call('backupNow');

    expect(RouterTrafficSample::query()->where('router_id', $router->id)->exists())->toBeTrue()
        ->and(RouterBackup::query()->where('router_id', $router->id)->where('status', 'success')->exists())->toBeTrue();

    $this->artisan('mikrotik:poll --prune')->assertExitCode(0);
    $this->artisan('mikrotik:backup')->assertExitCode(0);
});
