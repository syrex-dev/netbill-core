<?php

use App\Contracts\WhatsAppGateway;
use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Filament\Pages\CommissionReportPage;
use App\Models\Area;
use App\Models\Customer;
use App\Models\InstallationLead;
use App\Models\Invoice;
use App\Models\Odp;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Models\VoucherPackage;
use App\Models\VoucherReseller;
use App\Services\Hotspot\HotspotVoucherService;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeWa = new FakeWhatsAppGateway;
    $this->app->instance(WhatsAppGateway::class, $this->fakeWa);
    config()->set('services.waha.webhook_secret', 'test-waha-secret');
});

function p14User(UserRole $role, array $attrs = []): User
{
    $user = User::factory()->create($attrs);
    $user->assignRole($role->value);

    return $user;
}

test('ODP port capacity counts active and isolated customers only', function () {
    $odp = Odp::query()->create([
        'code' => 'ODP-01',
        'name' => 'ODP Masjid',
        'total_ports' => 8,
        'latitude' => -6.2,
        'longitude' => 106.8,
    ]);
    $pkg = Package::factory()->create();

    Customer::factory()->create(['package_id' => $pkg->id, 'odp_id' => $odp->id, 'status' => CustomerStatus::Active]);
    Customer::factory()->create(['package_id' => $pkg->id, 'odp_id' => $odp->id, 'status' => CustomerStatus::Isolated]);
    Customer::factory()->create(['package_id' => $pkg->id, 'odp_id' => $odp->id, 'status' => CustomerStatus::Stopped]);

    expect($odp->used_ports)->toBe(2)
        ->and($odp->available_ports)->toBe(6);
});

test('network map renders cleanly with populated ODP, customer, and lead GPS markers', function () {
    $owner = p14User(UserRole::Owner);
    $area = Area::factory()->create(['name' => 'Area Peta']);
    $pkg = Package::factory()->create(['name' => 'Paket 20M']);
    $odp = Odp::query()->create([
        'code' => 'ODP-MAP-01',
        'name' => 'ODP Uji Peta',
        'area_id' => $area->id,
        'total_ports' => 8,
        'latitude' => -6.2234,
        'longitude' => 106.8072,
    ]);
    Customer::factory()->create([
        'name' => 'Pelanggan Peta',
        'area_id' => $area->id,
        'package_id' => $pkg->id,
        'odp_id' => $odp->id,
        'latitude' => -6.2236,
        'longitude' => 106.8075,
        'status' => CustomerStatus::Active,
        'is_online' => true,
    ]);
    InstallationLead::query()->create([
        'name' => 'Lead Peta',
        'phone' => '081234560999',
        'address' => 'Jl. Peta No. 1',
        'area_id' => $area->id,
        'package_id' => $pkg->id,
        'latitude' => -6.2238,
        'longitude' => 106.8078,
        'status' => 'new',
    ]);

    $this->actingAs($owner)
        ->get('/admin/network-map')
        ->assertSuccessful()
        ->assertSee('ODP-MAP-01')
        ->assertSee('Pelanggan Peta')
        ->assertSee('Lead Peta');

    // Dukungan URL layer satelit kustom dari konfigurasi .env (hanya https://)
    config()->set('services.map.satellite_tile_url', 'https://tiles.example.test/sat/{z}/{x}/{y}.jpg');
    config()->set('services.map.satellite_max_native_zoom', 19);
    $this->actingAs($owner)
        ->get('/admin/network-map')
        ->assertSuccessful()
        ->assertSee('tiles.example.test\/sat');

    // Skema non-HTTPS wajib fallback ke Esri default
    config()->set('services.map.satellite_tile_url', 'http://insecure.example.test/{z}/{x}/{y}.png');
    $this->actingAs($owner)
        ->get('/admin/network-map')
        ->assertSuccessful()
        ->assertDontSee('insecure.example.test')
        ->assertSee('arcgisonline.com');
});

