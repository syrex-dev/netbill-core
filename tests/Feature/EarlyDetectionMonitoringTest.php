<?php

use App\Contracts\OltGateway;
use App\Contracts\RouterGateway;
use App\Contracts\WhatsAppGateway;
use App\Enums\CustomerStatus;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Filament\Pages\SettingsPage;
use App\Models\Area;
use App\Models\Customer;
use App\Models\CustomerSessionEvent;
use App\Models\MonitoringHeartbeat;
use App\Models\MonitoringIncident;
use App\Models\Odp;
use App\Models\Package;
use App\Models\Router;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\RouterMonitoringService;
use App\Services\Monitoring\IncidentCorrelationService;
use App\Services\Olt\FakeOltGateway;
use App\Services\Olt\HsgqSnmpGateway;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->fakeWa = new FakeWhatsAppGateway;
    $this->fakeOlt = new FakeOltGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
    $this->app->instance(WhatsAppGateway::class, $this->fakeWa);
    $this->app->instance(OltGateway::class, $this->fakeOlt);
    Cache::flush();

    config()->set('services.telegram.bot_token', 'test-bot-token');
    Setting::setValue('monitoring.telegram_chat_id', '-100999888777', 'monitoring');
    Setting::setValue('monitoring.auto_ticket_enabled', true, 'monitoring');
});

function edRouter(): Router
{
    return Router::query()->create([
        'name' => 'RB5009 Core',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'tc-ro',
        'password' => 'secret-pw',
        'read_only' => true,
        'is_active' => true,
    ]);
}

function edUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('anti false alarm requires 3 consecutive hits, cleans transient faults silently, and recovers with duration without closing ticket', function () {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
    $router = edRouter();
    $svc = app(IncidentCorrelationService::class);

    //Transient 2 hits then OK -> ZERO Telegram, ZERO tickets, suspected row deleted
    $svc->recordFailure('netwatch_down:1:transient', 'netwatch_down', 'critical', 'AP-TEST', 'Kabel putus.', 3, routerId: $router->id);
    $svc->recordFailure('netwatch_down:1:transient', 'netwatch_down', 'critical', 'AP-TEST', 'Kabel putus.', 3, routerId: $router->id);
    Http::assertSentCount(0);
    expect(Ticket::query()->count())->toBe(0);

    $svc->recordSuccess('netwatch_down:1:transient', 2);
    expect(MonitoringIncident::query()->where('incident_key', 'netwatch_down:1:transient')->exists())->toBeFalse();
    Http::assertSentCount(0);

    // Real outage: 3 hits -> 1 Telegram + 1 unassigned ticket
    $svc->recordFailure('netwatch_down:1:ap1', 'netwatch_down', 'critical', 'AP-RT01', 'Listrik padam.', 3, routerId: $router->id);
    $svc->recordFailure('netwatch_down:1:ap1', 'netwatch_down', 'critical', 'AP-RT01', 'Listrik padam.', 3, routerId: $router->id);
    Http::assertSentCount(0);

    $inc = $svc->recordFailure('netwatch_down:1:ap1', 'netwatch_down', 'critical', 'AP-RT01', 'Listrik padam.', 3, routerId: $router->id);
    expect($inc->status)->toBe('open')
        ->and($inc->ticket_id)->not->toBeNull();
    Http::assertSentCount(1);

    $ticket = Ticket::query()->find($inc->ticket_id);
    expect($ticket)->not->toBeNull()
        ->and($ticket->technician_id)->toBeNull()
        ->and($ticket->customer_id)->toBeNull()
        ->and($ticket->source)->toBe('auto_monitoring')
        ->and($ticket->status)->toBe(TicketStatus::Open);

    Http::assertSent(fn (Request $req) => str_contains((string) ($req['text'] ?? ''), '[Dugaan] Listrik padam.'));

    // 4th hit does NOT send duplicate Telegram or create second ticket
    $svc->recordFailure('netwatch_down:1:ap1', 'netwatch_down', 'critical', 'AP-RT01', 'Listrik padam.', 3, routerId: $router->id);
    Http::assertSentCount(1);
    expect(Ticket::query()->count())->toBe(1);

    // Recover requires 2 healthy checks; appends recovery note WITHOUT auto-closing ticket
    $svc->recordSuccess('netwatch_down:1:ap1', 2);
    Http::assertSentCount(1);
    $recovered = $svc->recordSuccess('netwatch_down:1:ap1', 2);

    expect($recovered->status)->toBe('recovered')
        ->and($recovered->duration_seconds)->not->toBeNull();
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $req) => str_contains((string) ($req['text'] ?? ''), '[PULIH]') && str_contains((string) ($req['text'] ?? ''), 'Lama gangguan:'));

    $ticket->refresh();
    expect($ticket->status)->toBe(TicketStatus::Open)
        ->and($ticket->description)->toContain('PULIH');
});

