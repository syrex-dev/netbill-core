<?php

use App\Enums\CustomerStatus;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Router;
use App\Models\Setting;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use App\Services\MikroTik\MikroTikRouterGateway;
use App\Services\WhatsApp\WahaWhatsAppGateway;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolePermissionSeeder::class, SettingSeeder::class]);
});

test('K1: MikroTikRouterGateway treats !trap responses as failures on write commands', function () {
    Setting::setValue('mikrotik.simulation_mode', false, 'mikrotik');

    $router = Router::query()->create([
        'name' => 'RB5009 Trap Test',
        'host' => '10.77.0.1',
        'port' => 8729,
        'use_ssl' => true,
        'username' => 'tc-ro',
        'password' => 'secret',
        'read_only' => false,
        'is_active' => true,
    ]);

    $trapClient = new class
    {
        public array $queries = [];

        public function query($query): static
        {
            $this->queries[] = $query;

            return $this;
        }

        public function read(): array
        {
            $last = end($this->queries);
            $endpoint = is_object($last) && method_exists($last, 'getEndpoint')
                ? $last->getEndpoint()
                : '';

            if (str_ends_with($endpoint, '/print')) {
                $rawQueries = is_object($last) && method_exists($last, 'getQuery')
                    ? json_encode($last->getQuery())
                    : '';

                if (str_contains($endpoint, '/ppp/secret/print')) {
                    if (str_contains((string) $rawQueries, 'new_u')) {
                        return [];
                    }

                    return [['.id' => '*1', 'name' => 'u1', 'profile' => 'profile-10m', 'comment' => 'TantriCell:PLG-1']];
                }
                if (str_contains($endpoint, '/ip/hotspot/user/print')) {
                    if (str_contains((string) $rawQueries, 'hs_new')) {
                        return [];
                    }

                    return [['.id' => '*2', 'name' => 'hs1', 'comment' => 'TantriCell:V1']];
                }

                return [];
            }

            // Simulate RouterOS !trap reply (no exception thrown by client library!)
            return ['after' => ['message' => 'not enough permissions (9)']];
        }
    };

    $gw = new class($trapClient) extends MikroTikRouterGateway
    {
        public function __construct(private object $fakeClient) {}

        protected function makeClient(Router $router): object
        {
            return $this->fakeClient;
        }
    };

    $cases = [
        $gw->createPppoeSecret($router, 'new_u', 'pw', 'profile-10m', 'TantriCell:PLG-9'),
        $gw->isolate($router, 'u1', 'isolir'),
        $gw->updatePppoeSecretProfile($router, 'u1', 'profile-20m', 'TantriCell'),
        $gw->setPppoeSecretDisabled($router, 'u1', true, 'TantriCell'),
        $gw->createHotspotUser($router, 'hs_new', 'pw', 'hs-1h', '1h', 'TantriCell:V2'),
        $gw->disableHotspotUser($router, 'hs1', 'TantriCell'),
        $gw->exportConfig($router),
    ];

    foreach ($cases as $res) {
        expect($res['success'])->toBeFalse()
            ->and($res['message'])->toContain('not enough permissions');
    }
});

test('K2: quick login requires explicit flag default off and localhost host even in local env', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole(UserRole::Owner->value);

    // .env.example must define DEV_QUICK_LOGIN=false
    $envExample = file_get_contents(base_path('.env.example'));
    expect($envExample)->toContain('DEV_QUICK_LOGIN=false');

    $originalEnv = app()->environment();
    app()->detectEnvironment(fn (): string => 'local');

    try {
        $this->withoutMiddleware(PreventRequestForgery::class);

        // Even in local env, without flag enabled -> 403 and hidden!
        config()->set('app.dev_quick_login', false);
        $this->post('http://localhost/dev/quick-login', ['role' => UserRole::Owner->value])
            ->assertForbidden();
        $this->get('http://localhost/admin/login')
            ->assertSuccessful()
            ->assertDontSee('Quick login (dev lokal)');

        // With flag ON, non-localhost domain MUST still be 403!
        config()->set('app.dev_quick_login', true);
        $this->post('http://tantricell.example.com/dev/quick-login', ['role' => UserRole::Owner->value])
            ->assertForbidden();
        $this->get('http://tantricell.example.com/admin/login')
            ->assertSuccessful()
            ->assertDontSee('Quick login (dev lokal)');

        // With flag ON AND localhost -> allowed!
        $this->post('http://localhost/dev/quick-login', ['role' => UserRole::Owner->value])
            ->assertRedirect('/admin');
    } finally {
        app()->detectEnvironment(fn (): string => $originalEnv);
    }
});