test('public registration creates lead and field pages enforce role access', function () {
    $owner = p14User(UserRole::Owner);
    $collector = p14User(UserRole::Collector);
    $tech = p14User(UserRole::Technician);
    $pkg = Package::factory()->create(['is_active' => true]);

    $this->get(route('public.register'))->assertSuccessful()->assertSee('Daftar Pasang WiFi');
    $this->post(route('public.register.store'), [
        'name' => 'Rina Calon',
        'phone' => '081298765432',
        'address' => 'Jl. Kenanga No. 5',
        'package_id' => $pkg->id,
        'latitude' => -6.21,
        'longitude' => 106.82,
    ])->assertRedirect();

    $lead = InstallationLead::query()->where('name', 'Rina Calon')->first();
    expect($lead)->not->toBeNull()
        ->and($lead->phone)->toBe('6281298765432')
        ->and($lead->status)->toBe('new');

    $this->actingAs($owner)->get('/admin/odps')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/installation-leads')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/network-map')->assertSuccessful();
    $this->actingAs($tech)->get('/admin/network-map')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/odps')->assertForbidden();
    $this->actingAs($collector)->get('/admin/installation-leads')->assertForbidden();
    $this->actingAs($collector)->get('/admin/network-map')->assertForbidden();
});

test('PWA lapangan isolates collector customers by assigned area and assets exist', function () {
    $areaA = Area::factory()->create(['name' => 'RT 01']);
    $areaB = Area::factory()->create(['name' => 'RT 02']);
    $pkg = Package::factory()->create();

    $collector = p14User(UserRole::Collector);
    $collector->assignedAreas()->attach($areaA->id);

    $custA = Customer::factory()->create(['name' => 'Warga Area A', 'area_id' => $areaA->id, 'package_id' => $pkg->id]);
    $custB = Customer::factory()->create(['name' => 'Warga Area B', 'area_id' => $areaB->id, 'package_id' => $pkg->id]);

    foreach ([$custA, $custB] as $i => $c) {
        Invoice::query()->create([
            'number' => "INV/2026/12/080{$i}",
            'customer_id' => $c->id,
            'type' => 'monthly',
            'period' => '2026-12',
            'due_date' => now()->addDays(2)->toDateString(),
            'subtotal' => 100000,
            'discount_amount' => 0,
            'total' => 100000,
            'paid_amount' => 0,
            'status' => InvoiceStatus::Unpaid,
            'public_token' => str_repeat((string) ($i + 1), 32),
            'issued_at' => now(),
        ]);
    }

    $this->get('/lapangan')->assertRedirect('/admin/login');
    $this->actingAs($collector)->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Warga Area A')
        ->assertDontSee('Warga Area B');

    expect(file_exists(public_path('manifest.webmanifest')))->toBeTrue()
        ->and(file_exists(public_path('sw.js')))->toBeTrue();
});

