<?php

use App\Enums\UserRole;
use App\Filament\Pages\SettingsPage;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Support\PaymentChannels;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class, MessageTemplateSeeder::class]);
});

function pcUser(UserRole $role): User
{
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role->value);

    return $user;
}

test('PaymentChannels parses legacy bank and ewallet lines as fallback', function () {
    Setting::setValue('billing.payment_channels', [], 'billing');
    Setting::setValue('billing.bank_accounts', "BCA 1234567890 a.n. TantriCell\nDANA 081234567890 a.n. Dede Kurniawan", 'billing');

    $channels = PaymentChannels::all();

    expect($channels)->toHaveCount(2)
        ->and($channels[0]['type'])->toBe('bank')
        ->and($channels[0]['provider'])->toBe('BCA')
        ->and($channels[0]['account_number'])->toBe('1234567890')
        ->and($channels[0]['account_name'])->toBe('TantriCell')
        ->and($channels[1]['type'])->toBe('ewallet')
        ->and($channels[1]['provider'])->toBe('DANA')
        ->and($channels[1]['account_number'])->toBe('081234567890')
        ->and($channels[1]['account_name'])->toBe('Dede Kurniawan');
});

test('SettingsPage saves structured payment channels, syncs legacy bank_accounts, and manages private QRIS image', function () {
    Storage::fake('local');
    $owner = pcUser(UserRole::Owner);

    $qrisFile = UploadedFile::fake()->image('qris-tantricell.png', 400, 400);

    Livewire::actingAs($owner)
        ->test(SettingsPage::class)
        ->set('paymentChannels', [
            ['type' => 'bank', 'provider' => 'BRI', 'account_number' => '009911223344', 'account_name' => 'TantriCell Net'],
            ['type' => 'ewallet', 'provider' => 'DANA', 'account_number' => '081299887766', 'account_name' => 'TantriCell'],
        ])
        ->set('qrisMerchantName', 'TantriCell Official')
        ->set('qrisNmid', 'ID1020260001234')
        ->set('qrisImage', $qrisFile)
        ->call('save')
        ->assertHasNoErrors();

    $storedChannels = Setting::getValue('billing.payment_channels');
    expect($storedChannels)->toHaveCount(2)
        ->and(Setting::getValue('billing.bank_accounts'))->toContain('BRI 009911223344 a.n. TantriCell Net')
        ->and(Setting::getValue('billing.bank_accounts'))->toContain('DANA 081299887766 a.n. TantriCell');

    $qrisInfo = PaymentChannels::qrisInfo();
    expect($qrisInfo['has_image'])->toBeTrue()
        ->and($qrisInfo['merchant_name'])->toBe('TantriCell Official')
        ->and($qrisInfo['nmid'])->toBe('ID1020260001234');

    Storage::disk('local')->assertExists($qrisInfo['path']);

    // Hapus QRIS
    Livewire::actingAs($owner)
        ->test(SettingsPage::class)
        ->call('removeQris')
        ->assertHasNoErrors();

    expect(PaymentChannels::qrisInfo()['has_image'])->toBeFalse();
    Storage::disk('local')->assertMissing($qrisInfo['path']);
});

test('collector sees QRIS and transfer channels in /lapangan and private QRIS route enforces auth', function () {
    Storage::fake('local');
    $collector = pcUser(UserRole::Collector);
    $area = Area::factory()->create(['name' => 'Griya Asri']);
    $pkg = Package::factory()->create(['price' => 150000]);
    $collector->assignedAreas()->attach($area);
    Customer::factory()->create([
        'name' => 'Pak Transfer',
        'area_id' => $area->id,
        'collector_id' => $collector->id,
        'package_id' => $pkg->id,
    ]);

    // Guest ditolak akses QRIS
    $this->get(route('field.pwa.qris'))->assertRedirect(route('filament.admin.auth.login'));

    // Saat belum diunggah -> 404
    $this->actingAs($collector)->get(route('field.pwa.qris'))->assertNotFound();

    // Simpan rekening + QRIS statis
    $path = UploadedFile::fake()->image('qris.png', 300, 300)->store('settings/qris', 'local');
    Setting::setValue('billing.payment_channels', [
        ['type' => 'bank', 'provider' => 'BCA', 'account_number' => '8877665544', 'account_name' => 'TantriCell'],
        ['type' => 'ewallet', 'provider' => 'GoPay', 'account_number' => '081355667788', 'account_name' => 'TantriCell Net'],
    ], 'billing');
    Setting::setValue('billing.qris_image_path', $path, 'billing');
    Setting::setValue('billing.qris_merchant_name', 'TantriCell Internet', 'billing');
    Setting::setValue('billing.qris_nmid', 'ID102026999', 'billing');

    // Authenticated collector can fetch QRIS with nosniff header
    $this->actingAs($collector)
        ->get(route('field.pwa.qris'))
        ->assertSuccessful()
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    // Collector sees #rekening view, QRIS/Transfer tab in paySheet, copy buttons & WA button
    $this->actingAs($collector)
        ->get('/lapangan')
        ->assertSuccessful()
        ->assertSee('QRIS &amp; Rekening Resmi', false)
        ->assertSee('QRIS / Transfer')
        ->assertSee('BCA')
        ->assertSee('8877665544')
        ->assertSee('a.n. TantriCell')
        ->assertSee('GoPay')
        ->assertSee('081355667788')
        ->assertSee('TantriCell Internet')
        ->assertSee('NMID: ID102026999')
        ->assertSee(route('field.pwa.qris'), false)
        ->assertSee('data-copy-text="8877665544"', false)
        ->assertSee('data-pay-tab="transfer"', false)
        ->assertSee('Kirim WA');
});
