<?php

use App\Contracts\WhatsAppGateway;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Jobs\SendWhatsAppMessageJob;
use App\Models\Customer;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use App\Services\WhatsApp\FakeWhatsAppGateway;
use App\Services\WhatsApp\WhatsAppMessageService;
use Carbon\CarbonImmutable;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
    $this->fakeGateway = new FakeWhatsAppGateway;
    $this->app->instance(WhatsAppGateway::class, $this->fakeGateway);
    config()->set('services.waha.webhook_secret', 'test-secret-123');
});

function waUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('template renders all five required variables accurately', function () {
    $package = Package::factory()->create(['price' => 200000]);
    $customer = Customer::factory()->create(['name' => 'Pak Joko', 'package_id' => $package->id]);
    $invoice = app(BillingService::class)->createMonthlyInvoiceForPeriod($customer, '2026-12');

    $rendered = app(WhatsAppMessageService::class)->renderTemplate(
        'Halo {nama}, periode {periode}, total {total}, JT {jatuh_tempo}, link {link_tagihan}',
        $customer,
        $invoice
    );

    expect($rendered)
        ->toContain('Pak Joko')
        ->toContain('2026-12')
        ->toContain('Rp 200.000')
        ->toContain($invoice->public_url);
});

test('reminder queue avoids duplicates and cancels if invoice is already paid before send', function () {
    Queue::fake();

    $package = Package::factory()->create(['price' => 150000]);
    $customer = Customer::factory()->create(['package_id' => $package->id, 'due_day' => 15]);
    $invoice = app(BillingService::class)->createMonthlyInvoiceForPeriod($customer, '2026-12');

    $service = app(WhatsAppMessageService::class);
    $hMinus3 = CarbonImmutable::parse('2026-12-12');

    $first = $service->queueInvoiceReminders($hMinus3);
    $second = $service->queueInvoiceReminders($hMinus3);

    expect($first['queued'])->toBe(1)
        ->and($second['queued'])->toBe(0)
        ->and(Message::query()->count())->toBe(1);

    // Lunasi tagihan sebelum job terkirim
    app(PaymentService::class)->recordPayment($customer, 150000, PaymentMethod::Cash, waUser(UserRole::Admin));

    $message = Message::query()->first();
    (new SendWhatsAppMessageJob($message->id))->handle($this->fakeGateway);

    expect($message->fresh()->status)->toBe(MessageStatus::Cancelled)
        ->and($this->fakeGateway->sentMessages)->toHaveCount(0);
});

test('scheduler respects sending hours 08-20, random delay 8-20s, and daily limit', function () {
    Setting::setValue('whatsapp.daily_limit', 2, 'whatsapp');
    $service = app(WhatsAppMessageService::class);

    // Di luar jam kirim (22:00) -> geser ke esok hari jam 08:00+
    $night = CarbonImmutable::parse('2026-12-10 22:00:00', 'Asia/Jakarta');
    $slot1 = $service->calculateScheduledAt($night);
    expect($slot1->toDateString())->toBe('2026-12-11')
        ->and($slot1->hour)->toBe(8)
        ->and($slot1->second)->toBeGreaterThanOrEqual(8)
        ->and($slot1->second)->toBeLessThanOrEqual(20);

    // Isi 2 pesan terjadwal di 2026-12-11 -> pesan ke-3 bergeser ke 2026-12-12
    $customer = Customer::factory()->create();
    Message::query()->create([
        'customer_id' => $customer->id,
        'type' => MessageType::Broadcast,
        'phone' => $customer->phone,
        'body' => '1',
        'status' => MessageStatus::Queued,
        'scheduled_at' => $slot1,
    ]);
    Message::query()->create([
        'customer_id' => $customer->id,
        'type' => MessageType::Broadcast,
        'phone' => $customer->phone,
        'body' => '2',
        'status' => MessageStatus::Queued,
        'scheduled_at' => $slot1->addSeconds(12),
    ]);

    $slot3 = $service->calculateScheduledAt($night);
    expect($slot3->toDateString())->toBe('2026-12-12')
        ->and($slot3->hour)->toBe(8);
});

test('broadcast opt-out skips announcements but still allows invoice reminders', function () {
    Queue::fake();

    $package = Package::factory()->create(['price' => 150000]);
    $customer = Customer::factory()->create([
        'package_id' => $package->id,
        'broadcast_opt_out' => true,
        'due_day' => 15,
    ]);
    $invoice = app(BillingService::class)->createMonthlyInvoiceForPeriod($customer, '2026-12');
    $service = app(WhatsAppMessageService::class);

    expect($service->enqueue($customer, MessageType::Broadcast, 'Info promo'))->toBeNull();
    expect($service->enqueue($customer, MessageType::ReminderDue, 'Tagihan hari ini', $invoice))->not->toBeNull();
});

