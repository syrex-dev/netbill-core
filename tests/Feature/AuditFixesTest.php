<?php

use App\Contracts\RouterGateway;
use App\Enums\CustomerStatus;
use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Jobs\SendWhatsAppMessageJob;
use App\Jobs\UnisolateCustomerJob;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Message;
use App\Models\Package;
use App\Models\PaymentAllocation;
use App\Models\Router;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use App\Services\MikroTik\FakeRouterGateway;
use App\Services\MikroTik\IsolationService;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use Carbon\CarbonImmutable;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    config()->set('services.waha.webhook_secret', 'audit-hmac-secret');
});

function audUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('AUD-01: webhook accepts official WAHA X-Webhook-Hmac SHA-512 signature and rejects invalid HMAC', function () {
    $customer = Customer::factory()->create();
    $message = Message::query()->create([
        'customer_id' => $customer->id,
        'type' => MessageType::Broadcast,
        'phone' => $customer->phone,
        'body' => 'Tes HMAC',
        'status' => MessageStatus::Sent,
        'gateway_id' => 'waha_hmac_001',
    ]);

    $payload = json_encode([
        'event' => 'message.ack',
        'payload' => ['id' => 'waha_hmac_001', 'ack' => 2],
    ], JSON_THROW_ON_ERROR);

    $validSig = hash_hmac('sha512', $payload, 'audit-hmac-secret');

    // HMAC salah -> 401
    $this->call('POST', '/api/webhooks/waha', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_HMAC' => 'invalid-signature',
    ], $payload)->assertUnauthorized();

    // HMAC benar -> 200 & status berubah menjadi Delivered
    $this->call('POST', '/api/webhooks/waha', [], [], [], [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_X_WEBHOOK_HMAC' => $validSig,
    ], $payload)->assertSuccessful();

    expect($message->fresh()->status)->toBe(MessageStatus::Delivered);
});

test('AUD-02: collector cannot record payment for customer outside assigned area', function () {
    $areaA = Area::factory()->create(['name' => 'Area A']);
    $areaB = Area::factory()->create(['name' => 'Area B']);
    $pkg = Package::factory()->create(['price' => 150000]);

    $custB = Customer::factory()->create(['area_id' => $areaB->id, 'package_id' => $pkg->id]);
    $collector = audUser(UserRole::Collector);
    $collector->assignedAreas()->attach($areaA);

    expect(fn () => app(PaymentService::class)->recordPayment($custB, 150000, PaymentMethod::Cash, $collector))
        ->toThrow(InvalidArgumentException::class);
});

test('AUD-04: credit_applied_amount reconciles paid_amount and K4 chained void reverses credit atomically without negative balance', function () {
    $owner = audUser(UserRole::Owner);
    $pkg = Package::factory()->create(['price' => 200000]);
    $customer = Customer::factory()->create(['package_id' => $pkg->id, 'due_day' => 10, 'installed_at' => '2026-01-01']);

    $billing = app(BillingService::class);
    $payments = app(PaymentService::class);

    $billing->createMonthlyInvoiceForPeriod($customer, '2026-10');
    $overpayment = $payments->recordPayment($customer, 250000, PaymentMethod::Cash, $owner); // +50k ke saldo

    $invNov = $billing->createMonthlyInvoiceForPeriod($customer, '2026-11');
    $allocSum = (int) PaymentAllocation::query()->where('invoice_id', $invNov->id)->sum('amount');

    // Rekonsiliasi eksak: paid_amount = SUM(allocations) + credit_applied_amount
    expect($invNov->credit_applied_amount)->toBe(50000)
        ->and($invNov->paid_amount)->toBe($allocSum + $invNov->credit_applied_amount)
        ->and($customer->fresh()->credit_balance)->toBe(0);

    // K4: void pembayaran asal membalik potongan saldo di tagihan berikutnya secara atomik
    $payments->voidPayment($overpayment, 'Coba void berantai', $owner);

    expect($customer->fresh()->credit_balance)->toBe(0)
        ->and($overpayment->fresh()->isVoided())->toBeTrue()
        ->and($invNov->fresh()->credit_applied_amount)->toBe(0)
        ->and($invNov->fresh()->paid_amount)->toBe(0);
});

test('AUD-08: invoice rejects discount exceeding subtotal', function () {
    $customer = Customer::factory()->create();

    expect(fn () => app(BillingService::class)->createInvoice(
        customer: $customer,
        type: \App\Enums\InvoiceType::Manual,
        period: '2026-12',
        dueDate: CarbonImmutable::parse('2026-12-20'),
        items: [
            ['item_type' => InvoiceItemType::Package->value, 'description' => 'Paket', 'qty' => 1, 'unit_price' => 100000],
            ['item_type' => InvoiceItemType::Discount->value, 'description' => 'Diskon Berlebih', 'qty' => 1, 'unit_price' => 150000],
        ],
    ))->toThrow(InvalidArgumentException::class);
});

test('AUD-05: payment succeeds fast even when router fails and UnisolateCustomerJob retries via exception', function () {
    $fakeRouter = new FakeRouterGateway;
    $fakeRouter->shouldFail = true;
    $fakeRouter->failureMessage = 'Router timeout';
    $this->app->instance(RouterGateway::class, $fakeRouter);

    $router = Router::query()->create([
        'name' => 'RB5009',
        'host' => '10.0.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'api',
        'password' => 'secret',
        'isolation_profile' => 'isolir',
        'is_active' => true,
    ]);
    $pkg = Package::factory()->create(['price' => 150000, 'pppoe_profile' => 'p10']);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'router_id' => $router->id,
        'pppoe_username' => 'user_retry',
        'due_day' => 1,
        'status' => CustomerStatus::Isolated,
    ]);

    app(BillingService::class)->createMonthlyInvoiceForPeriod($customer, now()->subMonth()->format('Y-m'));

    Queue::fake();
    $payment = app(PaymentService::class)->recordPayment($customer, 150000, PaymentMethod::Cash, audUser(UserRole::Owner));

    // Pembayaran tetap berhasil meski router offline, dan job buka isolir diantrekan
    expect($payment->id)->not->toBeNull();
    Queue::assertPushed(UnisolateCustomerJob::class);

    // Saat job dijalankan sementara router gagal -> melempar exception agar queue melakukan retry
    expect(fn () => (new UnisolateCustomerJob($customer->id))->handle(app(IsolationService::class)))
        ->toThrow(RuntimeException::class);
});

test('AUD-06: failed WhatsApp send marks error and calls release on retryable attempt instead of instant fail', function () {
    $fakeWa = new FakeWhatsAppGateway;
    $fakeWa->shouldFail = true;
    $fakeWa->failureMessage = 'WAHA temporary 502';

    $customer = Customer::factory()->create();
    $message = Message::query()->create([
        'customer_id' => $customer->id,
        'type' => MessageType::Broadcast,
        'phone' => $customer->phone,
        'body' => 'Tes retry',
        'status' => MessageStatus::Queued,
    ]);

    /** @var SendWhatsAppMessageJob&\Mockery\MockInterface $job */
    $job = Mockery::mock(SendWhatsAppMessageJob::class, [$message->id])->makePartial();
    $job->shouldReceive('attempts')->andReturn(1);
    $job->shouldReceive('release')->once()->with(60);

    $job->handle($fakeWa);

    expect($message->fresh()->status)->toBe(MessageStatus::Queued)
        ->and($message->fresh()->error)->toBe('WAHA temporary 502');
});
