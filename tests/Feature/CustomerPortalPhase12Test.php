<?php

use App\Contracts\RouterGateway;
use App\Contracts\WhatsAppGateway;
use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\UserRole;
use App\Jobs\UnisolateCustomerJob;
use App\Models\Customer;
use App\Models\CustomerPortalOtp;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\PackageChangeRequest;
use App\Models\PaymentConfirmation;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\Portal\CustomerPortalAuthService;
use App\Services\Portal\PaymentConfirmationService;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeWa = new FakeWhatsAppGateway;
    $this->app->instance(WhatsAppGateway::class, $this->fakeWa);
    $this->app->instance(RouterGateway::class, new FakeRouterGateway);
    Storage::fake('local');
});

function p12User(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('portal OTP hides phone existence, hashes OTP, enforces cooldown and max attempts', function () {
    $pkg = Package::factory()->create();
    $customer = Customer::factory()->create([
        'phone' => '081234567890',
        'package_id' => $pkg->id,
        'status' => CustomerStatus::Active,
    ]);

    $auth = app(CustomerPortalAuthService::class);

    // Unregistered phone gets same generic message and sends NO WhatsApp
    $unreg = $auth->requestOtp('089999999999');
    expect($unreg['sent'])->toBeTrue()
        ->and($unreg['message'])->toContain('Jika nomor WhatsApp terdaftar')
        ->and($this->fakeWa->sentMessages)->toBeEmpty();

    // Registered phone sends OTP & hashes it in DB
    $reg = $auth->requestOtp('081234567890');
    expect($reg['sent'])->toBeTrue()
        ->and($this->fakeWa->sentMessages)->toHaveCount(1);

    $otpRecord = CustomerPortalOtp::query()->where('customer_id', $customer->id)->first();
    preg_match('/\*(\d{6})\*/', $this->fakeWa->sentMessages[0]['body'], $m);
    $plainOtp = $m[1];

    expect($otpRecord->code_hash)->not->toBe($plainOtp)
        ->and(Hash::check($plainOtp, $otpRecord->code_hash))->toBeTrue();

    // Resend within 60s returns same generic message without sending a second WA or leaking existence (T6)
    $again = $auth->requestOtp('081234567890');
    expect($again['sent'])->toBeTrue()
        ->and($again['message'])->toBe($reg['message'])
        ->and($this->fakeWa->sentMessages)->toHaveCount(1)
        ->and(CustomerPortalOtp::query()->where('customer_id', $customer->id)->count())->toBe(1);

    // 5 wrong attempts lock the OTP
    for ($i = 0; $i < 5; $i++) {
        expect($auth->verifyOtp('081234567890', '000000'))->toBeNull();
    }
    expect($auth->verifyOtp('081234567890', $plainOtp))->toBeNull();
});

test('portal login, manual transfer confirmation, issue report, and package request work end to end', function () {
    $pkg10 = Package::factory()->create(['name' => 'Paket 10M', 'speed_mbps' => 10, 'price' => 100000]);
    $pkg20 = Package::factory()->create(['name' => 'Paket 20M', 'speed_mbps' => 20, 'price' => 150000]);

    $customer = Customer::factory()->create([
        'phone' => '081234567890',
        'package_id' => $pkg10->id,
        'status' => CustomerStatus::Active,
    ]);

    $invoice = Invoice::query()->create([
        'number' => 'INV/2026/12/0001',
        'customer_id' => $customer->id,
        'type' => 'monthly',
        'period' => '2026-12',
        'due_date' => now()->addDays(3)->toDateString(),
        'subtotal' => 100000,
        'discount_amount' => 0,
        'total' => 100000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::Unpaid,
        'public_token' => str_repeat('a', 32),
        'issued_at' => now(),
    ]);

    Setting::setValue('billing.bank_accounts', 'BCA 1234567890 a.n. TantriCell', 'billing');

    // Public invoice shows door-to-door info & bank account without gateway mention
    $this->get(route('public.invoice.show', $invoice->public_token))
        ->assertSuccessful()
        ->assertSee('BCA 1234567890')
        ->assertSee('Konfirmasi di Portal Pelanggan');

    // Unauthenticated portal redirects to login
    $this->get('/portal')->assertRedirect(route('portal.login'));

    // Request OTP & login
    $this->post(route('portal.request-otp'), ['phone' => '081234567890'])->assertRedirect();
    preg_match('/\*(\d{6})\*/', $this->fakeWa->sentMessages[0]['body'], $m);

    $this->post(route('portal.verify-otp'), ['phone' => '081234567890', 'code' => $m[1]])
        ->assertRedirect(route('portal.dashboard'));

    // Dashboard loads
    $this->get('/portal')
        ->assertSuccessful()
        ->assertSee($invoice->number)
        ->assertSee('Cara Pembayaran')
        ->assertSee('Tunai atau transfer manual');

    // Submit manual transfer confirmation
    $proof = UploadedFile::fake()->image('bukti.jpg');
    $this->post(route('portal.confirm-transfer'), [
        'invoice_id' => $invoice->id,
        'amount' => 100000,
        'bank_name' => 'BCA',
        'sender_name' => 'Budi Santoso',
        'proof' => $proof,
        'note' => 'Sudah transfer',
    ])->assertRedirect();

    $conf = PaymentConfirmation::query()->where('customer_id', $customer->id)->first();
    expect($conf)->not->toBeNull()
        ->and($conf->status)->toBe('pending')
        ->and(Storage::disk('local')->exists($conf->proof_path))->toBeTrue();

    // Report issue creates ticket
    $this->post(route('portal.report-issue'), [
        'category' => 'Koneksi Putus / LOS',
        'description' => 'Lampu LOS merah sejak tadi pagi',
    ])->assertRedirect();
    expect(Ticket::query()->where('customer_id', $customer->id)->exists())->toBeTrue();

    // Request package change
    $this->post(route('portal.request-package'), [
        'requested_package_id' => $pkg20->id,
        'note' => 'Naik paket bulan depan',
    ])->assertRedirect();
    expect(PackageChangeRequest::query()->where('customer_id', $customer->id)->where('requested_package_id', $pkg20->id)->exists())->toBeTrue();
});

test('approving manual transfer records payment, pays invoice, prevents double approval, queues unisolate, and restricts access', function () {
    Queue::fake();

    $owner = p12User(UserRole::Owner);
    $admin = p12User(UserRole::Admin);
    $collector = p12User(UserRole::Collector);
    $tech = p12User(UserRole::Technician);

    $pkg = Package::factory()->create(['price' => 100000]);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'status' => CustomerStatus::Isolated,
    ]);

    $invoice = Invoice::query()->create([
        'number' => 'INV/2026/12/0099',
        'customer_id' => $customer->id,
        'type' => 'monthly',
        'period' => '2026-12',
        'due_date' => now()->subDays(10)->toDateString(),
        'subtotal' => 100000,
        'discount_amount' => 0,
        'total' => 100000,
        'paid_amount' => 0,
        'status' => InvoiceStatus::Unpaid,
        'public_token' => str_repeat('b', 32),
        'issued_at' => now()->subDays(17),
    ]);

    Storage::disk('local')->put("portal-proofs/{$customer->id}/proof.jpg", 'img');
    $conf = PaymentConfirmation::query()->create([
        'customer_id' => $customer->id,
        'invoice_id' => $invoice->id,
        'amount' => 100000,
        'bank_name' => 'BRI',
        'sender_name' => 'Siti',
        'proof_path' => "portal-proofs/{$customer->id}/proof.jpg",
        'status' => 'pending',
    ]);

    // Authorization: Owner & Admin allowed, Collector & Tech forbidden
    $proofUrl = route('admin.downloads.payment-confirmation-proof', $conf);
    $this->actingAs($owner)->get('/admin/payment-confirmations')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/payment-confirmations')->assertSuccessful();
    $this->actingAs($collector)->get('/admin/payment-confirmations')->assertForbidden();
    $this->actingAs($tech)->get('/admin/payment-confirmations')->assertForbidden();
    $this->actingAs($collector)->get($proofUrl)->assertForbidden();
    $this->actingAs($admin)->get($proofUrl)->assertSuccessful();

    // Approve records payment, marks invoice Paid, and dispatches unisolate job
    $payment = app(PaymentConfirmationService::class)->approve($conf, $admin);
    $invoice->refresh();
    $conf->refresh();

    expect($conf->status)->toBe('approved')
        ->and($conf->payment_id)->toBe($payment->id)
        ->and($invoice->status)->toBe(InvoiceStatus::Paid)
        ->and($invoice->paid_amount)->toBe(100000);

    Queue::assertPushed(UnisolateCustomerJob::class);

    // Double approval blocked
    expect(fn () => app(PaymentConfirmationService::class)->approve($conf, $owner))
        ->toThrow(InvalidArgumentException::class, 'sudah diproses');
});

test('portal OTP simulation only exposes dev_otp in local/testing with fake WAHA driver', function () {
    $customer = Customer::factory()->create(['phone' => '6281234560099']);

    // Mode fake -> dev_otp tersedia untuk login simulasi
    config()->set('services.waha.driver', 'fake');
    $fakeRes = app(CustomerPortalAuthService::class)->requestOtp('081234560099');
    expect($fakeRes['sent'])->toBeTrue()
        ->and($fakeRes['dev_otp'] ?? null)->toMatch('/^\d{6}$/');

    // Verifikasi kode simulasi langsung berhasil masuk
    $verified = app(CustomerPortalAuthService::class)->verifyOtp('081234560099', $fakeRes['dev_otp']);
    expect($verified?->id)->toBe($customer->id);

    // Mode WAHA asli -> dev_otp TIDAK PERNAH dikembalikan
    config()->set('services.waha.driver', 'waha');
    $customer2 = Customer::factory()->create(['phone' => '6281234560088']);
    $realRes = app(CustomerPortalAuthService::class)->requestOtp($customer2->phone);
    expect($realRes['sent'])->toBeTrue()
        ->and($realRes)->not->toHaveKey('dev_otp');
});