test('router offline suppresses downstream wan and netwatch incidents', function () {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
    Setting::setValue('monitoring.confirm_fail_checks', 2, 'monitoring');
    Setting::setValue('monitoring.wan_check_enabled', true, 'monitoring');

    $router = edRouter();
    $svc = app(IncidentCorrelationService::class);

    // Open router_offline
    $svc->recordFailure("router_offline:{$router->id}", 'router_offline', 'critical', 'RB5009 Core', 'Mati total.', 2, routerId: $router->id);
    $svc->recordFailure("router_offline:{$router->id}", 'router_offline', 'critical', 'RB5009 Core', 'Mati total.', 2, routerId: $router->id);
    Http::assertSentCount(1);

    // Downstream WAN & Netwatch fail -> suppressed (NO extra Telegram, NO extra tickets)
    $this->fakeRouter->customPingResult = ['success' => true, 'simulated' => true, 'message' => 'timeout', 'data' => ['received' => 0, 'sent' => 2, 'packet_loss' => 100]];
    $svc->recordFailure("wan_down:{$router->id}", 'wan_down', 'critical', 'WAN', 'ISP down', 1, routerId: $router->id, suppressed: true);
    $svc->recordFailure("netwatch_down:{$router->id}:ap1", 'netwatch_down', 'critical', 'AP1', 'AP down', 1, routerId: $router->id, suppressed: true);

    Http::assertSentCount(1);
    expect(Ticket::query()->count())->toBe(1);
});

test('odp disconnects merge multiple customers into one Telegram message with customer names', function () {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
    Setting::setValue('monitoring.odp_disconnect_threshold', 3, 'monitoring');
    Setting::setValue('monitoring.odp_confirm_checks', 2, 'monitoring');

    $router = edRouter();
    $area = Area::query()->create(['name' => 'RT 03']);
    $odp = Odp::query()->create(['code' => 'ODP-03A', 'name' => 'Tiang Masjid', 'area_id' => $area->id, 'capacity' => 8]);
    $pkg = Package::factory()->create();

    $customers = collect(['Budi', 'Siti', 'Rudi'])->map(fn (string $n) => Customer::factory()->create([
        'name' => $n,
        'area_id' => $area->id,
        'odp_id' => $odp->id,
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'status' => CustomerStatus::Active,
    ])->load(['odp', 'area']))->all();

    $svc = app(IncidentCorrelationService::class);
    $svc->evaluateOdpAndAreaDisconnects($router, $customers);
    Http::assertSentCount(0);

    $svc->evaluateOdpAndAreaDisconnects($router, $customers);
    Http::assertSentCount(1);
    Http::assertSent(function (Request $req): bool {
        $text = (string) ($req['text'] ?? '');

        return str_contains($text, 'ODP-03A')
            && str_contains($text, 'Budi')
            && str_contains($text, 'Siti')
            && str_contains($text, 'Rudi')
            && str_contains($text, '[Dugaan]');
    });
    expect(Ticket::query()->count())->toBe(1);
});

test('flapping merges 3 or more customers in the same ODP into a single incident', function () {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
    Setting::setValue('monitoring.flapping_threshold', 4, 'monitoring');
    Setting::setValue('monitoring.flapping_window_minutes', 60, 'monitoring');

    $router = edRouter();
    $area = Area::query()->create(['name' => 'RT 05']);
    $odp = Odp::query()->create(['code' => 'ODP-05B', 'name' => 'Pos Ronda', 'area_id' => $area->id, 'capacity' => 8]);
    $pkg = Package::factory()->create();

    foreach (['Andi', 'Dina', 'Eko'] as $name) {
        $cust = Customer::factory()->create([
            'name' => $name,
            'area_id' => $area->id,
            'odp_id' => $odp->id,
            'package_id' => $pkg->id,
            'router_id' => $router->id,
            'status' => CustomerStatus::Active,
        ]);
        for ($i = 0; $i < 4; $i++) {
            CustomerSessionEvent::query()->create([
                'customer_id' => $cust->id,
                'router_id' => $router->id,
                'pppoe_username' => $cust->pppoe_username ?? 'u_'.$cust->id,
                'event' => 'disconnected',
                'occurred_at' => now()->subMinutes(5 * $i + 2),
            ]);
        }
    }

    $svc = app(IncidentCorrelationService::class);
    $svc->evaluateFlapping($router);
    $svc->evaluateFlapping($router);

    Http::assertSentCount(1);
    expect(MonitoringIncident::query()->where('category', 'flapping_odp')->where('status', 'open')->count())->toBe(1)
        ->and(MonitoringIncident::query()->where('category', 'flapping_customer')->count())->toBe(0);
});

