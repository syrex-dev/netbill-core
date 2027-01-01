<?php

use App\Contracts\RouterGateway;
use App\Contracts\WhatsAppGateway;
use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Filament\Pages\RouterMonitoringPage;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterAlert;
use App\Models\Setting;
use App\Models\User;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\MikroTikRouterGateway;
use App\Services\MikroTik\RouterMonitoringService;
use App\Services\MikroTik\RouterOsV7Guide;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->fakeWa = new FakeWhatsAppGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
    $this->app->instance(WhatsAppGateway::class, $this->fakeWa);
    Cache::flush();
});

function monUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

function monRouter(): Router
{
    return Router::query()->create([
        'name' => 'RB5009 Utama',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'tc-ro',
        'password' => 'secret-pw',
        'read_only' => true,
        'is_active' => true,
    ]);
}

test('winbox script keeps test policy optional with explanation and never reads PPPoE passwords', function () {
    $router = monRouter();
    $script = RouterOsV7Guide::buildScript($router);

    expect($script)
        ->toContain('policy=read,api')
        ->toContain('# /user/group/set tantricell-ro policy=read,api,test')
        ->toContain('OPSIONAL')
        ->toContain('Password secret PPPoE tidak pernah dibaca');

    $gwSource = file_get_contents(app_path('Services/MikroTik/MikroTikRouterGateway.php'));
    expect($gwSource)
        ->toContain("'.proplist', 'name,profile,service,disabled,comment,last-logged-out'");

    $secrets = $this->fakeRouter->getPppoeSecrets($router)['data'];
    expect($secrets[0])->toHaveKey('last_logged_out')
        ->and($secrets[0])->not->toHaveKey('password');
});

test('ping target validator rejects injection and allows valid IPs and hostnames', function () {
    $router = monRouter();

    expect(MikroTikRouterGateway::isValidPingTarget('8.8.8.8'))->toBeTrue()
        ->and(MikroTikRouterGateway::isValidPingTarget('ap-rt01.local'))->toBeTrue()
        ->and(MikroTikRouterGateway::isValidPingTarget('8.8.8.8; rm -rf /'))->toBeFalse()
        ->and(MikroTikRouterGateway::isValidPingTarget('8.8.8.8 count=999'))->toBeFalse()
        ->and(MikroTikRouterGateway::isValidPingTarget('http://1.1.1.1'))->toBeFalse();

    $bad = $this->fakeRouter->pingFromRouter($router, '1.1.1.1; bad');
    expect($bad['success'])->toBeFalse();

    $ok = $this->fakeRouter->pingFromRouter($router, '8.8.8.8', 3);
    expect($ok['success'])->toBeTrue()
        ->and($ok['data']['sent'])->toBe(3)
        ->and($ok['data']['packet_loss'])->toBe(0);
});

test('1-minute netwatch check alerts WA with cooldown and confirms Telegram after 3 hits', function () {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
    config()->set('services.telegram.bot_token', 'fake-bot-token');
    Setting::setValue('monitoring.owner_whatsapp', '6281234567890', 'monitoring');
    Setting::setValue('monitoring.telegram_chat_id', '-100123456789', 'monitoring');
    Setting::setValue('monitoring.alert_cooldown_minutes', 30, 'monitoring');
    Setting::setValue('monitoring.confirm_fail_checks', 3, 'monitoring');
    Setting::setValue('monitoring.confirm_recover_checks', 2, 'monitoring');

    $router = monRouter();
    $service = app(RouterMonitoringService::class);

    // AP-RT01 goes down (hit 1): WA cooldown triggers, Telegram NOT sent yet (anti false-alarm)
    $this->fakeRouter->customNetwatch = [
        ['host' => '192.168.88.10', 'type' => 'icmp', 'status' => 'down', 'since' => '19:00:00', 'comment' => 'AP-RT01', 'disabled' => false],
    ];
    $r1 = $service->checkRouterAndNetwatch($router);
    expect($r1['netwatch_down'])->toBe(1)
        ->and(RouterAlert::query()->where('type', 'netwatch_down')->count())->toBe(1)
        ->and($this->fakeWa->sentMessages)->toHaveCount(1);
    Http::assertSentCount(0);

    // Hit 2: WA blocked by cooldown, Telegram still waiting confirmation
    $service->checkRouterAndNetwatch($router);
    expect(RouterAlert::query()->where('type', 'netwatch_down')->count())->toBe(1)
        ->and($this->fakeWa->sentMessages)->toHaveCount(1);
    Http::assertSentCount(0);

    // Hit 3: Confirmed! Telegram sent once to group
    $service->checkRouterAndNetwatch($router);
    Http::assertSentCount(1);

    // AP-RT01 recovers (2x healthy closes incident and sends recovery Telegram)
    $this->fakeRouter->customNetwatch = [
        ['host' => '192.168.88.10', 'type' => 'icmp', 'status' => 'up', 'since' => '19:05:00', 'comment' => 'AP-RT01', 'disabled' => false],
    ];
    $service->checkRouterAndNetwatch($router);
    expect(RouterAlert::query()->where('type', 'netwatch_recovered')->count())->toBe(1);
    Http::assertSentCount(1);

    $service->checkRouterAndNetwatch($router);
    Http::assertSentCount(2);

    $this->artisan('mikrotik:check-alerts')->assertExitCode(0);
});

test('monitoring page exposes all Winbox read-only tabs linked to customer names for owner only', function () {
    $owner = monUser(UserRole::Owner);
    $admin = monUser(UserRole::Admin);
    $router = monRouter();
    $pkg = Package::factory()->create();
    Customer::factory()->create([
        'name' => 'Slamet Pelanggan',
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'slamet_ga',
        'status' => CustomerStatus::Active,
    ]);

    $this->actingAs($admin)->get('/admin/router-monitoring')->assertForbidden();
    $this->actingAs($owner)->get('/admin/router-monitoring')
        ->assertSuccessful()
        ->assertSee('44°C')
        ->assertSee('24.1 V');

    $comp = Livewire::actingAs($owner)
        ->test(RouterMonitoringPage::class)
        ->set('routerId', (string) $router->id);

    $comp->set('activeTab', 'ppp')->assertSee('Slamet Pelanggan')->assertSee('2026-12-30 14:22:10');
    $comp->set('activeTab', 'queues')->assertSee('1.8M/8.4M');
    $comp->set('activeTab', 'hotspot')->assertSee('TC88K2M1');
    $comp->set('activeTab', 'dhcp')->assertSee('AP-RT01');
    $comp->set('activeTab', 'netwatch')->assertSee('OLT HSGQ');
    $comp->set('activeTab', 'logs')->set('logTopicFilter', 'hotspot')->assertSee('TC88K2M1');
    $comp->set('activeTab', 'ping')->set('pingTarget', '8.8.8.8')->set('pingCount', 3)->call('runPing')->assertSee('packet loss 0%');
});
