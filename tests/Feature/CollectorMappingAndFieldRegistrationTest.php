<?php

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\InstallationLead;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\Billing\PaymentService;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
});

function cmUser(UserRole $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role->value);

    return $user;
}

test('direct collector_id mapping overrides area mapping across scopes, policies, and payment recording', function () {
    $areaA = Area::factory()->create(['name' => 'Area A']);
    $pkg = Package::factory()->create(['price' => 150000]);

    $collectorA = cmUser(UserRole::Collector);
    $collectorA->assignedAreas()->attach($areaA);

    $collectorB = cmUser(UserRole::Collector);
    // Collector B tidak punya wilayah Area A, tetapi diberi pelanggan khusus di Area A

    // Pelanggan 1: di Area A, tanpa collector_id -> mengikuti wilayah (Collector A)
    $custArea = Customer::factory()->create([
        'name' => 'Pelanggan Ikut Wilayah',
        'area_id' => $areaA->id,
        'collector_id' => null,
        'package_id' => $pkg->id,
    ]);

    // Pelanggan 2: di Area A, tetapi ditugaskan langsung ke Collector B
    $custDirectB = Customer::factory()->create([
        'name' => 'Pelanggan Khusus B',
        'area_id' => $areaA->id,
        'collector_id' => $collectorB->id,
        'package_id' => $pkg->id,
    ]);

    $invArea = Invoice::query()->create([
        'number' => 'INV/2027/01/0001',
        'customer_id' => $custArea->id,
        'type' => 'monthly',
        'period' => '2027-01',
        'due_date' => now()->toDateString(),
        'subtotal' => 150000,
        'discount_amount' => 0,
        'total' => 150000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::Unpaid,
        'public_token' => 'tok_cm_0001',
        'issued_at' => now(),
    ]);
    $invDirectB = Invoice::query()->create([
        'number' => 'INV/2027/01/0002',
        'customer_id' => $custDirectB->id,
        'type' => 'monthly',
        'period' => '2027-01',
        'due_date' => now()->toDateString(),
        'subtotal' => 150000,
        'discount_amount' => 0,
        'total' => 150000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::Unpaid,
        'public_token' => 'tok_cm_0002',
        'issued_at' => now(),
    ]);

    // Visibilitas Customer & Invoice
    $visibleA = Customer::query()->visibleTo($collectorA)->pluck('id')->all();
    $visibleB = Customer::query()->visibleTo($collectorB)->pluck('id')->all();

    expect($visibleA)->toContain($custArea->id)->not->toContain($custDirectB->id)
        ->and($visibleB)->toContain($custDirectB->id)->not->toContain($custArea->id)
        ->and(Invoice::query()->visibleTo($collectorA)->pluck('id')->all())->toBe([$invArea->id])
        ->and(Invoice::query()->visibleTo($collectorB)->pluck('id')->all())->toBe([$invDirectB->id]);

    // Policy check
    expect($collectorA->can('view', $custArea))->toBeTrue()
        ->and($collectorA->can('view', $custDirectB))->toBeFalse()
        ->and($collectorB->can('view', $custDirectB))->toBeTrue()
        ->and($collectorB->can('view', $custArea))->toBeFalse();

    // Collector A ditolak mencatat pembayaran untuk Pelanggan Khusus B meski satu wilayah
    $payments = app(PaymentService::class);
    expect(fn () => $payments->recordPayment($custDirectB, 150000, PaymentMethod::Cash, $collectorA))
        ->toThrow(InvalidArgumentException::class);

    // Collector B BERHASIL mencatat pembayaran untuk Pelanggan Khusus B
    $payB = $payments->recordPayment($custDirectB, 150000, PaymentMethod::Cash, $collectorB);
    expect($payB->id)->not->toBeNull()
        ->and(Payment::query()->visibleTo($collectorB)->pluck('id')->all())->toBe([$payB->id])
        ->and(Payment::query()->visibleTo($collectorA)->pluck('id')->all())->toBe([]);
});