test('voltage baseline learns PoE-in 48V automatically instead of assuming 24V, and triggers on drop', function () {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
    Setting::setValue('monitoring.confirm_fail_checks', 2, 'monitoring');
    Setting::setValue('monitoring.cpu_high_percent', 85, 'monitoring');
    Setting::setValue('monitoring.temp_high_celsius', 70, 'monitoring');

    $router = edRouter();
    $svc = app(IncidentCorrelationService::class);

    // Normal reading at 48.0V (PoE-in PSU) -> must NOT alert, must store baseline 48.0V
    $svc->evaluateRouterHealth($router, ['cpu_load' => 25], [
        ['name' => 'cpu-temperature', 'value' => '45', 'type' => 'C'],
        ['name' => 'voltage', 'value' => '48.0', 'type' => 'V'],
    ]);

    $baselines = Setting::getValue('monitoring.voltage_baselines', []);
    expect((float) $baselines["{$router->id}:voltage"])->toBe(48.0);
    Http::assertSentCount(0);

    // Drop to 36.0V (below 48 * 0.85 = 40.8V) for 2 hits -> alerts!
    $svc->evaluateRouterHealth($router, ['cpu_load' => 92], [
        ['name' => 'cpu-temperature', 'value' => '75', 'type' => 'C'],
        ['name' => 'voltage', 'value' => '36.0', 'type' => 'V'],
    ]);
    $svc->evaluateRouterHealth($router, ['cpu_load' => 92], [
        ['name' => 'cpu-temperature', 'value' => '75', 'type' => 'C'],
        ['name' => 'voltage', 'value' => '36.0', 'type' => 'V'],
    ]);

    expect(MonitoringIncident::query()->where('category', 'router_voltage')->where('status', 'open')->exists())->toBeTrue()
        ->and(MonitoringIncident::query()->where('category', 'router_cpu')->where('status', 'open')->exists())->toBeTrue()
        ->and(MonitoringIncident::query()->where('category', 'router_temp')->where('status', 'open')->exists())->toBeTrue();
    Http::assertSentCount(3);
});

test('OLT HSGQ rejects public IP and default community, stays disabled until verified, and detects PON/optical issues', function () {
    Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
    Setting::setValue('monitoring.confirm_fail_checks', 1, 'monitoring');

    // HsgqSnmpGateway strictly rejects public IPs and "public"/"private" communities
    $realGw = new HsgqSnmpGateway;
    $pubIp = $realGw->detectDevice(['host' => '8.8.8.8', 'port' => 161, 'community' => 'tc_secret_ro']);
    expect($pubIp['success'])->toBeFalse();
    $pubComm = $realGw->detectDevice(['host' => '192.168.100.2', 'port' => 161, 'community' => 'public']);
    expect($pubComm['success'])->toBeFalse();
    $privComm = $realGw->detectDevice(['host' => '192.168.100.2', 'port' => 161, 'community' => 'private']);
    expect($privComm['success'])->toBeFalse();

    // Unverified/disabled -> pollOltIfReady skips cleanly
    $svc = app(IncidentCorrelationService::class);
    $skipped = $svc->pollOltIfReady();
    expect($skipped['skipped'])->toBeTrue();

    // SettingsPage detectOlt button detects model/firmware, encrypts community, leaves olt_verified = false
    $owner = edUser(UserRole::Owner);
    Livewire::actingAs($owner)
        ->test(SettingsPage::class)
        ->set('oltHost', '192.168.100.2')
        ->set('oltSnmpCommunity', 'tc_ro_secure_99')
        ->call('detectOlt')
        ->assertSet('oltDetectedModel', 'HSGQ-E04R (Simulasi)')
        ->assertSet('oltVerified', false)
        ->assertSet('oltEnabled', false);

    $enc = (string) Setting::getValue('monitoring.olt_snmp_community_enc', '');
    expect($enc)->not->toBe('')
        ->and($enc)->not->toContain('tc_ro_secure_99')
        ->and(Crypt::decryptString($enc))->toBe('tc_ro_secure_99');

    // Verify & enable -> PON 1 down suppresses bad optical on PON 1, PON 2 optical still alerts!
    Setting::setValue('monitoring.olt_verified', true, 'monitoring');
    Setting::setValue('monitoring.olt_enabled', true, 'monitoring');
    $this->fakeOlt->customReadings = [
        'success' => true,
        'simulated' => true,
        'oid_status' => 'BELUM DIVERIFIKASI',
        'message' => 'Simulasi',
        'pon_ports' => [
            ['port' => 'PON 1', 'status' => 'down', 'tx_dbm' => 0, 'online_onus' => 0, 'total_onus' => 8],
            ['port' => 'PON 2', 'status' => 'up', 'tx_dbm' => 4.0, 'online_onus' => 6, 'total_onus' => 6],
        ],
        'onus' => [
            ['id' => '1', 'name' => 'ONT-PON1-A', 'pon_port' => 'PON 1', 'status' => 'down', 'rx_dbm' => -31.0, 'tx_dbm' => 0],
            ['id' => '2', 'name' => 'ONT-PON2-WEAK', 'pon_port' => 'PON 2', 'status' => 'up', 'rx_dbm' => -27.5, 'tx_dbm' => 2.0],
        ],
    ];

    $res = $svc->pollOltIfReady();
    expect($res['skipped'])->toBeFalse()
        ->and($res['pon_down'])->toBe(1)
        ->and($res['optical_bad'])->toBe(2)
        ->and(MonitoringIncident::query()->where('category', 'olt_pon_down')->where('status', 'open')->count())->toBe(1)
        ->and(MonitoringIncident::query()->where('incident_key', 'olt_optical_bad:pon-1')->where('status', 'suspected')->exists())->toBeTrue()
        ->and(MonitoringIncident::query()->where('incident_key', 'olt_optical_bad:pon-2')->where('status', 'open')->exists())->toBeTrue();

    $this->artisan('olt:poll')->assertExitCode(0);
});

