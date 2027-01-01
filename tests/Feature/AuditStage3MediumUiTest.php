<?php

use App\Enums\CustomerStatus;
use App\Enums\InvoiceItemType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Services\Billing\BillingService;
use Carbon\CarbonImmutable;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
});

function aud3User(UserRole $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);

    return $user;
}

test('T3: postpaid first invoice uses calculateProrata for mid-month install and adds installation fee once', function () {
    Setting::setValue('billing.installation_fee', 150000, 'billing');

    $pkg = Package::factory()->create(['name' => 'Rumah 20 Mbps', 'price' => 200000]);
    $customer = Customer::factory()->create([
        'package_id' => $pkg->id,
        'due_day' => 10,
        'installed_at' => '2027-01-28',
        'status' => CustomerStatus::Active,
    ]);

    $billing = app(BillingService::class);
    $expectedProrata = $billing->calculateProrata(200000, CarbonImmutable::parse('2027-01-28')); // 25806

    // Tagihan bulan pertama (pascabayar: pemakaian Jan 2027 dibayar bulan Feb 2027)
    $firstInvoice = $billing->createMonthlyInvoiceForPeriod($customer, '2027-01', CarbonImmutable::parse('2027-02-10'));

    expect($firstInvoice->subtotal)->toBe($expectedProrata + 150000)
        ->and($firstInvoice->total)->toBe($expectedProrata + 150000)
        ->and($firstInvoice->items->contains(fn ($i): bool => $i->item_type === InvoiceItemType::Prorata && (int) $i->amount === $expectedProrata))->toBeTrue()
        ->and($firstInvoice->items->contains(fn ($i): bool => $i->item_type === InvoiceItemType::Installation && (int) $i->amount === 150000))->toBeTrue();

    // Tagihan bulan berikutnya (Feb 2027) ditagih penuh tanpa biaya pasang ganda
    $secondInvoice = $billing->createMonthlyInvoiceForPeriod($customer, '2027-02', CarbonImmutable::parse('2027-03-10'));

    expect($secondInvoice->total)->toBe(200000)
        ->and($secondInvoice->items->contains(fn ($i): bool => $i->item_type === InvoiceItemType::Installation))->toBeFalse();
});

test('S1: SendWhatsAppMessageJob defers queued messages outside send hours instead of blasting at night', function () {
    Setting::setValue('whatsapp.send_start_hour', '08:00', 'whatsapp');
    Setting::setValue('whatsapp.send_end_hour', '20:00', 'whatsapp');

    $this->travelTo(CarbonImmutable::parse('2027-01-02 02:30:00', config('app.timezone', 'Asia/Jakarta')));

    $customer = Customer::factory()->create(['phone' => '081234567890']);
    $message = \App\Models\Message::query()->create([
        'customer_id' => $customer->id,
        'type' => \App\Enums\MessageType::ReminderHMinus3,
        'phone' => $customer->phone,
        'body' => 'Pengingat tagihan tertunda',
        'status' => \App\Enums\MessageStatus::Queued,
        'scheduled_at' => now()->subHours(8),
    ]);

    $fakeWa = new \App\Services\WhatsApp\FakeWhatsAppGateway;

    /** @var \App\Jobs\SendWhatsAppMessageJob&\Mockery\MockInterface $job */
    $job = \Mockery::mock(\App\Jobs\SendWhatsAppMessageJob::class, [$message->id])->makePartial();
    $job->shouldReceive('release')->once()->with(\Mockery::on(fn ($delay): bool => $delay > 0));

    $job->handle($fakeWa);

    expect($fakeWa->sentMessages)->toBeEmpty()
        ->and($message->fresh()->status)->toBe(\App\Enums\MessageStatus::Queued)
        ->and($message->fresh()->attempts)->toBe(0);
});

test('S2: auto reply ignores raw @lid identifiers and rate limits repeated requests per phone', function () {
    $fakeWa = new \App\Services\WhatsApp\FakeWhatsAppGateway;
    $service = new \App\Services\WhatsApp\WhatsAppAutoReplyService($fakeWa);

    Customer::factory()->create(['phone' => '081234567890']);

    // @lid tanpa nomor telepon alternatif harus diabaikan (tidak diubah jadi nomor palsu)
    $lidRes = $service->handleIncoming([
        'event' => 'message',
        'payload' => [
            'from' => '184726192837465@lid',
            'fromMe' => false,
            'body' => 'cek tagihan',
        ],
    ]);

    expect($lidRes['replied'])->toBeFalse()
        ->and($lidRes['action'])->toBe('ignored_lid')
        ->and($fakeWa->sentMessages)->toBeEmpty();

    // Rate limit: maksimal 5 balasan otomatis per menit per nomor
    \Illuminate\Support\Facades\RateLimiter::clear('wa_autoreply:6281234567890');
    $actions = [];
    for ($i = 0; $i < 7; $i++) {
        $res = $service->handleIncoming([
            'event' => 'message',
            'payload' => [
                'from' => '6281234567890@c.us',
                'fromMe' => false,
                'body' => 'cek tagihan',
            ],
        ]);
        $actions[] = $res['action'];
    }

    expect($fakeWa->sentMessages)->toHaveCount(5)
        ->and($actions[5])->toBe('rate_limited')
        ->and($actions[6])->toBe('rate_limited');
});

test('S3: portal allows switching between multiple customers sharing the same phone number and blocks other phones', function () {
    $pkg = Package::factory()->create();
    $custA = Customer::factory()->create([
        'name' => 'Rumah Utama Pak Budi',
        'phone' => '081234000999',
        'package_id' => $pkg->id,
        'status' => CustomerStatus::Active,
    ]);
    $custB = Customer::factory()->create([
        'name' => 'Toko Cabang Pak Budi',
        'phone' => '081234000999',
        'package_id' => $pkg->id,
        'status' => CustomerStatus::Active,
    ]);
    $otherCust = Customer::factory()->create([
        'name' => 'Orang Lain',
        'phone' => '081299990000',
        'package_id' => $pkg->id,
        'status' => CustomerStatus::Active,
    ]);

    // Login sebagai custA
    $this->withSession(['portal_customer_id' => $custA->id])
        ->get('/portal')
        ->assertSuccessful()
        ->assertSee('Rumah Utama Pak Budi')
        ->assertSee('Toko Cabang Pak Budi')
        ->assertSee('Ganti Akun Layanan');

    // Berpindah ke custB (nomor WA sama) -> berhasil
    $this->withSession(['portal_customer_id' => $custA->id])
        ->post('/portal/switch-account', ['customer_id' => $custB->id])
        ->assertRedirect('/portal');

    $this->withSession(['portal_customer_id' => $custB->id])
        ->get('/portal')
        ->assertSuccessful()
        ->assertSee('Toko Cabang Pak Budi');

    // Mencoba pindah ke pelanggan dengan nomor WA berbeda -> wajib ditolak (403)
    $this->withSession(['portal_customer_id' => $custA->id])
        ->post('/portal/switch-account', ['customer_id' => $otherCust->id])
        ->assertForbidden();
});