test('collector can assist new customer registration directly from /lapangan and guest is blocked', function () {
    $area = Area::factory()->create(['name' => 'Griya Asri']);
    $pkg = Package::factory()->create(['name' => 'Rumah 20 Mbps', 'price' => 200000]);
    $collector = cmUser(UserRole::Collector);
    $collector->assignedAreas()->attach($area);

    // Guest ditolak
    $this->post(route('field.pwa.register'), [
        'name' => 'Calon Tanpa Login',
        'phone' => '081234567890',
        'address' => 'Jl. Test',
    ])->assertRedirect(route('filament.admin.auth.login'));

    // Kolektor mendaftarkan calon pelanggan lewat /lapangan
    $this->actingAs($collector)
        ->post(route('field.pwa.register'), [
            'name' => 'Bu Rina Tetangga',
            'phone' => '081299990001',
            'address' => 'Jl. Melati No. 7',
            'area_id' => $area->id,
            'package_id' => $pkg->id,
            'latitude' => -6.201234,
            'longitude' => 106.812345,
            'notes' => 'Minta dipasang sore',
        ])
        ->assertRedirect(route('field.pwa').'#daftar');

    $lead = InstallationLead::query()->where('name', 'Bu Rina Tetangga')->first();
    expect($lead)->not->toBeNull()
        ->and($lead->registered_by)->toBe($collector->id)
        ->and($lead->collector_id)->toBe($collector->id)
        ->and($lead->phone)->toBe('6281299990001');

    // Tampil di bagian Pendaftaran Saya pada /lapangan
    $this->actingAs($collector)
        ->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Bu Rina Tetangga')
        ->assertSee('Pendaftaran Saya');
});

