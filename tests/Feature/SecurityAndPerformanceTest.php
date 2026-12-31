<?php

use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
});

function secUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('security headers are present on responses', function () {
    $response = $this->get('/admin/login');

    $response->assertSuccessful()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

test('settings and activity log pages are restricted to owner', function () {
    $owner = secUser(UserRole::Owner);
    $admin = secUser(UserRole::Admin);
    $collector = secUser(UserRole::Collector);
    $tech = secUser(UserRole::Technician);

    $this->actingAs($owner)->get('/admin/settings')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/activity-logs')->assertSuccessful();

    foreach ([$admin, $collector, $tech] as $user) {
        $this->actingAs($user)->get('/admin/settings')->assertForbidden();
        $this->actingAs($user)->get('/admin/activity-logs')->assertForbidden();
    }
});

test('customer list renders in under 2 seconds with 1000 customers', function () {
    $owner = secUser(UserRole::Owner);
    $area = Area::factory()->create();
    $package = Package::factory()->create();

    $rows = [];
    $now = now();
    for ($i = 1; $i <= 1000; $i++) {
        $rows[] = [
            'code' => sprintf('PLG-%04d', $i),
            'name' => "Pelanggan Skala {$i}",
            'phone' => '62812'.str_pad((string) $i, 8, '0', STR_PAD_LEFT),
            'address' => "Jl. Uji Performa No. {$i}",
            'area_id' => $area->id,
            'package_id' => $package->id,
            'due_day' => ($i % 28) + 1,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    foreach (array_chunk($rows, 250) as $chunk) {
        Customer::query()->insert($chunk);
    }

    $start = microtime(true);
    $this->actingAs($owner)->get('/admin/customers')->assertSuccessful();
    $elapsed = microtime(true) - $start;

    expect(Customer::query()->count())->toBe(1000)
        ->and($elapsed)->toBeLessThan(2.0);
});
