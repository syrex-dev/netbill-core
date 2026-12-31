<?php

use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('guests are redirected to admin login page', function () {
    $this->get('/')->assertRedirect('/admin');
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('active user with role can access admin panel', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole(UserRole::Owner->value);

    $this->actingAs($owner)
        ->get('/admin')
        ->assertSuccessful()
        ->assertSee('TantriCell');
});

test('inactive user cannot access admin panel', function () {
    $user = User::factory()->create(['is_active' => false]);
    $user->assignRole(UserRole::Admin->value);

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
});

test('only owner can access user management resource', function () {
    $owner = User::factory()->create();
    $owner->assignRole(UserRole::Owner->value);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $collector = User::factory()->create();
    $collector->assignRole(UserRole::Collector->value);

    $technician = User::factory()->create();
    $technician->assignRole(UserRole::Technician->value);

    $this->actingAs($owner)->get('/admin/users')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/users')->assertForbidden();
    $this->actingAs($collector)->get('/admin/users')->assertForbidden();
    $this->actingAs($technician)->get('/admin/users')->assertForbidden();
});

test('collector can only see customers in assigned areas', function () {
    $areaA = Area::factory()->create(['name' => 'Wilayah A']);
    $areaB = Area::factory()->create(['name' => 'Wilayah B']);
    $package = Package::factory()->create();

    $customerA = Customer::factory()->create([
        'name' => 'Pelanggan Area A',
        'area_id' => $areaA->id,
        'package_id' => $package->id,
    ]);
    $customerB = Customer::factory()->create([
        'name' => 'Pelanggan Area B',
        'area_id' => $areaB->id,
        'package_id' => $package->id,
    ]);

    $collector = User::factory()->create();
    $collector->assignRole(UserRole::Collector->value);
    $collector->assignedAreas()->attach($areaA);

    expect($collector->can('view', $customerA))->toBeTrue()
        ->and($collector->can('view', $customerB))->toBeFalse()
        ->and($collector->can('create', Customer::class))->toBeFalse()
        ->and($collector->can('update', $customerA))->toBeFalse();

    $visibleIds = Customer::query()->visibleTo($collector)->pluck('id')->all();
    expect($visibleIds)->toBe([$customerA->id]);

    $this->actingAs($collector)
        ->get("/admin/customers/{$customerA->id}")
        ->assertSuccessful();

    $this->actingAs($collector)
        ->get("/admin/customers/{$customerB->id}")
        ->assertNotFound();
});

test('technician can view customers but cannot create or edit', function () {
    $customer = Customer::factory()->create();
    $technician = User::factory()->create();
    $technician->assignRole(UserRole::Technician->value);

    expect($technician->can('view', $customer))->toBeTrue()
        ->and($technician->can('create', Customer::class))->toBeFalse()
        ->and($technician->can('update', $customer))->toBeFalse()
        ->and($technician->can('delete', $customer))->toBeFalse();
});
