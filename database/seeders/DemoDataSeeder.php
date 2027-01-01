<?php

namespace Database\Seeders;

use App\Enums\CustomerStatus;
use App\Enums\DeviceStatus;
use App\Enums\ExpenseCategory;
use App\Enums\PaymentMethod;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Device;
use App\Models\Expense;
use App\Models\Package;
use App\Models\Router;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $areas = collect([
            ['name' => 'Perumahan Griya Asri', 'rt' => '01', 'rw' => '05', 'odp' => 'ODP-GA-01'],
            ['name' => 'Kampung Krajan', 'rt' => '03', 'rw' => '02', 'odp' => 'ODP-KJ-02'],
            ['name' => 'Cluster Melati', 'rt' => '04', 'rw' => '06', 'odp' => 'ODP-CM-01'],
        ])->map(fn (array $data): Area => Area::query()->firstOrCreate(
            ['name' => $data['name'], 'rt' => $data['rt'], 'rw' => $data['rw']],
            $data
        ));

        $packages = collect([
            ['name' => 'Hemat 10 Mbps', 'speed_mbps' => 10, 'price' => 150000, 'pppoe_profile' => 'profile-10m'],
            ['name' => 'Rumah 20 Mbps', 'speed_mbps' => 20, 'price' => 200000, 'pppoe_profile' => 'profile-20m'],
            ['name' => 'Keluarga 50 Mbps', 'speed_mbps' => 50, 'price' => 350000, 'pppoe_profile' => 'profile-50m'],
        ])->map(fn (array $data): Package => Package::query()->firstOrCreate(
            ['name' => $data['name']],
            $data
        ));

        $router = Router::query()->firstOrCreate(
            ['name' => 'MikroTik Utama (Simulasi)'],
            [
                'host' => '192.168.88.1',
                'port' => 8729,
                'use_ssl' => true,
                'verify_ssl' => true,
                'username' => 'api-simulasi',
                'password' => bin2hex(random_bytes(8)),
                'isolation_profile' => 'isolir',
                'is_active' => true,
                'last_status' => 'simulated',
            ]
        );

        $demoUsers = [
            ['name' => 'Rina Admin', 'email' => 'admin@tantricell.local', 'role' => UserRole::Admin],
            ['name' => 'Budi Kolektor', 'email' => 'kolektor@tantricell.local', 'role' => UserRole::Collector],
            ['name' => 'Dedi Teknisi', 'email' => 'teknisi@tantricell.local', 'role' => UserRole::Technician],
        ];

        $demoPassword = env('DEMO_USER_PASSWORD');
        if (blank($demoPassword)) {
            $demoPassword = bin2hex(random_bytes(8));
        }

        $seededUsers = [];
        foreach ($demoUsers as $item) {
            $user = User::query()->firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => Hash::make((string) $demoPassword),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $user->syncRoles([$item['role']->value]);

            if ($item['role'] === UserRole::Collector) {
                $user->assignedAreas()->sync([$areas[0]->id]);
            }

            $seededUsers[$item['role']->value] = $user;
        }

        $customersData = [
            ['name' => 'Slamet Riyadi', 'phone' => '081234560001', 'address' => 'Jl. Anggrek No. 12', 'area' => 0, 'pkg' => 1, 'due' => 5, 'status' => CustomerStatus::Active, 'pppoe' => 'slamet_ga'],
            ['name' => 'Siti Aminah', 'phone' => '081234560002', 'address' => 'Jl. Anggrek No. 15', 'area' => 0, 'pkg' => 0, 'due' => 10, 'status' => CustomerStatus::Active, 'pppoe' => 'siti_ga'],
            ['name' => 'Ahmad Fauzi', 'phone' => '081234560003', 'address' => 'Jl. Kenanga No. 4', 'area' => 0, 'pkg' => 2, 'due' => 20, 'status' => CustomerStatus::Isolated, 'pppoe' => 'ahmad_ga'],
            ['name' => 'Dewi Lestari', 'phone' => '081234560004', 'address' => 'Gg. Mushola RT 03', 'area' => 1, 'pkg' => 1, 'due' => 15, 'status' => CustomerStatus::Active, 'pppoe' => 'dewi_kj'],
            ['name' => 'Hendra Wijaya', 'phone' => '081234560005', 'address' => 'Jl. Krajan Raya No. 8', 'area' => 1, 'pkg' => 0, 'due' => 25, 'status' => CustomerStatus::Stopped, 'pppoe' => 'hendra_kj'],
            ['name' => 'Nur Hidayah', 'phone' => '081234560006', 'address' => 'Blok B2 No. 7', 'area' => 2, 'pkg' => 2, 'due' => 31, 'status' => CustomerStatus::Active, 'pppoe' => 'nur_cm'],
        ];

        $customers = [];
        foreach ($customersData as $c) {
            $customers[] = Customer::query()->firstOrCreate(
                ['pppoe_username' => $c['pppoe']],
                [
                    'name' => $c['name'],
                    'phone' => $c['phone'],
                    'address' => $c['address'],
                    'area_id' => $areas[$c['area']]->id,
                    'package_id' => $packages[$c['pkg']]->id,
                    'router_id' => $router->id,
                    'due_day' => $c['due'],
                    'status' => $c['status'],
                    'installed_at' => now()->subMonths(3)->toDateString(),
                ]
            );
        }

        // Tagihan & pembayaran contoh (idempotent)
        $billing = app(BillingService::class);
        $payments = app(PaymentService::class);
        $currentPeriod = now()->format('Y-m');
        $prevPeriod = now()->subMonth()->format('Y-m');
        $collector = $seededUsers[UserRole::Collector->value] ?? null;

        if ($collector && $customers[0]->invoices()->where('period', $currentPeriod)->doesntExist()) {
            $billing->createMonthlyInvoiceForPeriod($customers[0], $currentPeriod);
            $payments->recordPayment($customers[0], 200000, PaymentMethod::Cash, $collector);
        }

        if ($customers[1]->invoices()->where('period', $currentPeriod)->doesntExist()) {
            $billing->createMonthlyInvoiceForPeriod($customers[1], $currentPeriod);
        }

        if ($customers[2]->invoices()->where('period', $prevPeriod)->doesntExist()) {
            $billing->createMonthlyInvoiceForPeriod($customers[2], $prevPeriod);
        }

        // Pengeluaran contoh
        if (Expense::query()->doesntExist()) {
            Expense::query()->create([
                'category' => ExpenseCategory::Bandwidth,
                'amount' => 1500000,
                'spent_at' => now()->startOfMonth()->addDays(2)->toDateString(),
                'note' => 'Tagihan bandwidth ISP induk bulan berjalan',
            ]);
            Expense::query()->create([
                'category' => ExpenseCategory::Electricity,
                'amount' => 250000,
                'spent_at' => now()->startOfMonth()->addDays(5)->toDateString(),
                'note' => 'Listrik rak server & OLT',
            ]);
        }

        // Tiket & perangkat contoh
        if (Ticket::query()->doesntExist()) {
            Ticket::query()->create([
                'customer_id' => $customers[3]->id,
                'technician_id' => $seededUsers[UserRole::Technician->value]?->id,
                'category' => 'Lambat / Tidak Stabil',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::InProgress,
                'description' => 'Koneksi sempat putus-putus saat hujan deras.',
            ]);
        }

        Device::query()->firstOrCreate(
            ['serial_number' => 'ZTEG-DEMO-0001'],
            [
                'name' => 'ONT ZTE F609',
                'type' => 'ONT / Modem',
                'brand' => 'ZTE',
                'model' => 'F609',
                'status' => DeviceStatus::Available,
                'purchased_at' => now()->subMonths(2)->toDateString(),
                'price' => 180000,
            ]
        );
    }
}
