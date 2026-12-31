<?php

use App\Enums\DeviceStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
});

function opsUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('ticket generates sequential code and tracks resolved/closed timestamps', function () {
    $customer = Customer::factory()->create();
    $tech = opsUser(UserRole::Technician);

    $t1 = Ticket::query()->create([
        'customer_id' => $customer->id,
        'technician_id' => $tech->id,
        'category' => 'LOS / Kabel Putus',
        'priority' => TicketPriority::Urgent,
        'description' => 'Lampu LOS merah berkedip.',
    ]);
    $t2 = Ticket::query()->create([
        'customer_id' => $customer->id,
        'category' => 'Lambat / Tidak Stabil',
        'priority' => TicketPriority::Medium,
        'description' => 'Speed turun saat malam.',
    ]);

    expect($t1->code)->toBe('TKT-0001')
        ->and($t2->code)->toBe('TKT-0002')
        ->and($t1->status)->toBe(TicketStatus::Open);

    $t1->update(['status' => TicketStatus::Resolved, 'resolution_note' => 'Splice ulang dropcore']);
    expect($t1->fresh()->resolved_at)->not->toBeNull();

    $t1->update(['status' => TicketStatus::Closed]);
    expect($t1->fresh()->closed_at)->not->toBeNull();
});

test('device loan and return update status and record assignment history', function () {
    $customer = Customer::factory()->create();
    $tech = opsUser(UserRole::Technician);

    $device = Device::query()->create([
        'name' => 'ONT ZTE F609',
        'type' => 'ONT / Modem',
        'serial_number' => 'ZTEG12345678',
        'status' => DeviceStatus::Available,
    ]);

    $assignment = $device->loanTo($customer, $tech, 'Pasang baru');
    expect($device->fresh()->status)->toBe(DeviceStatus::Loaned)
        ->and($device->fresh()->customer_id)->toBe($customer->id)
        ->and($assignment->returned_at)->toBeNull();

    // Tidak bisa dipinjamkan dua kali saat berstatus Loaned
    expect(fn () => $device->fresh()->loanTo($customer, $tech))
        ->toThrow(InvalidArgumentException::class);

    $device->fresh()->markReturned(DeviceStatus::Available, 'Pelanggan berhenti');
    expect($device->fresh()->status)->toBe(DeviceStatus::Available)
        ->and($device->fresh()->customer_id)->toBeNull()
        ->and($assignment->fresh()->returned_at)->not->toBeNull();
});

test('ticket and device pages enforce role permissions', function () {
    $owner = opsUser(UserRole::Owner);
    $admin = opsUser(UserRole::Admin);
    $collector = opsUser(UserRole::Collector);
    $tech = opsUser(UserRole::Technician);

    foreach ([$owner, $admin, $tech] as $allowed) {
        $this->actingAs($allowed)->get('/admin/tickets')->assertSuccessful();
        $this->actingAs($allowed)->get('/admin/devices')->assertSuccessful();
    }

    $this->actingAs($collector)->get('/admin/tickets')->assertForbidden();
    $this->actingAs($collector)->get('/admin/devices')->assertForbidden();
});