test('WAHA auto-reply handles cek tagihan and lapor gangguan via HMAC-verified webhook while ignoring loops', function () {
    $pkg = Package::factory()->create();
    $customer = Customer::factory()->create([
        'name' => 'Andi Pelanggan',
        'phone' => '081234567890',
        'package_id' => $pkg->id,
    ]);
    Invoice::query()->create([
        'number' => 'INV/2026/12/0555',
        'customer_id' => $customer->id,
        'type' => 'monthly',
        'period' => '2026-12',
        'due_date' => now()->addDays(3)->toDateString(),
        'subtotal' => 150000,
        'discount_amount' => 0,
        'total' => 150000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::Unpaid,
        'public_token' => str_repeat('z', 32),
        'issued_at' => now(),
    ]);

    $sendSigned = function (array $payload) {
        $raw = json_encode($payload);
        $sig = hash_hmac('sha512', $raw, 'test-waha-secret');

        return $this->call('POST', '/api/webhooks/waha', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_HMAC' => $sig,
        ], $raw);
    };

    // 1. cek tagihan
    $sendSigned([
        'event' => 'message',
        'payload' => ['from' => '6281234567890@c.us', 'fromMe' => false, 'body' => 'Cek tagihan dong'],
    ])->assertSuccessful()->assertJson(['auto_reply' => 'check_invoice']);

    expect($this->fakeWa->sentMessages)->toHaveCount(1)
        ->and($this->fakeWa->sentMessages[0]['body'])->toContain('INV/2026/12/0555');

    // 2. lapor gangguan -> creates Ticket
    $sendSigned([
        'event' => 'message',
        'payload' => ['from' => '6281234567890@c.us', 'fromMe' => false, 'body' => 'lapor gangguan lampu merah kedip'],
    ])->assertSuccessful()->assertJson(['auto_reply' => 'ticket_created']);

    expect(Ticket::query()->where('customer_id', $customer->id)->where('category', 'Laporan WhatsApp')->exists())->toBeTrue();

    // 3. fromMe & group messages & casual text ignored
    $sendSigned([
        'event' => 'message',
        'payload' => ['from' => '6281234567890@c.us', 'fromMe' => true, 'body' => 'cek tagihan'],
    ])->assertSuccessful()->assertJson(['auto_reply' => null]);

    $sendSigned([
        'event' => 'message',
        'payload' => ['from' => '120363000@g.us', 'fromMe' => false, 'body' => 'cek tagihan'],
    ])->assertSuccessful()->assertJson(['auto_reply' => null]);

    $sendSigned([
        'event' => 'message',
        'payload' => ['from' => '6281234567890@c.us', 'fromMe' => false, 'body' => 'terima kasih min'],
    ])->assertSuccessful()->assertJson(['auto_reply' => null]);

    expect($this->fakeWa->sentMessages)->toHaveCount(2);
});

test('commission report is owner only and computes collector and reseller commissions accurately', function () {
    $owner = p14User(UserRole::Owner);
    $admin = p14User(UserRole::Admin);
    $collector = p14User(UserRole::Collector, ['name' => 'Pak Tagih', 'commission_percent' => 10]);
    $pkg = Package::factory()->create();
    $cust = Customer::factory()->create(['package_id' => $pkg->id]);

    Payment::query()->create([
        'receipt_number' => 'KWT/2026/12/0001',
        'customer_id' => $cust->id,
        'amount' => 200000,
        'unallocated_amount' => 0,
        'method' => PaymentMethod::Cash,
        'received_by' => $collector->id,
        'paid_at' => now(),
    ]);

    // Voided payment must NOT be counted
    Payment::query()->create([
        'receipt_number' => 'KWT/2026/12/0002',
        'customer_id' => $cust->id,
        'amount' => 500000,
        'unallocated_amount' => 0,
        'method' => PaymentMethod::Cash,
        'received_by' => $collector->id,
        'paid_at' => now(),
        'voided_at' => now(),
        'void_reason' => 'Salah input',
    ]);

    $vPkg = VoucherPackage::query()->create([
        'name' => 'Harian',
        'mikrotik_profile' => 'hs-1d',
        'duration_hours' => 24,
        'validity_days' => 30,
        'price' => 10000,
        'reseller_price' => 8000,
        'is_active' => true,
    ]);
    $reseller = VoucherReseller::query()->create(['name' => 'Konter Jaya', 'phone' => '081234567890']);
    app(HotspotVoucherService::class)->generateBatch($vPkg, 3, reseller: $reseller);

    $this->actingAs($owner)->get('/admin/commissions')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/commissions')->assertForbidden();

    $comp = Livewire::actingAs($owner)->test(CommissionReportPage::class);
    $collectorRows = $comp->get('collectorRows');
    $resellerRows = $comp->get('resellerRows');

    expect($collectorRows[0]['collected'])->toBe(200000)
        ->and($collectorRows[0]['commission'])->toBe(20000)
        ->and($resellerRows[0]['sold'])->toBe(3)
        ->and($resellerRows[0]['commission'])->toBe(6000);
});