test('watchdog alerts on stale scheduler heartbeat and pings HTTPS external dead-mans-switch', function () {
    Http::fake([
        'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
        'https://hc-ping.com/*' => Http::response('OK', 200),
    ]);
    Setting::setValue('monitoring.watchdog_stale_minutes', 10, 'monitoring');
    Setting::setValue('monitoring.heartbeat_webhook_url', 'https://hc-ping.com/test-uuid-1234', 'monitoring');

    MonitoringHeartbeat::query()->create([
        'check_key' => 'check_alerts',
        'last_run_at' => now()->subMinutes(15),
        'last_status' => 'ok',
    ]);

    $this->artisan('monitoring:watchdog')->assertExitCode(0);

    expect(MonitoringIncident::query()->where('category', 'watchdog_stale')->where('status', 'open')->exists())->toBeTrue()
        ->and(Ticket::query()->where('source', 'auto_monitoring')->count())->toBe(0); // watchdog tidak buat tiket teknisi
    Http::assertSent(fn (Request $req) => $req->url() === 'https://hc-ping.com/test-uuid-1234');
    Http::assertSent(fn (Request $req) => str_contains($req->url(), 'api.telegram.org') && str_contains((string) ($req['text'] ?? ''), 'Cek Router & Netwatch'));
});

test('infrastructure auto-ticket without customer renders safely in admin TicketResource and field PWA', function () {
    $owner = edUser(UserRole::Owner);
    $tech = edUser(UserRole::Technician);
    $router = edRouter();

    $ticket = Ticket::query()->create([
        'customer_id' => null,
        'router_id' => $router->id,
        'technician_id' => null,
        'category' => 'Router / VPN Mati',
        'priority' => 'urgent',
        'status' => 'open',
        'source' => 'auto_monitoring',
        'description' => 'Router RB5009 Core tidak merespons.',
    ]);

    $this->actingAs($owner)->get("/admin/tickets/{$ticket->id}")->assertSuccessful()->assertSee('RB5009 Core');
    $this->actingAs($owner)->get('/admin/tickets')->assertSuccessful()->assertSee('[Otomatis]');
    $this->actingAs($tech)->get('/lapangan')->assertSuccessful()->assertSee('RB5009 Core')->assertSee('Otomatis');
});

test('RouterMonitoringService updates heartbeats for check_alerts and router_poll', function () {
    $router = edRouter();
    $service = app(RouterMonitoringService::class);

    $service->checkRouterAndNetwatch($router);
    $service->pollRouter($router);

    expect(MonitoringHeartbeat::query()->find('check_alerts'))->not->toBeNull()
        ->and(MonitoringHeartbeat::query()->find('router_poll'))->not->toBeNull();
});
