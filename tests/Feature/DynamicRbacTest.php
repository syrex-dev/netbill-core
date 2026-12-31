<?php

use App\Enums\UserRole;
use App\Filament\Resources\RoleResource\Pages\CreateRole;
use App\Filament\Resources\RoleResource\Pages\EditRole;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\User;
use App\Support\PermissionCatalog;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    app(PermissionRegistrar::class)->forgetCachedPermissions();
});

function rbacUser(UserRole $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role->value);

    return $user;
}

test('owner can access roles and users pages while non-owners are forbidden', function () {
    $owner = rbacUser(UserRole::Owner);
    $admin = rbacUser(UserRole::Admin);
    $collector = rbacUser(UserRole::Collector);
    $tech = rbacUser(UserRole::Technician);

    $this->actingAs($owner)->get('/admin/users')->assertSuccessful()->assertSee('Peran &amp; Hak Akses', false);
    $this->actingAs($owner)->get('/admin/roles')->assertSuccessful();

    foreach ([$admin, $collector, $tech] as $user) {
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/roles')->assertForbidden();
    }
});

test('owner can create a custom dynamic role and user with that role can access panel and scoped data', function () {
    $owner = rbacUser(UserRole::Owner);
    $areaA = Area::factory()->create(['name' => 'RT 01']);
    $areaB = Area::factory()->create(['name' => 'RT 02']);
    $pkg = Package::factory()->create();
    Customer::factory()->create(['name' => 'Warga A', 'area_id' => $areaA->id, 'package_id' => $pkg->id]);
    Customer::factory()->create(['name' => 'Warga B', 'area_id' => $areaB->id, 'package_id' => $pkg->id]);

    Livewire::actingAs($owner)
        ->test(CreateRole::class)
        ->fillForm([
            'name' => 'supervisor',
            'guard_name' => 'web',
            'perm_customers' => ['customers.view', 'customers.update'],
            'perm_invoices' => ['invoices.view'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $role = Role::findByName('supervisor', 'web');
    expect($role->hasPermissionTo('customers.view'))->toBeTrue()
        ->and($role->hasPermissionTo('customers.update'))->toBeTrue()
        ->and($role->hasPermissionTo('payments.void'))->toBeFalse();

    // Custom role without assigned areas sees all customers
    $supervisor = User::factory()->create(['is_active' => true]);
    $supervisor->assignRole('supervisor');

    expect($supervisor->canAccessPanel(filament()->getDefaultPanel()))->toBeTrue();
    $this->actingAs($supervisor)->get('/admin/customers')
        ->assertSuccessful()
        ->assertSee('Warga A')
        ->assertSee('Warga B');

    // Custom role WITH assigned area is automatically scoped to that area
    $supervisor->assignedAreas()->attach($areaA->id);
    $this->actingAs($supervisor->fresh())->get('/admin/customers')
        ->assertSuccessful()
        ->assertSee('Warga A')
        ->assertDontSee('Warga B');
});

test('system roles cannot be deleted and owner role always retains critical permissions', function () {
    $owner = rbacUser(UserRole::Owner);
    $ownerRole = Role::findByName(UserRole::Owner->value, 'web');

    expect($owner->can('delete', $ownerRole))->toBeFalse();

    // Attempt to strip all permissions from owner role
    Livewire::actingAs($owner)
        ->test(EditRole::class, ['record' => $ownerRole->id])
        ->fillForm([
            'perm_system' => [],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $ownerRole->refresh();
    expect($ownerRole->hasPermissionTo('users.manage'))->toBeTrue()
        ->and($ownerRole->hasPermissionTo('settings.manage'))->toBeTrue();

    // Custom role WITH assigned user cannot be deleted, becomes deletable once detached
    $custom = Role::findOrCreate('cs_uji', 'web');
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($custom);

    expect($owner->can('delete', $custom))->toBeFalse();

    $user->removeRole($custom);
    expect($owner->can('delete', $custom->fresh()))->toBeTrue();
});

test('direct permission override grants extra permission to single user without changing role', function () {
    $owner = rbacUser(UserRole::Owner);
    $adminA = rbacUser(UserRole::Admin);
    $adminB = rbacUser(UserRole::Admin);

    expect($adminA->can('payments.void'))->toBeFalse()
        ->and($adminB->can('payments.void'))->toBeFalse();

    Livewire::actingAs($owner)
        ->test(EditUser::class, ['record' => $adminA->id])
        ->fillForm([
            'direct_perm_invoices' => ['payments.void'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    app(PermissionRegistrar::class)->forgetCachedPermissions();

    expect($adminA->fresh()->can('payments.void'))->toBeTrue()
        ->and($adminB->fresh()->can('payments.void'))->toBeFalse()
        ->and(PermissionCatalog::all())->not->toBeEmpty();
});
