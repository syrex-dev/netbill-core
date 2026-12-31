<?php

use App\Enums\CustomerStatus;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

test('customer gets sequential auto code and normalized phone number', function () {
    $area = Area::factory()->create();
    $package = Package::factory()->create();

    $c1 = Customer::create([
        'name' => 'Andi Saputra',
        'phone' => '0812-3456-7890',
        'address' => 'Jl. Mawar 1',
        'area_id' => $area->id,
        'package_id' => $package->id,
        'due_day' => 10,
    ]);

    $c2 = Customer::create([
        'name' => 'Budi Santoso',
        'phone' => '+62 813 9999 0000',
        'address' => 'Jl. Melati 2',
        'area_id' => $area->id,
        'package_id' => $package->id,
        'due_day' => 31,
    ]);

    expect($c1->code)->toBe('PLG-0001')
        ->and($c2->code)->toBe('PLG-0002')
        ->and($c1->phone)->toBe('6281234567890')
        ->and($c2->phone)->toBe('6281399990000')
        ->and($c1->status)->toBe(CustomerStatus::Active);
});

test('customers cannot be permanently deleted by any role including owner', function () {
    $customer = Customer::factory()->create();

    $owner = User::factory()->create();
    $owner->assignRole(UserRole::Owner->value);

    $admin = User::factory()->create();
    $admin->assignRole(UserRole::Admin->value);

    expect($owner->can('delete', $customer))->toBeFalse()
        ->and($owner->can('forceDelete', $customer))->toBeFalse()
        ->and($owner->can('deleteAny', Customer::class))->toBeFalse()
        ->and($admin->can('delete', $customer))->toBeFalse();
});

test('stopped customer automatically sets stopped_at date', function () {
    $customer = Customer::factory()->create(['status' => CustomerStatus::Active]);

    $customer->update([
        'status' => CustomerStatus::Stopped,
        'stop_reason' => 'Pindah rumah',
    ]);

    $customer->refresh();
    expect($customer->stopped_at)->not->toBeNull()
        ->and($customer->stop_reason)->toBe('Pindah rumah');
});

test('pppoe username allows multiple nulls but rejects duplicates on postgresql', function () {
    $area = Area::factory()->create();
    $package = Package::factory()->create();

    Customer::factory()->create([
        'area_id' => $area->id,
        'package_id' => $package->id,
        'pppoe_username' => null,
    ]);
    Customer::factory()->create([
        'area_id' => $area->id,
        'package_id' => $package->id,
        'pppoe_username' => '',
    ]);

    Customer::factory()->create([
        'area_id' => $area->id,
        'package_id' => $package->id,
        'pppoe_username' => 'user_unik_01',
    ]);

    expect(fn () => Customer::factory()->create([
        'area_id' => $area->id,
        'package_id' => $package->id,
        'pppoe_username' => 'user_unik_01',
    ]))->toThrow(QueryException::class);
});

test('due_day check constraint rejects values outside 1 to 31 on postgresql', function () {
    expect(fn () => Customer::factory()->create(['due_day' => 32]))
        ->toThrow(QueryException::class);
});

test('same phone number is allowed on different customer names', function () {
    $area = Area::factory()->create();
    $package = Package::factory()->create();

    $c1 = Customer::factory()->create([
        'name' => 'Rumah Utama',
        'phone' => '081211112222',
        'area_id' => $area->id,
        'package_id' => $package->id,
    ]);
    $c2 = Customer::factory()->create([
        'name' => 'Rumah Kedua',
        'phone' => '081211112222',
        'area_id' => $area->id,
        'package_id' => $package->id,
    ]);

    expect($c1->phone)->toBe($c2->phone)
        ->and($c1->id)->not->toBe($c2->id);
});