test('K3: WAHA config, connect payload, env example, and DEPLOY.md include message event and consistent webhook URL', function () {
    $compose = file_get_contents(base_path('docker-compose.waha.yml'));
    $envExample = file_get_contents(base_path('.env.example'));
    $deploy = file_get_contents(base_path('docs/DEPLOY.md'));

    expect($compose)->toContain('WHATSAPP_HOOK_EVENTS: message,message.ack,session.status')
        ->and($envExample)->toContain('WAHA_WEBHOOK_URL=')
        ->and($deploy)->toContain('WAHA_WEBHOOK_URL=');

    config()->set('services.waha.base_url', 'http://waha.test');
    config()->set('services.waha.session', 'default');
    config()->set('services.waha.webhook_url', 'https://example.test/api/webhooks/waha');
    config()->set('services.waha.webhook_secret', 'secret-123');

    Http::fake([
        'http://waha.test/api/sessions/default' => Http::response([], 404),
        'http://waha.test/api/sessions' => Http::response(['name' => 'default'], 201),
    ]);

    $res = (new WahaWhatsAppGateway)->connect();
    expect($res['success'])->toBeTrue();

    Http::assertSent(function (HttpRequest $req): bool {
        if ($req->method() !== 'POST' || ! str_ends_with($req->url(), '/api/sessions')) {
            return false;
        }
        $events = $req['config']['webhooks'][0]['events'] ?? [];

        return in_array('message', $events, true)
            && in_array('message.ack', $events, true)
            && in_array('session.status', $events, true);
    });
});

test('K4: voiding an overpaid payment automatically reverses credit deducted from a subsequent invoice in one transaction', function () {
    $owner = User::factory()->create(['is_active' => true]);
    $owner->assignRole(UserRole::Owner->value);
    $pkg = Package::factory()->create(['price' => 150000]);
    $customer = Customer::factory()->create(['package_id' => $pkg->id, 'status' => CustomerStatus::Active, 'installed_at' => '2026-01-01']);

    $billing = app(BillingService::class);
    $payments = app(PaymentService::class);

    $inv1 = $billing->createMonthlyInvoiceForPeriod($customer, '2026-11');
    // Overpay by Rp 100.000 (total paid Rp 250.000 for Rp 150.000 invoice)
    $pay = $payments->recordPayment($customer, 250000, PaymentMethod::Cash, $owner);
    expect($customer->fresh()->credit_balance)->toBe(100000)
        ->and($inv1->fresh()->status)->toBe(InvoiceStatus::Paid);

    // Next month invoice auto-deducts Rp 100.000 from credit balance!
    $inv2 = $billing->createMonthlyInvoiceForPeriod($customer, '2026-12');
    expect($inv2->fresh()->credit_applied_amount)->toBe(100000)
        ->and($inv2->fresh()->paid_amount)->toBe(100000)
        ->and($inv2->fresh()->status)->toBe(InvoiceStatus::Partial)
        ->and($customer->fresh()->credit_balance)->toBe(0);

    // Voiding $pay MUST succeed atomically, reverting $inv1, $inv2, and keeping credit_balance >= 0!
    $voided = $payments->voidPayment($pay, 'Salah input pembayaran', $owner);

    expect($voided->isVoided())->toBeTrue()
        ->and($inv1->fresh()->paid_amount)->toBe(0)
        ->and($inv1->fresh()->status)->toBe(InvoiceStatus::Unpaid)
        ->and($inv2->fresh()->credit_applied_amount)->toBe(0)
        ->and($inv2->fresh()->paid_amount)->toBe(0)
        ->and($inv2->fresh()->status)->toBe(InvoiceStatus::Unpaid)
        ->and($customer->fresh()->credit_balance)->toBe(0);
});

test('K5: custom role with payments.record_cash and dual-role collector+technician cannot record outside assigned area or non-cash', function () {
    $areaA = Area::factory()->create(['name' => 'Area A']);
    $areaB = Area::factory()->create(['name' => 'Area B']);
    $pkg = Package::factory()->create(['price' => 150000]);

    $custA = Customer::factory()->create(['area_id' => $areaA->id, 'package_id' => $pkg->id, 'collector_id' => null]);
    $custB = Customer::factory()->create(['area_id' => $areaB->id, 'package_id' => $pkg->id, 'collector_id' => null]);

    // 1. Custom role with ONLY payments.record_cash (NOT payments.record)
    $customRole = Role::findOrCreate('kasir_lapangan', 'web');
    $customRole->syncPermissions(['customers.view', 'invoices.view', 'payments.record_cash']);

    $customUser = User::factory()->create(['is_active' => true]);
    $customUser->assignRole('kasir_lapangan');
    $customUser->assignedAreas()->attach($areaA);

    $payments = app(PaymentService::class);

    // Out-of-area MUST fail!
    expect(fn () => $payments->recordPayment($custB, 150000, PaymentMethod::Cash, $customUser))
        ->toThrow(InvalidArgumentException::class);

    // Non-cash MUST fail!
    expect(fn () => $payments->recordPayment($custA, 150000, PaymentMethod::Transfer, $customUser))
        ->toThrow(InvalidArgumentException::class);

    // Cash inside assigned area succeeds!
    $okCustom = $payments->recordPayment($custA, 150000, PaymentMethod::Cash, $customUser);
    expect($okCustom)->not->toBeNull();

    // 2. Dual-role collector + technician (has payments.record_cash, NOT payments.record)
    $dual = User::factory()->create(['is_active' => true]);
    $dual->assignRole([UserRole::Collector->value, UserRole::Technician->value]);
    $dual->assignedAreas()->attach($areaA);

    expect(fn () => $payments->recordPayment($custB, 150000, PaymentMethod::Cash, $dual))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => $payments->recordPayment($custA, 150000, PaymentMethod::Transfer, $dual))
        ->toThrow(InvalidArgumentException::class);

    $okDual = $payments->recordPayment($custA, 150000, PaymentMethod::Cash, $dual);
    expect($okDual)->not->toBeNull();
});
