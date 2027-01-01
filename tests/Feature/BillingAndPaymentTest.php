<?php

use App\Enums\CustomerStatus;
use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class]);
});

function billingUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('due day 29 to 31 resolves to last day of shorter months', function () {
    $billing = app(BillingService::class);

    expect($billing->resolveDueDate(31, '2026-02')->toDateString())->toBe('2026-02-28')
        ->and($billing->resolveDueDate(31, '2028-02')->toDateString())->toBe('2028-02-29')
        ->and($billing->resolveDueDate(31, '2026-04')->toDateString())->toBe('2026-04-30')
        ->and($billing->resolveDueDate(30, '2026-05')->toDateString())->toBe('2026-05-30');
});

test('prorata calculation rounds accurately to rupiah', function () {
    $billing = app(BillingService::class);

    // Paket Rp 200.000, pasang tgl 16 April (30 hari -> 15 hari aktif) = Rp 100.000
    expect($billing->calculateProrata(200000, CarbonImmutable::parse('2026-04-16')))->toBe(100000);

    // Paket Rp 150.000, pasang tgl 21 April (10 hari aktif dari 30 hari) = Rp 50.000
    expect($billing->calculateProrata(150000, CarbonImmutable::parse('2026-04-21')))->toBe(50000);

    // Paket Rp 175.000, 10 hari dari 31 hari = 56451.61 -> 56452
    expect($billing->calculateProrata(175000, CarbonImmutable::parse('2026-01-01'), 10))->toBe(56452);
});

test('running monthly invoice generation twice does not create duplicates and skips stopped customers', function () {
    $package = Package::factory()->create(['price' => 200000]);

    $active = Customer::factory()->create([
        'package_id' => $package->id,
        'due_day' => 15,
        'installed_at' => '2026-01-01',
        'status' => CustomerStatus::Active,
    ]);
    $stopped = Customer::factory()->create([
        'package_id' => $package->id,
        'due_day' => 15,
        'status' => CustomerStatus::Stopped,
    ]);

    $billing = app(BillingService::class);
    $asOf = CarbonImmutable::parse('2026-12-10'); // H-5 dari tgl 15

    $first = $billing->generateMonthlyInvoices($asOf);
    $second = $billing->generateMonthlyInvoices($asOf);

    expect($first['created'])->toBe(1)
        ->and($second['created'])->toBe(0)
        ->and(Invoice::query()->where('customer_id', $active->id)->count())->toBe(1)
        ->and(Invoice::query()->where('customer_id', $stopped->id)->count())->toBe(0);
});

test('partial unique index blocks duplicate active monthly invoice but allows recreation after cancel', function () {
    $package = Package::factory()->create(['price' => 150000]);
    $customer = Customer::factory()->create(['package_id' => $package->id, 'due_day' => 10]);
    $billing = app(BillingService::class);

    $inv1 = $billing->createMonthlyInvoiceForPeriod($customer, '2026-12');

    expect(fn () => $billing->createMonthlyInvoiceForPeriod($customer, '2026-12'))
        ->toThrow(UniqueConstraintViolationException::class);

    $billing->cancelInvoice($inv1, 'Salah terbit');

    $inv2 = $billing->createMonthlyInvoiceForPeriod($customer, '2026-12');
    expect($inv2->id)->not->toBe($inv1->id)
        ->and($inv2->status)->toBe(InvoiceStatus::Unpaid);
});

