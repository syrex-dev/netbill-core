<?php

use App\Enums\ExpenseCategory;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Filament\Widgets\OwnerActionCenterWidget;
use App\Filament\Widgets\OwnerExecutiveSummaryWidget;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\InstallationLead;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
});

function ownerDashUser(UserRole $role, string $name = 'User Test'): User
{
    $user = User::factory()->create(['name' => $name, 'is_active' => true]);
    $user->assignRole($role->value);

    return $user;
}

test('owner dashboard renders executive summary, profit loss, action center, and 5-tab mobile bar with pending badge', function () {
    $owner = ownerDashUser(UserRole::Owner, 'Owner Tantri');
    $collector = ownerDashUser(UserRole::Collector, 'Budi Kolektor');
    $area = Area::factory()->create(['name' => 'Griya Asri']);
    $pkg = Package::factory()->create(['price' => 200000]);

    $cust = Customer::factory()->create([
        'name' => 'Pak Menunggak',
        'area_id' => $area->id,
        'collector_id' => $collector->id,
        'package_id' => $pkg->id,
    ]);

    $inv = Invoice::query()->create([
        'number' => 'INV/OWN/001',
        'customer_id' => $cust->id,
        'type' => 'monthly',
        'period' => now()->format('Y-m'),
        'due_date' => now()->subDays(5)->toDateString(),
        'subtotal' => 200000,
        'discount_amount' => 0,
        'total' => 200000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::Unpaid,
        'public_token' => 'tok_own_001',
        'issued_at' => now()->subDays(12),
    ]);

    Payment::query()->create([
        'receipt_number' => 'KWT/OWN/001',
        'customer_id' => $cust->id,
        'amount' => 500000,
        'unallocated_amount' => 0,
        'method' => PaymentMethod::Cash,
        'received_by' => $collector->id,
        'paid_at' => now(),
    ]);

    Expense::query()->create([
        'category' => ExpenseCategory::Bandwidth,
        'amount' => 150000,
        'spent_at' => now()->toDateString(),
        'note' => 'Sewa upstream',
        'created_by' => $owner->id,
    ]);

    PaymentConfirmation::query()->create([
        'customer_id' => $cust->id,
        'invoice_id' => $inv->id,
        'amount' => 200000,
        'sender_name' => 'Pak Transfer',
        'bank_name' => 'BCA',
        'proof_path' => 'portal-proofs/dummy.jpg',
        'status' => 'pending',
    ]);

    InstallationLead::query()->create([
        'name' => 'Calon Baru',
        'phone' => '081200001111',
        'address' => 'Jl. Baru No. 1',
        'status' => 'new',
    ]);

    Ticket::query()->create([
        'code' => 'TKT-OWN-1',
        'customer_id' => $cust->id,
        'category' => 'Koneksi Putus',
        'description' => 'LOS merah',
        'priority' => 'urgent',
        'status' => TicketStatus::Open,
    ]);

    $this->actingAs($owner)
        ->get('/admin')
        ->assertSuccessful()
        ->assertSee('Ringkasan Owner')
        ->assertSee('Pemasukan Bulan Ini')
        ->assertSee('Rp 500.000')
        ->assertSee('Pengeluaran Bulan Ini')
        ->assertSee('Rp 150.000')
        ->assertSee('Laba Bersih Bulan Ini')
        ->assertSee('Rp 350.000')
        ->assertSee('1 Konfirmasi Transfer')
        ->assertSee('1 Pendaftar Baru')
        ->assertSee('1 Tiket Aktif')
        ->assertSee('Konfirmasi Transfer Masuk')
        ->assertSee('Setoran Kolektor')
        ->assertSee('Budi Kolektor')
        ->assertSee('Tunggakan Terbesar')
        ->assertSee('Pak Menunggak')
        ->assertSee('class="tc-mab-badge"', false)
        ->assertSee('class="tc-notif-btn"', false)
        ->assertSee('class="tc-notif-badge"', false)
        ->assertSee('class="tc-mob-hub"', false)
        ->assertSee('tc-hub-sheet', false)
        ->assertSee('Operasional')
        ->assertSee('Keuangan')
        ->assertSee('Pengaturan')
        ->assertDontSee('Mode Lapangan')
        ->assertSee('\u0022badge\u0022:\u00221\u0022', false)
        ->assertSee('/admin/reports');
});

test('non-admin field staff cannot access owner dashboard widgets', function () {
    $collector = ownerDashUser(UserRole::Collector);
    $tech = ownerDashUser(UserRole::Technician);

    $this->actingAs($collector);
    expect(OwnerExecutiveSummaryWidget::canView())->toBeFalse()
        ->and(OwnerActionCenterWidget::canView())->toBeFalse();

    $this->actingAs($tech);
    expect(OwnerExecutiveSummaryWidget::canView())->toBeFalse()
        ->and(OwnerActionCenterWidget::canView())->toBeFalse();
});

test('owner can access clickable profile page at /admin/profile', function () {
    $owner = ownerDashUser(UserRole::Owner, 'Owner Profil');

    $this->actingAs($owner)
        ->get('/admin/profile')
        ->assertSuccessful()
        ->assertSee('Owner Profil')
        ->assertSee('Informasi Akun')
        ->assertSee('Nomor WhatsApp')
        ->assertSee('Keamanan &amp; Kata Sandi', false)
        ->assertSee('Tema Tampilan')
        ->assertSee('Akses penuh')
        ->assertSee('Keluar dari Akun');
});