test('collector can record cash payment directly inside /lapangan and is blocked for unassigned customer', function () {
    $area = Area::factory()->create(['name' => 'Griya Asri']);
    $pkg = Package::factory()->create(['price' => 150000]);
    $collectorA = cmUser(UserRole::Collector);
    $collectorA->assignedAreas()->attach($area);
    $collectorB = cmUser(UserRole::Collector);

    $custA = Customer::factory()->create([
        'name' => 'Pelanggan Bayar Cepat',
        'area_id' => $area->id,
        'collector_id' => $collectorA->id,
        'package_id' => $pkg->id,
    ]);
    $inv = Invoice::query()->create([
        'number' => 'INV/2027/01/0099',
        'customer_id' => $custA->id,
        'type' => 'monthly',
        'period' => '2027-01',
        'due_date' => now()->toDateString(),
        'subtotal' => 150000,
        'discount_amount' => 0,
        'total' => 150000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::Unpaid,
        'public_token' => 'tok_pwa_pay_99',
        'issued_at' => now(),
    ]);

    // Collector B ditolak membayar pelanggan milik Collector A
    $this->actingAs($collectorB)
        ->post(route('field.pwa.payments'), [
            'customer_id' => $custA->id,
            'amount' => 150000,
        ])
        ->assertRedirect(route('field.pwa').'#tagihan')
        ->assertSessionHasErrors('amount');

    expect($inv->fresh()->paid_amount)->toBe(0);

    // Collector A berhasil mencatat pembayaran tunai langsung dari /lapangan
    $this->actingAs($collectorA)
        ->post(route('field.pwa.payments'), [
            'customer_id' => $custA->id,
            'amount' => 150000,
            'notes' => 'Tunai di depan rumah',
        ])
        ->assertRedirect(route('field.pwa').'#tagihan')
        ->assertSessionHas('status');

    expect($inv->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($inv->fresh()->paid_amount)->toBe(150000);
});

test('field staff hitting /admin dashboard redirect cleanly to /lapangan and see unique quick tiles without Akun duplicate', function () {
    $collector = cmUser(UserRole::Collector);
    $tech = cmUser(UserRole::Technician);
    $owner = cmUser(UserRole::Owner);

    $this->actingAs($collector)->get('/admin')->assertRedirect(route('field.pwa'));
    $this->actingAs($tech)->get('/admin')->assertRedirect(route('field.pwa'));
    $this->actingAs($owner)->get('/admin')->assertSuccessful();

    $this->actingAs($collector)
        ->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Rute Peta')
        ->assertDontSee('>Akun<', false);

    $this->actingAs($tech)
        ->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Riwayat')
        ->assertDontSee('>Akun<', false);
});

test('field app computes EWS levels, due-day filter options, notification sheet, and pre-filled WA reminders', function () {
    $area = Area::factory()->create(['name' => 'Griya Asri']);
    $pkg = Package::factory()->create(['price' => 150000]);
    $collector = cmUser(UserRole::Collector);
    $collector->assignedAreas()->attach($area);

    // 1. Kritis (telat 10 hari >= grace 7)
    $cCrit = Customer::factory()->create(['name' => 'Pak Kritis', 'area_id' => $area->id, 'collector_id' => $collector->id, 'package_id' => $pkg->id, 'due_day' => 5]);
    Invoice::query()->create(['number' => 'INV/EWS/01', 'customer_id' => $cCrit->id, 'type' => 'monthly', 'period' => '2026-12', 'due_date' => now()->subDays(10)->toDateString(), 'subtotal' => 150000, 'discount_amount' => 0, 'total' => 150000, 'paid_amount' => 0, 'status' => InvoiceStatus::Unpaid, 'public_token' => 'tok_ews_01', 'issued_at' => now()->subDays(15)]);

    // 2. Warning (telat 3 hari, sisa 4 hari isolir)
    $cWarn = Customer::factory()->create(['name' => 'Bu Telat', 'area_id' => $area->id, 'collector_id' => $collector->id, 'package_id' => $pkg->id, 'due_day' => 10]);
    Invoice::query()->create(['number' => 'INV/EWS/02', 'customer_id' => $cWarn->id, 'type' => 'monthly', 'period' => '2026-12', 'due_date' => now()->subDays(3)->toDateString(), 'subtotal' => 150000, 'discount_amount' => 0, 'total' => 150000, 'paid_amount' => 0, 'status' => InvoiceStatus::Unpaid, 'public_token' => 'tok_ews_02', 'issued_at' => now()->subDays(10)]);

    // 3. JT Hari Ini
    $cToday = Customer::factory()->create(['name' => 'Mas HariIni', 'area_id' => $area->id, 'collector_id' => $collector->id, 'package_id' => $pkg->id, 'due_day' => now()->day]);
    Invoice::query()->create(['number' => 'INV/EWS/03', 'customer_id' => $cToday->id, 'type' => 'monthly', 'period' => '2027-01', 'due_date' => now()->toDateString(), 'subtotal' => 150000, 'discount_amount' => 0, 'total' => 150000, 'paid_amount' => 0, 'status' => InvoiceStatus::Unpaid, 'public_token' => 'tok_ews_03', 'issued_at' => now()->subDays(7)]);

    // 4. H-2 (soon)
    $cSoon = Customer::factory()->create(['name' => 'Mba Segera', 'area_id' => $area->id, 'collector_id' => $collector->id, 'package_id' => $pkg->id, 'due_day' => 25]);
    Invoice::query()->create(['number' => 'INV/EWS/04', 'customer_id' => $cSoon->id, 'type' => 'monthly', 'period' => '2027-01', 'due_date' => now()->addDays(2)->toDateString(), 'subtotal' => 150000, 'discount_amount' => 0, 'total' => 150000, 'paid_amount' => 0, 'status' => InvoiceStatus::Unpaid, 'public_token' => 'tok_ews_04', 'issued_at' => now()->subDays(5)]);

    $this->actingAs($collector)
        ->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Kritis · telat 10 hr')
        ->assertSee('Telat 3 hr · sisa 4 hr isolir')
        ->assertSee('Jatuh tempo hari ini')
        ->assertSee('H-2 · Segera JT')
        ->assertSee('Tgl 5 (1)')
        ->assertSee('Tgl 10 (1)')
        ->assertSee('Tgl 25 (1)')
        ->assertSee('?text=', false)
        ->assertSee('Notifikasi &amp; Peringatan Dini', false);

    // Pastikan bila hanya ada pelanggan kritis (0 JT hari ini), banner tidak menampilkan "0 JT hari ini"
    $soloCollector = cmUser(UserRole::Collector);
    $soloArea = Area::factory()->create(['name' => 'Solo Area']);
    $soloCollector->assignedAreas()->attach($soloArea);
    $soloCust = Customer::factory()->create(['name' => 'Solo Kritis', 'area_id' => $soloArea->id, 'collector_id' => $soloCollector->id, 'package_id' => $pkg->id, 'due_day' => 5]);
    Invoice::query()->create(['number' => 'INV/EWS/SOLO', 'customer_id' => $soloCust->id, 'type' => 'monthly', 'period' => '2026-12', 'due_date' => now()->subDays(10)->toDateString(), 'subtotal' => 250000, 'discount_amount' => 0, 'total' => 250000, 'paid_amount' => 0, 'status' => InvoiceStatus::Unpaid, 'public_token' => 'tok_ews_solo', 'issued_at' => now()->subDays(15)]);

    $this->actingAs($soloCollector)
        ->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('1 kritis/isolir')
        ->assertSee('Tunggakan Rp 250.000')
        ->assertDontSee('0 JT hari ini')
        ->assertSee('Tinjau');
});

test('logged-in collector submitting /daftar records registered_by and collector_id', function () {
    $collector = cmUser(UserRole::Collector);

    $this->actingAs($collector)
        ->post(route('public.register.store'), [
            'name' => 'Pak Doni Daftar',
            'phone' => '081299990002',
            'address' => 'Jl. Kenanga No. 12',
        ])
        ->assertRedirect();

    $lead = InstallationLead::query()->where('name', 'Pak Doni Daftar')->first();
    expect($lead)->not->toBeNull()
        ->and($lead->registered_by)->toBe($collector->id)
        ->and($lead->collector_id)->toBe($collector->id);
});

test('field app renders profile popover menu, upgraded setoran, pelanggan filters, daftar sections, and keyboard-safe payment sheet', function () {
    $area = Area::factory()->create(['name' => 'Griya Asri']);
    $pkg = Package::factory()->create(['name' => 'Rumah 20 Mbps', 'price' => 200000]);
    $collector = cmUser(UserRole::Collector);
    $collector->assignedAreas()->attach($area);
    $owner = cmUser(UserRole::Owner);

    $custPaid = Customer::factory()->create([
        'name' => 'Bu Lunas',
        'area_id' => $area->id,
        'collector_id' => $collector->id,
        'package_id' => $pkg->id,
    ]);
    $lastMonthPay = Payment::query()->create([
        'receipt_number' => 'KWT/2026/12/0077',
        'customer_id' => $custPaid->id,
        'amount' => 200000,
        'unallocated_amount' => 0,
        'method' => PaymentMethod::Cash,
        'received_by' => $collector->id,
        'paid_at' => now()->subMonthNoOverflow()->endOfMonth(),
    ]);

    $collectorHtml = $this->actingAs($collector)
        ->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Profil Saya &amp; Keamanan Akun', false)
        ->assertSee('Tema Tampilan')
        ->assertSee('id="profileThemePill"', false)
        ->assertSee('Keluar Akun')
        ->assertSee('Bulan Lalu (')
        ->assertSee('Total Tunai Tercatat')
        ->assertSee('KWT/2026/12/0077')
        ->assertSee(route('admin.downloads.receipt', $lastMonthPay), false)
        ->assertSee('Kwitansi PDF')
        ->assertSee('data-cust-filter="unpaid"', false)
        ->assertSee('Data Calon Pelanggan')
        ->assertSee('Lokasi &amp; Paket', false)
        ->assertSee('class="sheet-body"', false)
        ->assertSee('class="sheet-foot"', false)
        ->assertDontSee('Panel Desktop Admin')
        ->getContent();

    expect($collectorHtml)->toContain($collector->email);

    // Owner sees Panel Desktop Admin link inside the profile popover & desktop sidebar
    $this->actingAs($owner)
        ->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('Panel Desktop Admin')
        ->assertSee('class="desktop-frame"', false)
        ->assertSee('class="desktop-sidebar"', false)
        ->assertSee('class="desktop-action-panel desktop-only"', false)
        ->assertSee('class="tagihan-toolbar"', false)
        ->assertSee('class="setoran-top-grid"', false)
        ->assertSee('class="daftar-layout"', false)
        ->assertSee('class="profil-layout"', false)
        ->assertSee('nav.bottom-nav { display: none !important; }', false)
        ->assertSee('.quick-grid { display: none !important; }', false);
});
