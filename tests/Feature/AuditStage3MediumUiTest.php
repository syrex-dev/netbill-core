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
