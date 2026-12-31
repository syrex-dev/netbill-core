<?php

use App\Contracts\WhatsAppGateway;
use App\Enums\InvoiceStatus;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\PaymentConfirmation;
use App\Models\Ticket;
use App\Models\User;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use App\Services\WhatsApp\WhatsAppAutoReplyService;
use App\Support\SpreadsheetSafeCell;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
});

function cafUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('SpreadsheetSafeCell neutralizes formula injection strings while keeping numbers intact', function () {
    expect(SpreadsheetSafeCell::sanitize('=CMD|"/C calc"!A0'))->toBe("'=CMD|\"/C calc\"!A0")
        ->and(SpreadsheetSafeCell::sanitize('+SUM(A1:A2)'))->toBe("'+SUM(A1:A2)")
        ->and(SpreadsheetSafeCell::sanitize('-100+200'))->toBe("'-100+200")
        ->and(SpreadsheetSafeCell::sanitize('@IMPORTXML()'))->toBe("'@IMPORTXML()")
        ->and(SpreadsheetSafeCell::sanitize("\t=1+1"))->toBe("'\t=1+1")
        ->and(SpreadsheetSafeCell::sanitize('Budi Santoso'))->toBe('Budi Santoso')
        ->and(SpreadsheetSafeCell::sanitize(150000))->toBe(150000)
        ->and(SpreadsheetSafeCell::sanitize(12.5))->toBe(12.5)
        ->and(SpreadsheetSafeCell::sanitize(''))->toBe('');
});

test('FieldPwa sorts tickets by real priority order and enforces role scoping', function () {
    $area = Area::factory()->create();
    $pkg = Package::factory()->create(['price' => 150000]);
    $customer = Customer::factory()->create(['area_id' => $area->id, 'package_id' => $pkg->id, 'name' => 'Pelanggan Uji Tagihan']);

    Invoice::query()->create([
        'number' => 'INV/2026/12/9001',
        'customer_id' => $customer->id,
        'type' => 'monthly',
        'period' => '2026-12',
        'due_date' => now()->subDays(5)->toDateString(),
        'subtotal' => 150000,
        'discount_amount' => 0,
        'total' => 150000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::Unpaid,
        'public_token' => 'tok_audit_9001',
        'issued_at' => now()->subDays(10),
    ]);

    $tLow = Ticket::query()->create(['customer_id' => $customer->id, 'category' => 'Lainnya', 'priority' => TicketPriority::Low, 'status' => TicketStatus::Open, 'description' => 'Tiket rendah']);
    $tMed = Ticket::query()->create(['customer_id' => $customer->id, 'category' => 'Lambat', 'priority' => TicketPriority::Medium, 'status' => TicketStatus::Open, 'description' => 'Tiket sedang']);
    $tHigh = Ticket::query()->create(['customer_id' => $customer->id, 'category' => 'LOS', 'priority' => TicketPriority::High, 'status' => TicketStatus::Open, 'description' => 'Tiket tinggi']);
    $tUrgent = Ticket::query()->create(['customer_id' => $customer->id, 'category' => 'Putus Total', 'priority' => TicketPriority::Urgent, 'status' => TicketStatus::Open, 'description' => 'Tiket darurat']);

    // Teknisi melihat tiket urut: Urgent -> High -> Medium -> Low, TANPA daftar tunggakan
    $tech = cafUser(UserRole::Technician);
    $techHtml = $this->actingAs($tech)->get('/lapangan')->assertSuccessful()->getContent();
    expect(strpos($techHtml, $tUrgent->code))->toBeLessThan(strpos($techHtml, $tHigh->code))
        ->and(strpos($techHtml, $tHigh->code))->toBeLessThan(strpos($techHtml, $tMed->code))
        ->and(strpos($techHtml, $tMed->code))->toBeLessThan(strpos($techHtml, $tLow->code))
        ->and($techHtml)->not->toContain('Tagihan Door-to-Door');

    // Kolektor melihat daftar tunggakan wilayahnya, TANPA daftar tiket teknisi
    $collector = cafUser(UserRole::Collector);
    $collector->assignedAreas()->attach($area);
    $colHtml = $this->actingAs($collector)->get('/lapangan')->assertSuccessful()->getContent();
    expect($colHtml)->toContain('Pelanggan Uji Tagihan')
        ->and($colHtml)->not->toContain('Tiket Gangguan Aktif');
});

test('portal confirmTransfer ignores paid invoice id and logout invalidates session', function () {
    Storage::fake('local');

    $customer = Customer::factory()->create();
    $paidInvoice = Invoice::query()->create([
        'number' => 'INV/2026/12/9002',
        'customer_id' => $customer->id,
        'type' => 'monthly',
        'period' => '2026-12',
        'due_date' => now()->toDateString(),
        'subtotal' => 100000,
        'discount_amount' => 0,
        'total' => 100000,
        'paid_amount' => 100000,
        'status' => InvoiceStatus::Paid,
        'public_token' => 'tok_audit_9002',
        'issued_at' => now(),
    ]);

    $this->withSession(['portal_customer_id' => $customer->id])
        ->post(route('portal.confirm-transfer'), [
            'invoice_id' => $paidInvoice->id,
            'amount' => 100000,
            'bank_name' => 'BCA',
            'sender_name' => 'Budi',
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])
        ->assertRedirect();

    $conf = PaymentConfirmation::query()->where('customer_id', $customer->id)->first();
    expect($conf)->not->toBeNull()
        ->and($conf->invoice_id)->toBeNull(); // Tidak mengaitkan ke tagihan yang sudah lunas

    $oldToken = session()->token();
    $this->withSession(['portal_customer_id' => $customer->id])
        ->post(route('portal.logout'))
        ->assertRedirect(route('portal.login'));

    expect(session('portal_customer_id'))->toBeNull()
        ->and(session()->token())->not->toBe($oldToken);
});

test('ReportExportController rejects malformed date or month parameters with 422', function () {
    $owner = cafUser(UserRole::Owner);

    $this->actingAs($owner)->get('/admin/downloads/reports/profit-loss/pdf?month=2026-99')->assertStatus(422);
    $this->actingAs($owner)->get('/admin/downloads/reports/revenue/xlsx?month=bukan-bulan')->assertStatus(422);
    $this->actingAs($owner)->get('/admin/downloads/reports/collector-deposits/xlsx?from=invalid&to=2026-12-31')->assertStatus(422);
});

test('WhatsAppAutoReplyService prevents duplicate ticket creation within 5 minutes', function () {
    $fakeWa = new FakeWhatsAppGateway;
    $this->app->instance(WhatsAppGateway::class, $fakeWa);

    $customer = Customer::factory()->create(['phone' => '6281234567899']);
    $service = app(WhatsAppAutoReplyService::class);

    $payload = [
        'event' => 'message',
        'payload' => [
            'fromMe' => false,
            'from' => '6281234567899@c.us',
            'body' => 'lapor gangguan lampu LOS merah berkedip',
        ],
    ];

    $first = $service->handleIncoming($payload);
    $second = $service->handleIncoming($payload);

    expect($first['action'])->toBe('ticket_created')
        ->and($second['action'])->toBe('ticket_duplicate_skipped')
        ->and(Ticket::query()->where('customer_id', $customer->id)->count())->toBe(1);
});
