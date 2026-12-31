<?php

use App\Contracts\RouterGateway;
use App\Enums\UserRole;
use App\Models\HotspotVoucher;
use App\Models\Router;
use App\Models\RouterLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\VoucherPackage;
use App\Models\VoucherReseller;
use App\Services\Hotspot\HotspotVoucherService;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\MikroTikRouterGateway;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeRouter = new FakeRouterGateway;
    $this->app->instance(RouterGateway::class, $this->fakeRouter);
});

function p13User(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

function p13Router(): Router
{
    return Router::query()->create([
        'name' => 'RB5009 Hotspot',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'tc-api',
        'password' => 'secret-pw',
        'read_only' => true,
        'is_active' => true,
    ]);
}

test('generateBatch creates unique prefixed vouchers, rejects invalid quantity, and supports reseller sales', function () {
    $owner = p13User(UserRole::Owner);
    $router = p13Router();
    $pkg = VoucherPackage::query()->create([
        'name' => 'Voucher 1 Hari',
        'mikrotik_profile' => 'hs-1hari',
        'duration_hours' => 24,
        'validity_days' => 30,
        'price' => 5000,
        'reseller_price' => 4000,
        'speed_label' => '5 Mbps',
        'is_active' => true,
    ]);
    $reseller = VoucherReseller::query()->create([
        'name' => 'Konter Maju',
        'phone' => '081234567890',
        'commission_percent' => 20,
    ]);

    $service = app(HotspotVoucherService::class);

    expect(fn () => $service->generateBatch($pkg, 0))->toThrow(InvalidArgumentException::class);
    expect(fn () => $service->generateBatch($pkg, 501))->toThrow(InvalidArgumentException::class);

    $batch = $service->generateBatch(
        package: $pkg,
        quantity: 10,
        router: $router,
        reseller: $reseller,
        creator: $owner,
        prefix: 'TC',
        codeLength: 6,
        samePassword: true,
        syncToRouter: true,
    );

    $vouchers = HotspotVoucher::query()->where('batch_id', $batch->id)->get();
    expect($vouchers)->toHaveCount(10)
        ->and($vouchers->pluck('username')->unique()->count())->toBe(10)
        ->and($vouchers->every(fn ($v) => str_starts_with($v->username, 'TC') && $v->status === 'sold' && $v->router_synced === true))->toBeTrue()
        ->and($batch->fresh()->synced_to_router)->toBeTrue()
        ->and(RouterLog::query()->where('action', 'hotspot_sync_batch')->exists())->toBeTrue();

    // Disable instead of delete
    $first = $vouchers->first();
    $service->disableVoucher($first, $owner);
    expect($first->fresh()->status)->toBe('disabled')
        ->and(RouterLog::query()->where('action', 'hotspot_disable')->exists())->toBeTrue();
});

test('read_only router blocks hotspot user writes when simulation mode is off', function () {
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');
    $router = p13Router();

    $gw = new MikroTikRouterGateway;
    $create = $gw->createHotspotUser($router, 'TC1234', 'TC1234', 'hs-1hari', '24h00m00s', 'TantriCell:VCH:01');
    $disable = $gw->disableHotspotUser($router, 'TC1234', 'TantriCell');

    expect($create['success'])->toBeFalse()->and($create['message'])->toContain('BACA SAJA')
        ->and($disable['success'])->toBeFalse()->and($disable['message'])->toContain('BACA SAJA');
});

test('expireOverdueVouchers and salesReport calculate expiry, revenue, and reseller margin accurately', function () {
    $pkg = VoucherPackage::query()->create([
        'name' => 'Voucher 7 Hari',
        'mikrotik_profile' => 'hs-7hari',
        'duration_hours' => 168,
        'validity_days' => 30,
        'price' => 20000,
        'reseller_price' => 17000,
        'is_active' => true,
    ]);
    $reseller = VoucherReseller::query()->create([
        'name' => 'Warung Berkah',
        'phone' => '081122334455',
    ]);

    $service = app(HotspotVoucherService::class);
    $directBatch = $service->generateBatch($pkg, 3);
    $resellerBatch = $service->generateBatch($pkg, 2, reseller: $reseller);

    // Mark 1 direct voucher sold, 1 expired
    $directVouchers = HotspotVoucher::query()->where('batch_id', $directBatch->id)->get();
    $service->markSold($directVouchers[0]);
    $directVouchers[1]->update(['expires_at' => now()->subDay()]);

    $this->artisan('hotspot:expire-vouchers')->assertExitCode(0);
    expect($directVouchers[1]->fresh()->status)->toBe('expired');

    $report = $service->salesReport();
    // 1 direct sold (20.000) + 2 reseller sold (retail 40.000, reseller price 34.000, margin 6.000)
    expect($report['total_generated'])->toBe(5)
        ->and($report['total_available'])->toBe(1)
        ->and($report['total_sold'])->toBe(3)
        ->and($report['total_expired'])->toBe(1)
        ->and($report['gross_revenue'])->toBe(60000)
        ->and($report['net_owner_revenue'])->toBe(54000)
        ->and($report['reseller_margin'])->toBe(6000);
});

test('hotspot print sheet and admin pages are restricted to owner and admin', function () {
    $owner = p13User(UserRole::Owner);
    $admin = p13User(UserRole::Admin);
    $collector = p13User(UserRole::Collector);
    $tech = p13User(UserRole::Technician);

    $pkg = VoucherPackage::query()->create([
        'name' => 'Voucher 2 Jam',
        'mikrotik_profile' => 'hs-2jam',
        'duration_hours' => 2,
        'validity_days' => 7,
        'price' => 2000,
        'reseller_price' => 1500,
        'is_active' => true,
    ]);
    $batch = app(HotspotVoucherService::class)->generateBatch($pkg, 4);
    $printUrl = route('admin.downloads.hotspot-batch.print', $batch);

    $this->actingAs($owner)->get($printUrl)->assertSuccessful()->assertSee($batch->code);
    $this->actingAs($admin)->get($printUrl)->assertSuccessful();
    $this->actingAs($collector)->get($printUrl)->assertForbidden();
    $this->actingAs($tech)->get($printUrl)->assertForbidden();

    $this->actingAs($owner)->get('/admin/voucher-batches')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/hotspot-report')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/voucher-batches')->assertForbidden();
    $this->actingAs($tech)->get('/admin/hotspot-report')->assertForbidden();
});