test('payment handles partial, multi-month oldest-first allocation, overpayment balance, auto deduction, and owner void', function () {
    $owner = billingUser(UserRole::Owner);
    $admin = billingUser(UserRole::Admin);
    $package = Package::factory()->create(['price' => 200000]);
    $customer = Customer::factory()->create(['package_id' => $package->id, 'due_day' => 10]);

    $billing = app(BillingService::class);
    $payments = app(PaymentService::class);

    $invOct = $billing->createMonthlyInvoiceForPeriod($customer, '2026-10');
    $invNov = $billing->createMonthlyInvoiceForPeriod($customer, '2026-11');

    // 1. Pembayaran sebagian (Rp 100.000) -> masuk ke tagihan tertua (Okt)
    $p1 = $payments->recordPayment($customer, 100000, PaymentMethod::Cash, $admin);
    expect($p1->receipt_number)->toMatch('/^KWT\/\d{4}\/\d{2}\/0001$/')
        ->and($invOct->fresh()->status)->toBe(InvoiceStatus::Partial)
        ->and($invOct->fresh()->paid_amount)->toBe(100000)
        ->and($invNov->fresh()->status)->toBe(InvoiceStatus::Unpaid);

    // 2. Pembayaran Rp 350.000 -> lunasi sisa Okt (100rb) + lunasi Nov (200rb) + lebih bayar 50rb ke saldo
    $p2 = $payments->recordPayment($customer, 350000, PaymentMethod::Transfer, $admin);
    expect($p2->receipt_number)->toMatch('/^KWT\/\d{4}\/\d{2}\/0002$/')
        ->and($invOct->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($invNov->fresh()->status)->toBe(InvoiceStatus::Paid)
        ->and($p2->unallocated_amount)->toBe(50000)
        ->and($customer->fresh()->credit_balance)->toBe(50000);

    // 3. Pembatalan oleh non-Owner wajib ditolak
    expect(fn () => $payments->voidPayment($p2, 'Tes batal', $admin))
        ->toThrow(InvalidArgumentException::class);

    // 4. Pembatalan oleh Owner mengembalikan status tagihan & saldo dengan benar
    $payments->voidPayment($p2, 'Salah nominal transfer', $owner);
    expect($p2->fresh()->isVoided())->toBeTrue()
        ->and($invOct->fresh()->status)->toBe(InvoiceStatus::Partial)
        ->and($invOct->fresh()->paid_amount)->toBe(100000)
        ->and($invNov->fresh()->status)->toBe(InvoiceStatus::Unpaid)
        ->and($invNov->fresh()->paid_amount)->toBe(0)
        ->and($customer->fresh()->credit_balance)->toBe(0);

    // 5. Lebih bayar lalu tagihan baru otomatis memotong saldo pelanggan
    $payments->recordPayment($customer, 450000, PaymentMethod::Cash, $owner);
    expect($customer->fresh()->credit_balance)->toBe(150000);

    $invDec = $billing->createMonthlyInvoiceForPeriod($customer, '2026-12');
    expect($invDec->paid_amount)->toBe(150000)
        ->and($invDec->status)->toBe(InvoiceStatus::Partial)
        ->and($customer->fresh()->credit_balance)->toBe(0);
});

test('public invoice page works without login and masks phone number', function () {
    $package = Package::factory()->create(['price' => 200000]);
    $customer = Customer::factory()->create([
        'name' => 'Pak Hendro',
        'phone' => '081234567890',
        'package_id' => $package->id,
    ]);

    $invoice = app(BillingService::class)->createInvoice(
        customer: $customer,
        type: InvoiceType::Installation,
        period: '2026-12',
        dueDate: CarbonImmutable::parse('2026-12-20'),
        items: [
            ['item_type' => InvoiceItemType::Installation->value, 'description' => 'Biaya Pasang Baru', 'qty' => 1, 'unit_price' => 150000],
            ['item_type' => InvoiceItemType::Discount->value, 'description' => 'Diskon Promo', 'qty' => 1, 'unit_price' => 25000],
        ],
    );

    expect($invoice->total)->toBe(125000);

    $this->get(route('public.invoice.show', ['token' => $invoice->public_token]))
        ->assertSuccessful()
        ->assertSee($invoice->number)
        ->assertSee('Pak Hendro')
        ->assertSee('Rp 125.000')
        ->assertSee('Unduh PDF Resmi')
        ->assertDontSee('6281234567890');

    // PDF resmi invoice (A4 formal via DomPDF, bukan screenshot halaman web)
    $pdfRes = $this->get(route('public.invoice.pdf', ['token' => $invoice->public_token]))
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');
    expect($pdfRes->getContent())->toStartWith('%PDF-');

    $this->get(route('public.invoice.pdf', ['token' => 'token-palsu-tidak-ada']))->assertNotFound();
});

test('receipt pdf download and collector area isolation work properly', function () {
    $areaA = Area::factory()->create(['name' => 'Area A']);
    $areaB = Area::factory()->create(['name' => 'Area B']);
    $package = Package::factory()->create(['price' => 150000]);

    $custA = Customer::factory()->create(['area_id' => $areaA->id, 'package_id' => $package->id]);
    $custB = Customer::factory()->create(['area_id' => $areaB->id, 'package_id' => $package->id]);

    $collector = billingUser(UserRole::Collector);
    $collector->assignedAreas()->attach($areaA);
    $tech = billingUser(UserRole::Technician);

    $billing = app(BillingService::class);
    $billing->createMonthlyInvoiceForPeriod($custA, '2026-12');
    $billing->createMonthlyInvoiceForPeriod($custB, '2026-12');

    $paymentService = app(PaymentService::class);
    // Kolektor hanya boleh tunai
    expect(fn () => $paymentService->recordPayment($custA, 150000, PaymentMethod::Transfer, $collector))
        ->toThrow(InvalidArgumentException::class);

    $payA = $paymentService->recordPayment($custA, 150000, PaymentMethod::Cash, $collector);
    $payB = $paymentService->recordPayment($custB, 150000, PaymentMethod::Cash, billingUser(UserRole::Admin));

    // Kolektor hanya bisa lihat tagihan/pembayaran area A
    $this->actingAs($collector)->get("/admin/downloads/receipt/{$payA->id}")
        ->assertSuccessful()
        ->assertHeader('content-type', 'application/pdf');
    expect($this->actingAs($collector)->get("/admin/downloads/receipt/{$payA->id}")->getContent())
        ->toStartWith('%PDF-');

    $this->actingAs($collector)->get("/admin/downloads/receipt/{$payB->id}")->assertForbidden();
    $this->actingAs($tech)->get('/admin/invoices')->assertForbidden();
    $this->actingAs($tech)->get('/admin/payments')->assertForbidden();

    // Ekspor Excel tagihan & pembayaran
    $owner = billingUser(UserRole::Owner);
    $this->actingAs($owner)->get('/admin/downloads/export-invoices')->assertSuccessful();
    $this->actingAs($owner)->get('/admin/downloads/export-payments')->assertSuccessful();
});
