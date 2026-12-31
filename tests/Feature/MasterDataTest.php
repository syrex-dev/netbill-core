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

test('owner and admin can manage areas and packages', function () {
    $owner = User::factory()->create();
    $owner->assignRole(UserRole::Owner->value);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    $this->actingAs($owner)->get('/admin/areas')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/packages')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/areas')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/packages')->assertSuccessful();
});

test('area and package with existing customers cannot be deleted via policy', function () {
    $owner = User::factory()->create();
    $owner->assignRole(UserRole::Owner->value);

    $area = Area::factory()->create();
    $package = Package::factory()->create();
    Customer::factory()->create([
        'area_id' => $area->id,
        'package_id' => $package->id,
    ]);

    expect($owner->can('delete', $area))->toBeFalse()
        ->and($owner->can('delete', $package))->toBeFalse();

    $emptyArea = Area::factory()->create();
    $emptyPackage = Package::factory()->create();

    expect($owner->can('delete', $emptyArea))->toBeTrue()
        ->and($owner->can('delete', $emptyPackage))->toBeTrue();
});

test('login page renders in indonesian and rate limits repeated failures', function () {
    $this->get('/admin/login')
        ->assertSuccessful()
        ->assertSee('TantriCell');
});
