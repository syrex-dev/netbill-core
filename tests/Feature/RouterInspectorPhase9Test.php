<?php

use App\Contracts\RouterGateway;
use App\Enums\UserRole;
use App\Models\Router;
use App\Models\Setting;
use App\Models\User;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\IsolationService;
use App\Services\MikroTik\MikroTikRouterGateway;
use App\Services\MikroTik\RouterErrorTranslator;
use App\Services\MikroTik\RouterOsV7Guide;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RouterOS\Exceptions\BadCredentialsException;
use RouterOS\Exceptions\ConnectException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
});

function p9User(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('new router defaults to api-ssl port 8729 and read_only mode', function () {
    $router = Router::query()->create([
        'name' => 'RB5009 Utama',
        'host' => '10.77.0.1',
        'username' => 'tantricell-api',
        'password' => 'secret-pass',
    ]);

    expect($router->use_ssl)->toBeTrue()
        ->and($router->port)->toBe(8729)
        ->and($router->read_only)->toBeTrue()
        ->and($router->winbox_address)->toBe('10.77.0.1');

    $router->update(['winbox_port' => 8299]);
    expect($router->fresh()->winbox_address)->toBe('10.77.0.1:8299');
});

test('read_only router blocks write commands even when simulation mode is off', function () {
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');

    $router = Router::query()->create([
        'name' => 'RB5009 ReadOnly',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'tantricell-api',
        'password' => 'secret-pass',
        'read_only' => true,
    ]);

    $gw = new MikroTikRouterGateway;
    $iso = $gw->isolate($router, 'budi', 'isolir');
    $uniso = $gw->unisolate($router, 'budi', 'profile-20m');

    expect($iso['success'])->toBeFalse()
        ->and($iso['message'])->toContain('BACA SAJA')
        ->and($uniso['success'])->toBeFalse()
        ->and($uniso['message'])->toContain('BACA SAJA');
});

test('error translator produces clear Indonesian messages', function () {
    expect(RouterErrorTranslator::translate(new BadCredentialsException('invalid user name or password')))
        ->toContain('ditolak');
    expect(RouterErrorTranslator::translate(new RuntimeException('not enough permissions')))
        ->toContain('izin cukup');
    expect(RouterErrorTranslator::translate(new RuntimeException('SSL certificate verify failed')))
        ->toContain('API-SSL');
    expect(RouterErrorTranslator::translate(new ConnectException('Connection refused')))
        ->toContain('ditolak oleh router');
    expect(RouterErrorTranslator::translate(new ConnectException('Connection timed out')))
        ->toContain('timeout');
});

test('winbox script targets RouterOS v7.20.7 RB5009 with read-only minimal group and WireGuard', function () {
    $router = Router::query()->create([
        'name' => 'RB5009 Site A',
        'host' => '10.77.0.1',
        'port' => 8729,
        'username' => 'tc-ro-site-a',
        'password' => 'pw',
    ]);

    $script = RouterOsV7Guide::buildScript($router);

    expect($script)
        ->toContain('/system/backup/save')
        ->toContain('/export show-sensitive=no')
        ->toContain('policy=read,api')
        ->toContain('name=tc-ro-site-a')
        ->toContain('api-ssl disabled=no port=8729')
        ->toContain('wireguard');
});

test('test connection persists router system info and supports multi-router inspector page', function () {
    $owner = p9User(UserRole::Owner);
    $admin = p9User(UserRole::Admin);

    $r1 = Router::query()->create(['name' => 'RB5009 Utama', 'host' => '10.77.0.1', 'username' => 'api1', 'password' => 'pw1']);
    $r2 = Router::query()->create(['name' => 'RB5009 Cabang', 'host' => '10.77.0.5', 'username' => 'api2', 'password' => 'pw2']);

    $log = app(IsolationService::class)->testConnection($r1, $owner);
    $r1->refresh();

    expect($log->result)->toBe('success')
        ->and($r1->last_routeros_version)->toBe('7.20.7 (long-term)')
        ->and($r1->last_board_name)->toBe('RB5009UG+S+')
        ->and($r1->last_architecture)->toBe('arm64')
        ->and($r1->last_cpu_load)->toBe(12)
        ->and($r1->memory_summary)->not->toBeNull();

    $this->actingAs($owner)->get("/admin/routers/{$r1->id}")
        ->assertSuccessful()
        ->assertSee('RB5009UG+S+')
        ->assertSee('Salin Alamat Winbox')
        ->assertSee('Baca Saja (Aman)');

    $this->actingAs($owner)->get("/admin/routers/{$r2->id}")->assertSuccessful();
    $this->actingAs($admin)->get("/admin/routers/{$r1->id}")->assertForbidden();
});
