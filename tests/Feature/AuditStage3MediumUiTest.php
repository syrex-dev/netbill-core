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

test('S4: ListCustomers shows disabled auto_isolation count and allows bulk activation with preview', function () {
    $owner = aud3User(UserRole::Owner);
    $pkg = Package::factory()->create();

    $c1 = Customer::factory()->create(['name' => 'Pelanggan Mati 1', 'package_id' => $pkg->id, 'auto_isolation_enabled' => false, 'status' => CustomerStatus::Active]);
    $c2 = Customer::factory()->create(['name' => 'Pelanggan Mati 2', 'package_id' => $pkg->id, 'auto_isolation_enabled' => false, 'status' => CustomerStatus::Active]);
    $exempt = Customer::factory()->create(['name' => 'Pelanggan VIP', 'package_id' => $pkg->id, 'auto_isolation_enabled' => false, 'isolation_exempt' => true, 'status' => CustomerStatus::Active]);

    $this->actingAs($owner)
        ->get('/admin/customers')
        ->assertSuccessful()
        ->assertSee('Isolir Otomatis')
        ->assertSee('2');

    \Livewire\Livewire::actingAs($owner)
        ->test(\App\Filament\Resources\CustomerResource\Pages\ListCustomers::class)
        ->callAction('bulk_enable_auto_isolation')
        ->assertNotified();

    expect($c1->fresh()->auto_isolation_enabled)->toBeTrue()
        ->and($c2->fresh()->auto_isolation_enabled)->toBeTrue()
        ->and($exempt->fresh()->auto_isolation_enabled)->toBeFalse();
});

test('S5: mobile executive hero profit value allows wrapping instead of clipping with ellipsis', function () {
    $css = file_get_contents(public_path('css/tantricell-ui.css'));
    expect($css)->toContain('clamp(')
        ->and($css)->not->toMatch('/\.tc-mh-val\s*\{[^}]*text-overflow:\s*ellipsis/s');
});

test('S6: monitoring blade renders explicit selected attributes matching livewire state', function () {
    $owner = aud3User(UserRole::Owner);
    $router = \App\Models\Router::query()->create([
        'name' => 'RB5009 S6',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'verify_ssl' => true,
        'username' => 'api',
        'password' => 'secret',
        'is_active' => true,
    ]);

    $html = $this->actingAs($owner)
        ->get('/admin/router-monitoring')
        ->assertSuccessful()
        ->getContent();

    expect($html)->toMatch('/<option[^>]*value="'.$router->id.'"[^>]*selected/i')
        ->and($html)->toMatch('/<option[^>]*value="10"[^>]*selected/i');
});

test('S8: DEPLOY.md includes php8.5-snmp extension', function () {
    $deployDoc = file_get_contents(base_path('docs/DEPLOY.md'));
    expect($deployDoc)->toContain('php8.5-snmp');
});

test('S9: panel uses local inline SVG avatar provider instead of external ui-avatars service', function () {
    $user = aud3User(UserRole::Owner);
    $user->update(['name' => 'Budi Santoso']);

    $provider = new \App\Filament\AvatarProviders\LocalAvatarProvider;
    $url = $provider->get($user);

    expect($url)->toStartWith('data:image/svg+xml;base64,')
        ->and($url)->not->toContain('ui-avatars.com');

    $svg = base64_decode(substr($url, strlen('data:image/svg+xml;base64,')));
    expect($svg)->toContain('BS');

    $panelProviderSource = file_get_contents(app_path('Providers/Filament/AdminPanelProvider.php'));
    expect($panelProviderSource)->toContain('LocalAvatarProvider');
});

test('T3: owner can choose postpaid or prepaid mode, prorata toggle, and installation fee in SettingsPage', function () {
    $owner = aud3User(UserRole::Owner);

    \Livewire\Livewire::actingAs($owner)
        ->test(\App\Filament\Pages\SettingsPage::class)
        ->set('billingMode', 'prepaid')
        ->set('billingProrataEnabled', false)
        ->set('billingInstallationFee', 175000)
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::getValue('billing.mode'))->toBe('prepaid')
        ->and((bool) Setting::getValue('billing.prorata_enabled'))->toBeFalse()
        ->and((int) Setting::getValue('billing.installation_fee'))->toBe(175000);

    $pkg = Package::factory()->create(['name' => 'Paket 20M', 'price' => 200000]);
    $cust = Customer::factory()->create([
        'package_id' => $pkg->id,
        'due_day' => 10,
        'installed_at' => '2027-01-28',
        'status' => CustomerStatus::Active,
    ]);

    // Saat prorata dimatikan: tarif penuh + biaya pasang baru sekali
    $invPrepaidFull = app(BillingService::class)->createMonthlyInvoiceForPeriod($cust, '2027-01', CarbonImmutable::parse('2027-01-28'));
    expect($invPrepaidFull->total)->toBe(375000);

    // Ubah ke prabayar + prorata aktif
    Setting::setValue('billing.prorata_enabled', true, 'billing');
    $cust2 = Customer::factory()->create([
        'package_id' => $pkg->id,
        'due_day' => 10,
        'installed_at' => '2027-01-28',
        'status' => CustomerStatus::Active,
    ]);
    $invPrepaidProrata = app(BillingService::class)->createMonthlyInvoiceForPeriod($cust2, '2027-01', CarbonImmutable::parse('2027-01-28'));
    $expectedProrata = app(BillingService::class)->calculateProrata(200000, CarbonImmutable::parse('2027-01-28'));
    expect($invPrepaidProrata->total)->toBe($expectedProrata + 175000)
        ->and($invPrepaidProrata->items->first()->description)->toContain('Prabayar');
});