test('waha webhook verifies secret and updates message status monotonically', function () {
    $customer = Customer::factory()->create();
    $message = Message::query()->create([
        'customer_id' => $customer->id,
        'type' => MessageType::Broadcast,
        'phone' => $customer->phone,
        'body' => 'Tes webhook',
        'status' => MessageStatus::Queued,
    ]);

    (new SendWhatsAppMessageJob($message->id))->handle($this->fakeGateway);
    $message->refresh();
    expect($message->status)->toBe(MessageStatus::Sent)
        ->and($message->gateway_id)->not->toBeNull();

    // Tanpa secret / secret salah -> 401
    $this->postJson('/api/webhooks/waha', ['event' => 'message.ack'])->assertUnauthorized();
    $this->postJson('/api/webhooks/waha', ['event' => 'message.ack'], ['X-Webhook-Secret' => 'wrong'])->assertUnauthorized();

    // Delivered
    $this->postJson('/api/webhooks/waha', [
        'event' => 'message.ack',
        'payload' => ['id' => $message->gateway_id, 'ack' => 2],
    ], ['X-Webhook-Secret' => 'test-secret-123'])->assertSuccessful();
    expect($message->fresh()->status)->toBe(MessageStatus::Delivered);

    // Read
    $this->postJson('/api/webhooks/waha', [
        'event' => 'message.ack',
        'payload' => ['id' => $message->gateway_id, 'ack' => 3],
    ], ['X-Webhook-Secret' => 'test-secret-123'])->assertSuccessful();
    expect($message->fresh()->status)->toBe(MessageStatus::Read)
        ->and($message->fresh()->read_at)->not->toBeNull();

    // Event terlambat (ack=1 SERVER) tidak boleh menurunkan status Read -> Sent
    $this->postJson('/api/webhooks/waha', [
        'event' => 'message.ack',
        'payload' => ['id' => $message->gateway_id, 'ack' => 1],
    ], ['X-Webhook-Secret' => 'test-secret-123'])->assertSuccessful();
    expect($message->fresh()->status)->toBe(MessageStatus::Read);
});

test('whatsapp pages enforce role permissions', function () {
    $owner = waUser(UserRole::Owner);
    $admin = waUser(UserRole::Admin);
    $collector = waUser(UserRole::Collector);
    $tech = waUser(UserRole::Technician);

    $this->actingAs($owner)->get('/admin/whatsapp-connection')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/whatsapp-connection')->assertForbidden();
    $this->actingAs($collector)->get('/admin/whatsapp-connection')->assertForbidden();

    $this->actingAs($admin)->get('/admin/send-broadcast')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/message-templates')->assertSuccessful();
    $this->actingAs($admin)->get('/admin/messages')->assertSuccessful();

    $this->actingAs($collector)->get('/admin/send-broadcast')->assertForbidden();
    $this->actingAs($collector)->get('/admin/message-templates')->assertForbidden();
    $this->actingAs($collector)->get('/admin/messages')->assertSuccessful();

    $this->actingAs($tech)->get('/admin/messages')->assertForbidden();
});

test('whatsapp connection page supports QR scan flow, Baileys NOWEB label, presets, and test send', function () {
    $owner = waUser(UserRole::Owner);

    Livewire::actingAs($owner)
        ->test(\App\Filament\Pages\WhatsAppConnection::class)
        ->assertSee('Terhubung')
        ->assertSee('+62 811-0000-0000')
        ->assertSee('NOWEB (Baileys)')
        ->assertSee('Scan Perangkat Tertaut')
        ->call('disconnect')
        ->assertSee('Menunggu Scan QR')
        ->assertSee('Tautkan Perangkat')
        ->assertSee('Memantau otomatis tiap 8 detik')
        ->call('connect')
        ->assertSee('Terhubung')
        ->call('applyPreset', 'tagihan')
        ->assertSee('Pengingat tagihan WiFi TantriCell')
        ->set('testPhone', '081234567890')
        ->call('sendTestMessage');

    expect($this->fakeGateway->sentMessages)->toHaveCount(1)
        ->and($this->fakeGateway->sentMessages[0]['phone'])->toBe('6281234567890');
});
