<?php

namespace Database\Seeders;

use App\Enums\CollectorDepositStatus;
use App\Enums\CustomerStatus;
use App\Enums\DeviceStatus;
use App\Enums\ExpenseCategory;
use App\Enums\InvoiceStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageType;
use App\Enums\PaymentMethod;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Area;
use App\Models\CollectorDeposit;
use App\Models\Customer;
use App\Models\CustomerTrafficSample;
use App\Models\Device;
use App\Models\DeviceAssignment;
use App\Models\Expense;
use App\Models\HotspotVoucher;
use App\Models\InstallationLead;
use App\Models\Invoice;
use App\Models\Message;
use App\Models\MonitoringHeartbeat;
use App\Models\MonitoringIncident;
use App\Models\Odp;
use App\Models\Package;
use App\Models\PackageChangeRequest;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\Router;
use App\Models\RouterAlert;
use App\Models\RouterTrafficSample;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\User;
use App\Models\VoucherBatch;
use App\Models\VoucherPackage;
use App\Models\VoucherReseller;
use App\Services\Billing\BillingService;
use App\Services\Billing\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class FullSimulationSeeder extends Seeder
{
    /**
     * Seeder simulasi lengkap dan idempotent untuk menguji seluruh fitur TantriCell
     * (Peta ODP & GPS pelanggan, tagihan & EWS, pembayaran, setoran kolektor,
     * tiket, pendaftaran pasang baru, perangkat, voucher hotspot, laporan keuangan,
     * konfirmasi transfer, dan monitoring). Aman dijalankan berulang kali.
     */
    public function run(): void
    {
        // Pastikan prasyarat role, setting, dan template sudah ada
        $this->call([
            RolePermissionSeeder::class,
            SettingSeeder::class,
            MessageTemplateSeeder::class,
        ]);

        // Pastikan mode simulasi tetap aktif
        Setting::setValue('mikrotik.simulation_mode', true, 'mikrotik');

        $demoPassword = env('DEMO_USER_PASSWORD');
        if (blank($demoPassword)) {
            $demoPassword = 'password';
        }

        // 1. Wilayah (Areas)
        $areaDefs = [
            ['name' => 'Perumahan Griya Asri', 'rt' => '01', 'rw' => '05', 'odp' => 'ODP-GA-01'],
            ['name' => 'Kampung Krajan', 'rt' => '03', 'rw' => '02', 'odp' => 'ODP-KJ-02'],
            ['name' => 'Cluster Melati', 'rt' => '04', 'rw' => '06', 'odp' => 'ODP-CM-01'],
            ['name' => 'Komplek Permata', 'rt' => '02', 'rw' => '04', 'odp' => 'ODP-KP-01'],
        ];

        $areas = [];
        foreach ($areaDefs as $def) {
            $areas[] = Area::query()->firstOrCreate(
                ['name' => $def['name'], 'rt' => $def['rt'], 'rw' => $def['rw']],
                $def
            );
        }

        // 2. Paket Internet
        $packageDefs = [
            ['name' => 'Hemat 10 Mbps', 'speed_mbps' => 10, 'price' => 150000, 'pppoe_profile' => 'profile-10m'],
            ['name' => 'Rumah 20 Mbps', 'speed_mbps' => 20, 'price' => 200000, 'pppoe_profile' => 'profile-20m'],
            ['name' => 'Keluarga 50 Mbps', 'speed_mbps' => 50, 'price' => 350000, 'pppoe_profile' => 'profile-50m'],
            ['name' => 'Bisnis 100 Mbps', 'speed_mbps' => 100, 'price' => 550000, 'pppoe_profile' => 'profile-100m'],
        ];

        $packages = [];
        foreach ($packageDefs as $def) {
            $packages[] = Package::query()->firstOrCreate(
                ['name' => $def['name']],
                array_merge($def, ['is_active' => true])
            );
        }

        // 3. Pengguna Multi-Role (Owner, Admin, 2 Kolektor, 2 Teknisi)
        $owner = User::query()->whereHas('roles', fn ($q) => $q->where('name', UserRole::Owner->value))->orderBy('id')->first();
        if (! $owner) {
            $owner = User::query()->firstOrCreate(
                ['email' => 'owner@tantricell.local'],
                [
                    'name' => 'Owner TantriCell',
                    'password' => Hash::make((string) $demoPassword),
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );
            $owner->syncRoles([UserRole::Owner->value]);
        }

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@tantricell.local'],
            [
                'name' => 'Rina Admin',
                'password' => Hash::make((string) $demoPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $admin->syncRoles([UserRole::Admin->value]);

        $collector1 = User::query()->firstOrCreate(
            ['email' => 'kolektor@tantricell.local'],
            [
                'name' => 'Budi Kolektor',
                'password' => Hash::make((string) $demoPassword),
                'is_active' => true,
                'email_verified_at' => now(),
                'commission_type' => 'fixed_per_tx',
                'commission_fixed_amount' => 5000,
                'commission_percent' => 0,
            ]
        );
        $collector1->syncRoles([UserRole::Collector->value]);
        if ((int) $collector1->commission_fixed_amount === 0) {
            $collector1->update([
                'commission_type' => 'fixed_per_tx',
                'commission_fixed_amount' => 5000,
            ]);
        }
        $collector1->assignedAreas()->syncWithoutDetaching([$areas[0]->id, $areas[2]->id]);

        $collector2 = User::query()->firstOrCreate(
            ['email' => 'sari.kolektor@tantricell.local'],
            [
                'name' => 'Sari Kolektor',
                'password' => Hash::make((string) $demoPassword),
                'is_active' => true,
                'email_verified_at' => now(),
                'commission_type' => 'fixed_monthly',
                'commission_fixed_amount' => 150000,
                'commission_percent' => 0,
            ]
        );
        $collector2->syncRoles([UserRole::Collector->value]);
        $collector2->assignedAreas()->syncWithoutDetaching([$areas[1]->id, $areas[3]->id]);

        $tech1 = User::query()->firstOrCreate(
            ['email' => 'teknisi@tantricell.local'],
            [
                'name' => 'Dedi Teknisi',
                'password' => Hash::make((string) $demoPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $tech1->syncRoles([UserRole::Technician->value]);

        $tech2 = User::query()->firstOrCreate(
            ['email' => 'raka.teknisi@tantricell.local'],
            [
                'name' => 'Raka Teknisi',
                'password' => Hash::make((string) $demoPassword),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );
        $tech2->syncRoles([UserRole::Technician->value]);

        // 4. Router Simulasi (SSL default 8729)
        $router = Router::query()->where('is_active', true)->orderBy('id')->first()
            ?? Router::query()->firstOrCreate(
                ['name' => 'MikroTik Utama (Simulasi)'],
                [
                    'host' => '10.77.0.1',
                    'port' => 8729,
                    'use_ssl' => true,
                    'verify_ssl' => true,
                    'username' => 'tantricell-api',
                    'password' => bin2hex(random_bytes(8)),
                    'isolation_profile' => 'isolir',
                    'read_only' => true,
                    'is_active' => true,
                    'last_status' => 'simulated',
                ]
            );

        $router->update([
            'last_status' => $router->last_status ?: 'simulated',
            'last_identity' => 'RB5009-Core',
            'last_routeros_version' => '7.20.7 (long-term)',
            'last_board_name' => 'RB5009UG+S+',
            'last_architecture' => 'arm64',
            'last_uptime' => '14d 6h 22m 11s',
            'last_cpu_load' => 14,
            'last_free_memory' => 765432000,
            'last_total_memory' => 1073741824,
            'last_checked_at' => now(),
        ]);

        // 5. ODP dengan koordinat GPS realistis di sekitar Desa Panyingkiran, Majalengka (-6.8064, 108.1825)
        $odpDefs = [
            ['code' => 'ODP-GA-01', 'name' => 'ODP Panyingkiran Blok Utara', 'area_idx' => 0, 'total_ports' => 8, 'lat' => -6.805150, 'lng' => 108.181450, 'notes' => 'Tiang simpang jalan desa utara'],
            ['code' => 'ODP-GA-02', 'name' => 'ODP Panyingkiran Balai Desa', 'area_idx' => 0, 'total_ports' => 8, 'lat' => -6.806380, 'lng' => 108.182520, 'notes' => 'Depan Balai Desa Panyingkiran'],
            ['code' => 'ODP-KJ-01', 'name' => 'ODP Krajan Mushola', 'area_idx' => 1, 'total_ports' => 8, 'lat' => -6.807450, 'lng' => 108.180980, 'notes' => 'Samping mushola Kampung Krajan'],
            ['code' => 'ODP-KJ-02', 'name' => 'ODP Krajan Raya', 'area_idx' => 1, 'total_ports' => 16, 'lat' => -6.808120, 'lng' => 108.182850, 'notes' => 'Splitter 1:16 jalan poros desa'],
            ['code' => 'ODP-CM-01', 'name' => 'ODP Cluster Melati', 'area_idx' => 2, 'total_ports' => 8, 'lat' => -6.805620, 'lng' => 108.184120, 'notes' => 'Tiang gerbang timur Cluster Melati'],
            ['code' => 'ODP-KP-01', 'name' => 'ODP Komplek Permata', 'area_idx' => 3, 'total_ports' => 8, 'lat' => -6.807650, 'lng' => 108.184680, 'notes' => 'Dekat taman Komplek Permata'],
        ];

        $odps = [];
        foreach ($odpDefs as $def) {
            $odps[$def['code']] = Odp::query()->updateOrCreate(
                ['code' => $def['code']],
                [
                    'name' => $def['name'],
                    'area_id' => $areas[$def['area_idx']]->id,
                    'total_ports' => $def['total_ports'],
                    'latitude' => $def['lat'],
                    'longitude' => $def['lng'],
                    'notes' => $def['notes'],
                    'is_active' => true,
                ]
            );
        }

        // 6. Lengkapi koordinat GPS, ODP, kolektor, & status online pada pelanggan yang sudah ada
        $existingCustomers = Customer::query()->orderBy('id')->get();
        $odpKeys = array_keys($odps);
        $portCounters = array_fill_keys($odpKeys, 1);

        foreach ($existingCustomers as $idx => $cust) {
            $odpCode = $odpKeys[$idx % count($odpKeys)];
            $odp = $odps[$odpCode];
            $angle = ($idx * 47) * (M_PI / 180);
            $dist = 0.00025 + (($idx % 4) * 0.00018);

            $lat = $cust->latitude ?? round((float) $odp->latitude + sin($angle) * $dist, 6);
            $lng = $cust->longitude ?? round((float) $odp->longitude + cos($angle) * $dist, 6);

            $collector = in_array($cust->area_id, [$areas[0]->id, $areas[2]->id], true)
                ? $collector1
                : $collector2;

            $isStopped = $cust->status === CustomerStatus::Stopped;
            $isIso = $cust->status === CustomerStatus::Isolated;

            $cust->update([
                'odp_id' => $cust->odp_id ?? $odp->id,
                'odp_port' => $cust->odp_port ?? $portCounters[$odpCode]++,
                'latitude' => $lat,
                'longitude' => $lng,
                'collector_id' => $cust->collector_id ?? $collector->id,
                'router_id' => $cust->router_id ?? $router->id,
                'is_online' => $isStopped ? false : ($isIso ? ($idx % 2 === 0) : ($idx % 5 !== 0)),
                'last_ip_address' => $cust->last_ip_address ?: ('10.10.0.'.(10 + $idx)),
                'last_caller_id' => $cust->last_caller_id ?: sprintf('A4:2B:8C:%02X:%02X:%02X', 10 + $idx, 20 + ($idx * 3), 30 + $idx),
                'last_seen_at' => $isStopped ? now()->subDays(12) : now()->subMinutes($idx * 3),
            ]);
        }

        // Tambah pelanggan simulasi baru (termasuk variasi due_day & EWS)
        $extraCustomerDefs = [
            ['name' => 'Bagus Prasetyo', 'phone' => '081270001001', 'address' => 'Blok Utara RT 01 RW 02, Panyingkiran', 'area' => 0, 'pkg' => 1, 'odp' => 'ODP-GA-01', 'due' => max(1, (int) now()->day), 'status' => CustomerStatus::Active, 'pppoe' => 'bagus_ga', 'lat' => -6.804780, 'lng' => 108.181890, 'online' => true],
            ['name' => 'Lestari Wulandari', 'phone' => '081270001002', 'address' => 'Cluster Melati Blok C No. 11, Panyingkiran', 'area' => 2, 'pkg' => 2, 'odp' => 'ODP-CM-01', 'due' => max(1, min(28, (int) now()->addDays(2)->day)), 'status' => CustomerStatus::Active, 'pppoe' => 'lestari_cm', 'lat' => -6.805280, 'lng' => 108.184560, 'online' => true],
            ['name' => 'Eko Saputro', 'phone' => '081270001003', 'address' => 'Gg. Krajan Dalam No. 3, Panyingkiran', 'area' => 1, 'pkg' => 0, 'odp' => 'ODP-KJ-01', 'due' => 5, 'status' => CustomerStatus::Active, 'pppoe' => 'eko_kj', 'lat' => -6.807120, 'lng' => 108.181390, 'online' => false],
            ['name' => 'Mega Kurnia', 'phone' => '081270001004', 'address' => 'Komplek Permata B1 No. 5, Panyingkiran', 'area' => 3, 'pkg' => 3, 'odp' => 'ODP-KP-01', 'due' => 15, 'status' => CustomerStatus::Active, 'pppoe' => 'mega_kp', 'lat' => -6.807310, 'lng' => 108.185120, 'online' => true],
            ['name' => 'Yusuf Maulana', 'phone' => '081270001005', 'address' => 'Jl. Balai Desa No. 19, Panyingkiran', 'area' => 0, 'pkg' => 1, 'odp' => 'ODP-GA-02', 'due' => 20, 'status' => CustomerStatus::Isolated, 'pppoe' => 'yusuf_ga', 'lat' => -6.806720, 'lng' => 108.182980, 'online' => false],
            ['name' => 'Nia Rahmawati', 'phone' => '081270001006', 'address' => 'Komplek Permata D4 No. 2, Panyingkiran', 'area' => 3, 'pkg' => 1, 'odp' => 'ODP-KP-01', 'due' => 25, 'status' => CustomerStatus::Active, 'pppoe' => 'nia_kp', 'lat' => -6.808010, 'lng' => 108.184260, 'online' => true],
        ];

        $extraCustomers = [];
        foreach ($extraCustomerDefs as $i => $def) {
            $odp = $odps[$def['odp']];
            $collector = in_array($def['area'], [0, 2], true) ? $collector1 : $collector2;

            $extraCustomers[$def['pppoe']] = Customer::query()->firstOrCreate(
                ['pppoe_username' => $def['pppoe']],
                [
                    'name' => $def['name'],
                    'phone' => $def['phone'],
                    'address' => $def['address'],
                    'area_id' => $areas[$def['area']]->id,
                    'collector_id' => $collector->id,
                    'odp_id' => $odp->id,
                    'odp_port' => $portCounters[$def['odp']]++,
                    'latitude' => $def['lat'],
                    'longitude' => $def['lng'],
                    'package_id' => $packages[$def['pkg']]->id,
                    'router_id' => $router->id,
                    'due_day' => $def['due'],
                    'status' => $def['status'],
                    'is_online' => $def['online'],
                    'last_ip_address' => '10.10.0.'.(50 + $i),
                    'last_caller_id' => sprintf('B8:69:F4:%02X:%02X:%02X', 11 + $i, 40 + $i, 80 + $i),
                    'last_seen_at' => $def['online'] ? now()->subMinutes(2) : now()->subHours(5),
                    'installed_at' => now()->subMonths(4)->toDateString(),
                    'auto_isolation_enabled' => $i % 2 === 0,
                ]
            );
        }

        // 7. Tagihan & Pembayaran bervariasi (Lunas, Sebagian, Telat Kritis, Telat Ringan, JT Hari Ini, H-2, Normal)
        $billing = app(BillingService::class);
        $paymentService = app(PaymentService::class);
        $today = CarbonImmutable::today();
        $curPeriod = $today->format('Y-m');
        $prevPeriod = $today->subMonthNoOverflow()->format('Y-m');

        $ensureInvoice = function (Customer $c, string $period, CarbonImmutable $dueDate) use ($billing): Invoice {
            $existing = Invoice::query()
                ->where('customer_id', $c->id)
                ->where('period', $period)
                ->where('status', '!=', InvoiceStatus::Cancelled->value)
                ->first();

            return $existing ?? $billing->createMonthlyInvoiceForPeriod($c, $period, $dueDate, null);
        };

        // Tagihan bulan lalu lunas (cash lewat kolektor 1 & 2) + bulan ini variasi EWS
        $cBagus = $extraCustomers['bagus_ga'];
        $invBagusToday = $ensureInvoice($cBagus, $curPeriod, $today); // JT hari ini

        $cLestari = $extraCustomers['lestari_cm'];
        $ensureInvoice($cLestari, $curPeriod, $today->addDays(2)); // H-2 segera JT

        $cEko = $extraCustomers['eko_kj'];
        $ensureInvoice($cEko, $curPeriod, $today->subDays(3)); // Telat 3 hari (warning)

        $cMega = $extraCustomers['mega_kp'];
        $invMega = $ensureInvoice($cMega, $curPeriod, $today->subDays(1));
        if ($invMega->paid_amount === 0) {
            $paymentService->recordPayment($cMega, 550000, PaymentMethod::Transfer, $owner, notes: 'TRF-SIM-MEGA01');
        }

        $cYusuf = $extraCustomers['yusuf_ga'];
        $ensureInvoice($cYusuf, $prevPeriod, $today->subDays(12)); // Kritis > 7 hari (isolir)

        $cNia = $extraCustomers['nia_kp'];
        $invNiaPrev = $ensureInvoice($cNia, $prevPeriod, $today->subMonthNoOverflow()->day(25));
        if ($invNiaPrev->paid_amount === 0) {
            $paymentService->recordPayment($cNia, 200000, PaymentMethod::Cash, $collector2);
        }
        $ensureInvoice($cNia, $curPeriod, $today->addDays(10)); // Normal

        // Tambahkan 1 pembayaran sebagian tunai oleh kolektor1
        $invBagusPrev = $ensureInvoice($cBagus, $prevPeriod, $today->subMonthNoOverflow()->day(max(1, (int) $today->day)));
        if ($invBagusPrev->paid_amount === 0) {
            $paymentService->recordPayment($cBagus, 200000, PaymentMethod::Cash, $collector1);
        }
        if ($invBagusToday->paid_amount === 0 && $cBagus->payments()->whereDate('paid_at', $today)->doesntExist()) {
            $paymentService->recordPayment($cBagus, 100000, PaymentMethod::Cash, $collector1); // sebagian
        }

        // 8. Setoran Kolektor (Pending, Approved via app, Approved langsung tanpa HP, Rejected)
        if (CollectorDeposit::query()->doesntExist()) {
            CollectorDeposit::query()->create([
                'collector_id' => $collector1->id,
                'received_by' => $owner->id,
                'recorded_by' => $owner->id,
                'entry_source' => 'admin_direct',
                'amount' => 150000,
                'expected_cash_amount' => 300000,
                'method' => 'cash',
                'status' => CollectorDepositStatus::Approved,
                'deposited_at' => now()->subDays(2),
                'verified_at' => now()->subDays(2),
                'notes' => 'Setoran tunai langsung di rumah owner (simulasi tanpa HP)',
            ]);

            CollectorDeposit::query()->create([
                'collector_id' => $collector1->id,
                'received_by' => null,
                'recorded_by' => $collector1->id,
                'entry_source' => 'collector_app',
                'amount' => 100000,
                'expected_cash_amount' => 150000,
                'method' => 'transfer',
                'status' => CollectorDepositStatus::Pending,
                'deposited_at' => now()->subHours(3),
                'notes' => 'Transfer BCA menunggu cek mutasi owner',
            ]);

            CollectorDeposit::query()->create([
                'collector_id' => $collector2->id,
                'received_by' => $admin->id,
                'recorded_by' => $admin->id,
                'entry_source' => 'admin_direct',
                'amount' => 200000,
                'expected_cash_amount' => 200000,
                'method' => 'cash',
                'status' => CollectorDepositStatus::Approved,
                'deposited_at' => now()->subDay(),
                'verified_at' => now()->subDay(),
                'notes' => 'Setoran lunas wilayah selatan',
            ]);

            CollectorDeposit::query()->create([
                'collector_id' => $collector2->id,
                'received_by' => $owner->id,
                'recorded_by' => $collector2->id,
                'entry_source' => 'collector_app',
                'amount' => 50000,
                'expected_cash_amount' => 50000,
                'method' => 'transfer',
                'status' => CollectorDepositStatus::Rejected,
                'deposited_at' => now()->subDays(4),
                'verified_at' => now()->subDays(4),
                'notes' => 'Uji coba input ulang',
                'reject_reason' => 'Nominal transfer tidak sesuai mutasi rekening',
            ]);
        }

        // 9. Konfirmasi Transfer dari Portal Pelanggan
        if (PaymentConfirmation::query()->doesntExist()) {
            $simProofRel = 'payment-confirmations/simulasi-bukti.png';
            if (! \Illuminate\Support\Facades\Storage::disk('local')->exists($simProofRel)) {
                $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
                \Illuminate\Support\Facades\Storage::disk('local')->put($simProofRel, $pngBytes);
            }

            PaymentConfirmation::query()->create([
                'customer_id' => $cLestari->id,
                'invoice_id' => Invoice::query()->where('customer_id', $cLestari->id)->value('id'),
                'amount' => 350000,
                'sender_name' => 'Lestari Wulandari',
                'bank_name' => 'BCA',
                'proof_path' => $simProofRel,
                'note' => 'Sudah transfer m-Banking pukul 09:15 (simulasi)',
                'status' => 'pending',
            ]);

            PaymentConfirmation::query()->create([
                'customer_id' => $cMega->id,
                'invoice_id' => $invMega->id,
                'amount' => 550000,
                'sender_name' => 'Mega Kurnia',
                'bank_name' => 'BRI',
                'proof_path' => $simProofRel,
                'note' => 'Lunas bulan ini',
                'status' => 'approved',
                'payment_id' => Payment::query()->where('customer_id', $cMega->id)->value('id'),
                'reviewed_by' => $owner->id,
                'reviewed_at' => now()->subHours(6),
            ]);

            PaymentConfirmation::query()->create([
                'customer_id' => $cEko->id,
                'invoice_id' => Invoice::query()->where('customer_id', $cEko->id)->value('id'),
                'amount' => 150000,
                'sender_name' => 'Eko Saputro',
                'bank_name' => 'DANA',
                'proof_path' => $simProofRel,
                'note' => 'Bukti buram',
                'status' => 'rejected',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now()->subDay(),
                'rejection_reason' => 'Foto bukti transfer terpotong dan nominal tidak terbaca.',
            ]);
        }

        // 10. Pengajuan Ganti Paket dari Portal
        if (PackageChangeRequest::query()->count() < 2) {
            PackageChangeRequest::query()->firstOrCreate(
                ['customer_id' => $cEko->id, 'status' => 'pending'],
                [
                    'current_package_id' => $packages[0]->id,
                    'requested_package_id' => $packages[1]->id,
                    'note' => 'Ingin upgrade ke 20 Mbps karena anak sekolah daring.',
                ]
            );
        }

        // 11. Pendaftaran Pasang Baru (Installation Leads) dengan koordinat GPS di Desa Panyingkiran, Majalengka
        $leadDefs = [
            ['name' => 'Taufik Hidayat', 'phone' => '081380002001', 'address' => 'Blok Utara No. 22, Panyingkiran', 'area' => 0, 'pkg' => 1, 'lat' => -6.805480, 'lng' => 108.181980, 'status' => 'new', 'tech' => null, 'sched' => null, 'by' => $collector1->id],
            ['name' => 'Siska Amelia', 'phone' => '081380002002', 'address' => 'Cluster Melati Blok E No. 9, Panyingkiran', 'area' => 2, 'pkg' => 2, 'lat' => -6.805920, 'lng' => 108.184790, 'status' => 'new', 'tech' => null, 'sched' => null, 'by' => $collector1->id],
            ['name' => 'Roni Gunawan', 'phone' => '081380002003', 'address' => 'Gg. Mushola No. 14, Panyingkiran', 'area' => 1, 'pkg' => 0, 'lat' => -6.807780, 'lng' => 108.181460, 'status' => 'scheduled', 'tech' => $tech1->id, 'sched' => now()->setTime(14, 0), 'by' => $collector2->id],
            ['name' => 'Fitri Handayani', 'phone' => '081380002004', 'address' => 'Komplek Permata C3 No. 7, Panyingkiran', 'area' => 3, 'pkg' => 1, 'lat' => -6.807920, 'lng' => 108.185030, 'status' => 'scheduled', 'tech' => $tech2->id, 'sched' => now()->addDay()->setTime(10, 0), 'by' => $collector2->id],
            ['name' => 'Dani Ramdani', 'phone' => '081380002005', 'address' => 'Jl. Balai Desa No. 4, Panyingkiran', 'area' => 0, 'pkg' => 1, 'lat' => -6.806540, 'lng' => 108.182120, 'status' => 'installed', 'tech' => $tech1->id, 'sched' => now()->subDays(3), 'by' => $collector1->id],
        ];

        foreach ($leadDefs as $l) {
            InstallationLead::query()->firstOrCreate(
                ['phone' => '62'.substr($l['phone'], 1)],
                [
                    'name' => $l['name'],
                    'address' => $l['address'],
                    'area_id' => $areas[$l['area']]->id,
                    'package_id' => $packages[$l['pkg']]->id,
                    'latitude' => $l['lat'],
                    'longitude' => $l['lng'],
                    'notes' => 'Data simulasi pendaftaran pasang baru',
                    'status' => $l['status'],
                    'scheduled_at' => $l['sched'],
                    'technician_id' => $l['tech'],
                    'registered_by' => $l['by'],
                    'collector_id' => $l['by'],
                ]
            );
        }

        // 12. Tiket Gangguan (Open urgent/high, In Progress, Resolved)
        if (Ticket::query()->count() < 4) {
            Ticket::query()->create([
                'customer_id' => $cYusuf->id,
                'odp_id' => $odps['ODP-GA-02']->id,
                'router_id' => $router->id,
                'technician_id' => null,
                'category' => 'LOS / Putus Total',
                'priority' => TicketPriority::Urgent,
                'status' => TicketStatus::Open,
                'description' => 'Indikator LOS merah berkedip pada ONT (simulasi tiket terbuka untuk semua teknisi).',
            ]);

            Ticket::query()->create([
                'customer_id' => $cEko->id,
                'odp_id' => $odps['ODP-KJ-01']->id,
                'router_id' => $router->id,
                'technician_id' => $tech1->id,
                'category' => 'Lambat / Tidak Stabil',
                'priority' => TicketPriority::High,
                'status' => TicketStatus::Open,
                'description' => 'Speed drop saat jam sibuk malam hari.',
            ]);

            Ticket::query()->create([
                'customer_id' => $cBagus->id,
                'odp_id' => $odps['ODP-GA-01']->id,
                'router_id' => $router->id,
                'technician_id' => $tech2->id,
                'category' => 'Ganti Kabel Dropcore',
                'priority' => TicketPriority::Medium,
                'status' => TicketStatus::InProgress,
                'description' => 'Kabel terkelupas dekat pohon mangga depan rumah.',
            ]);

            Ticket::query()->create([
                'customer_id' => $cMega->id,
                'odp_id' => $odps['ODP-KP-01']->id,
                'router_id' => $router->id,
                'technician_id' => $tech1->id,
                'category' => 'Konfigurasi WiFi',
                'priority' => TicketPriority::Low,
                'status' => TicketStatus::Resolved,
                'description' => 'Permintaan ganti nama WiFi & password SSID berhasil.',
            ]);
        }

        // 13. Inventaris Perangkat & Peminjaman ke Pelanggan
        $deviceDefs = [
            ['sn' => 'ZTEG-SIM-1001', 'name' => 'ONT ZTE F609 #1', 'type' => 'ONT / Modem', 'brand' => 'ZTE', 'model' => 'F609', 'status' => DeviceStatus::Loaned, 'price' => 180000, 'cust' => $cBagus],
            ['sn' => 'ZTEG-SIM-1002', 'name' => 'ONT ZTE F609 #2', 'type' => 'ONT / Modem', 'brand' => 'ZTE', 'model' => 'F609', 'status' => DeviceStatus::Loaned, 'price' => 180000, 'cust' => $cLestari],
            ['sn' => 'FHTT-SIM-2001', 'name' => 'ONT FiberHome HG6145D2', 'type' => 'ONT / Modem', 'brand' => 'FiberHome', 'model' => 'HG6145D2', 'status' => DeviceStatus::Loaned, 'price' => 275000, 'cust' => $cMega],
            ['sn' => 'FHTT-SIM-2002', 'name' => 'ONT FiberHome Cadangan', 'type' => 'ONT / Modem', 'brand' => 'FiberHome', 'model' => 'HG6145D2', 'status' => DeviceStatus::Available, 'price' => 275000, 'cust' => null],
            ['sn' => 'MK-SIM-3001', 'name' => 'Router MikroTik RB5009', 'type' => 'Router Core', 'brand' => 'MikroTik', 'model' => 'RB5009UG+S+', 'status' => DeviceStatus::Available, 'price' => 3650000, 'cust' => null],
            ['sn' => 'ZTEG-SIM-1009', 'name' => 'ONT ZTE F609 Rusak', 'type' => 'ONT / Modem', 'brand' => 'ZTE', 'model' => 'F609', 'status' => DeviceStatus::Damaged, 'price' => 180000, 'cust' => null],
        ];

        foreach ($deviceDefs as $d) {
            $device = Device::query()->firstOrCreate(
                ['serial_number' => $d['sn']],
                [
                    'name' => $d['name'],
                    'type' => $d['type'],
                    'brand' => $d['brand'],
                    'model' => $d['model'],
                    'status' => $d['status'],
                    'purchased_at' => now()->subMonths(3)->toDateString(),
                    'price' => $d['price'],
                ]
            );

            if ($d['cust'] && DeviceAssignment::query()->where('device_id', $device->id)->whereNull('returned_at')->doesntExist()) {
                DeviceAssignment::query()->create([
                    'device_id' => $device->id,
                    'customer_id' => $d['cust']->id,
                    'assigned_at' => now()->subMonths(2),
                    'assigned_by' => $tech1->id,
                    'note' => 'Dipasang saat aktivasi pelanggan (simulasi)',
                ]);
            }
        }

        // 14. Pengeluaran Operasional (Bulan Ini & Bulan Lalu)
        if (Expense::query()->count() < 5) {
            $expenseDefs = [
                ['cat' => ExpenseCategory::Bandwidth, 'amount' => 1500000, 'date' => now()->subMonthNoOverflow()->startOfMonth()->addDays(2), 'note' => 'Bandwidth ISP induk bulan lalu'],
                ['cat' => ExpenseCategory::Maintenance, 'amount' => 320000, 'date' => now()->startOfMonth()->addDays(3), 'note' => 'Beli patchcord SC-UPC & konektor fast'],
                ['cat' => ExpenseCategory::Equipment, 'amount' => 450000, 'date' => now()->startOfMonth()->addDays(6), 'note' => 'Tambah splitter 1:8 ODP-GA-02'],
                ['cat' => ExpenseCategory::Salary, 'amount' => 750000, 'date' => now()->startOfMonth()->addDays(10), 'note' => 'Insentif teknisi & operasional lapangan'],
                ['cat' => ExpenseCategory::Transport, 'amount' => 125000, 'date' => now()->startOfMonth()->addDays(12), 'note' => 'BBM motor pengecekan jalur RT 01-04'],
            ];
            foreach ($expenseDefs as $e) {
                Expense::query()->create([
                    'category' => $e['cat'],
                    'amount' => $e['amount'],
                    'spent_at' => $e['date']->toDateString(),
                    'note' => $e['note'],
                ]);
            }
        }

        // 15. Hotspot & Voucher (Paket, Reseller, Batch, Voucher)
        $vpDefs = [
            ['name' => 'Voucher 3 Jam', 'mikrotik_profile' => 'vc-3h', 'duration_hours' => 3, 'validity_days' => 1, 'price' => 3000, 'reseller_price' => 2500, 'speed_label' => '5 Mbps'],
            ['name' => 'Voucher 24 Jam', 'mikrotik_profile' => 'vc-24h', 'duration_hours' => 24, 'validity_days' => 3, 'price' => 5000, 'reseller_price' => 4000, 'speed_label' => '5 Mbps'],
            ['name' => 'Voucher 7 Hari', 'mikrotik_profile' => 'vc-7d', 'duration_hours' => 168, 'validity_days' => 10, 'price' => 20000, 'reseller_price' => 17000, 'speed_label' => '10 Mbps'],
        ];
        $voucherPkgs = [];
        foreach ($vpDefs as $vp) {
            $voucherPkgs[] = VoucherPackage::query()->firstOrCreate(
                ['name' => $vp['name']],
                array_merge($vp, ['is_active' => true])
            );
        }

        $reseller1 = VoucherReseller::query()->firstOrCreate(
            ['phone' => '6281590003001'],
            ['name' => 'Warung Barokah', 'address' => 'Jl. Anggrek Depan Pos', 'commission_percent' => 15, 'is_active' => true, 'notes' => 'Agen voucher Blok A']
        );
        $reseller2 = VoucherReseller::query()->firstOrCreate(
            ['phone' => '6281590003002'],
            ['name' => 'Kios Maju Jaya', 'address' => 'Pertigaan Krajan', 'commission_percent' => 10, 'is_active' => true, 'notes' => 'Agen voucher Krajan']
        );

        if (VoucherBatch::query()->doesntExist()) {
            $batches = [
                ['pkg' => $voucherPkgs[1], 'reseller' => $reseller1, 'qty' => 12, 'notes' => 'Batch simulasi Warung Barokah'],
                ['pkg' => $voucherPkgs[2], 'reseller' => $reseller2, 'qty' => 12, 'notes' => 'Batch simulasi Kios Maju Jaya'],
            ];

            $statuses = ['available', 'available', 'available', 'sold', 'sold', 'used', 'used', 'used', 'expired', 'available', 'sold', 'used'];
            foreach ($batches as $bIdx => $bDef) {
                $batch = VoucherBatch::query()->create([
                    'router_id' => $router->id,
                    'voucher_package_id' => $bDef['pkg']->id,
                    'reseller_id' => $bDef['reseller']->id,
                    'quantity' => $bDef['qty'],
                    'unit_price' => $bDef['pkg']->price,
                    'unit_reseller_price' => $bDef['pkg']->reseller_price,
                    'created_by' => $owner->id,
                    'notes' => $bDef['notes'],
                    'synced_to_router' => false,
                ]);

                for ($i = 0; $i < $bDef['qty']; $i++) {
                    $st = $statuses[$i % count($statuses)];
                    $code = strtoupper('TC'.($bIdx + 1).sprintf('%02d', $i + 1).Str::random(3));
                    HotspotVoucher::query()->create([
                        'batch_id' => $batch->id,
                        'router_id' => $router->id,
                        'voucher_package_id' => $bDef['pkg']->id,
                        'reseller_id' => $bDef['reseller']->id,
                        'username' => $code,
                        'password' => $code,
                        'status' => $st,
                        'price' => $bDef['pkg']->price,
                        'reseller_price' => $bDef['pkg']->reseller_price,
                        'sold_at' => in_array($st, ['sold', 'used', 'expired'], true) ? now()->subDays(rand(1, 10)) : null,
                        'used_at' => in_array($st, ['used', 'expired'], true) ? now()->subDays(rand(0, 8)) : null,
                        'expires_at' => $st === 'expired' ? now()->subDays(2) : now()->addDays(7),
                        'router_synced' => false,
                    ]);
                }
            }
        }

        // 16. Monitoring Traffic, Alert, Incident, Heartbeat, & Log WA
        if (RouterTrafficSample::query()->doesntExist()) {
            $rxBase = 120_000_000_000;
            $txBase = 42_000_000_000;
            for ($h = 23; $h >= 0; $h--) {
                $rxDelta = random_int(800_000_000, 3_200_000_000);
                $txDelta = random_int(250_000_000, 1_100_000_000);
                $rxBase += $rxDelta;
                $txBase += $txDelta;
                RouterTrafficSample::query()->create([
                    'router_id' => $router->id,
                    'interface_name' => 'ether1-WAN',
                    'rx_bytes' => $rxBase,
                    'tx_bytes' => $txBase,
                    'rx_delta_bytes' => $rxDelta,
                    'tx_delta_bytes' => $txDelta,
                    'rx_bps' => (int) round(($rxDelta * 8) / 3600),
                    'tx_bps' => (int) round(($txDelta * 8) / 3600),
                    'sampled_at' => now()->subHours($h),
                ]);
            }
        }

        if (CustomerTrafficSample::query()->doesntExist()) {
            foreach (Customer::query()->where('status', '!=', CustomerStatus::Stopped->value)->limit(10)->get() as $c) {
                $rx = random_int(15_000_000_000, 95_000_000_000);
                $tx = random_int(3_000_000_000, 22_000_000_000);
                CustomerTrafficSample::query()->create([
                    'customer_id' => $c->id,
                    'router_id' => $router->id,
                    'rx_bytes' => $rx,
                    'tx_bytes' => $tx,
                    'rx_delta_bytes' => random_int(1_500_000_000, 6_500_000_000),
                    'tx_delta_bytes' => random_int(400_000_000, 1_900_000_000),
                    'sampled_at' => now()->subMinutes(15),
                ]);
            }
        }

        if (RouterAlert::query()->doesntExist()) {
            RouterAlert::query()->create([
                'router_id' => $router->id,
                'type' => 'cpu_high',
                'severity' => 'warning',
                'message' => 'CPU RB5009 sempat mencapai 82% selama 5 menit (simulasi).',
                'affected_count' => 0,
                'channel' => 'telegram',
                'notified' => true,
                'created_at' => now()->subHours(18),
            ]);
            RouterAlert::query()->create([
                'router_id' => $router->id,
                'type' => 'odp_cluster_down',
                'severity' => 'critical',
                'message' => 'Dugaan gangguan jalur ODP-GA-02: 3 pelanggan terputus bersamaan (simulasi).',
                'affected_count' => 3,
                'channel' => 'telegram',
                'notified' => true,
                'created_at' => now()->subDays(2),
            ]);
        }

        MonitoringIncident::query()->firstOrCreate(
            ['incident_key' => 'sim:odp:ODP-GA-02:resolved'],
            [
                'category' => 'odp_cluster_down',
                'severity' => 'warning',
                'status' => 'resolved',
                'router_id' => $router->id,
                'odp_id' => $odps['ODP-GA-02']->id,
                'area_id' => $areas[0]->id,
                'location_label' => 'ODP-GA-02 (Griya Asri Blok B)',
                'affected_count' => 3,
                'affected_customers' => ['Yusuf Maulana', 'Slamet Riyadi', 'Siti Aminah'],
                'suspected_cause' => 'Dugaan: kabel distribusi tertekuk di tiang blok B.',
                'consecutive_hits' => 3,
                'consecutive_ok' => 2,
                'first_seen_at' => now()->subDays(2)->subMinutes(45),
                'opened_at' => now()->subDays(2)->subMinutes(40),
                'last_seen_at' => now()->subDays(2)->subMinutes(10),
                'recovered_at' => now()->subDays(2),
                'duration_seconds' => 2400,
                'last_notified_at' => now()->subDays(2)->subMinutes(40),
                'recovery_notified_at' => now()->subDays(2),
            ]
        );

        MonitoringHeartbeat::touchKey('mikrotik_alerts', 'ok', 'Simulasi monitoring aktif');
        MonitoringHeartbeat::touchKey('mikrotik_poll', 'ok', 'Simulasi polling trafik normal');
        MonitoringHeartbeat::touchKey('billing_generate', 'ok', 'Penagihan otomatis terakhir berjalan normal');

        if (Message::query()->count() < 4) {
            Message::query()->create([
                'customer_id' => $cBagus->id,
                'type' => MessageType::InvoiceCreated,
                'phone' => $cBagus->phone,
                'body' => "Halo {$cBagus->name}, tagihan bulan ini sebesar Rp 200.000 telah terbit (simulasi).",
                'status' => MessageStatus::Read,
                'sent_at' => now()->subDays(2),
            ]);
            Message::query()->create([
                'customer_id' => $cEko->id,
                'type' => MessageType::ReminderHPlus3,
                'phone' => $cEko->phone,
                'body' => "Pengingat: tagihan {$cEko->name} telah melewati jatuh tempo 3 hari (simulasi).",
                'status' => MessageStatus::Delivered,
                'sent_at' => now()->subDay(),
            ]);
            Message::query()->create([
                'customer_id' => $cYusuf->id,
                'type' => MessageType::Isolated,
                'phone' => $cYusuf->phone,
                'body' => "Pemberitahuan simulasi: layanan {$cYusuf->name} terisolir karena tunggakan.",
                'status' => MessageStatus::Queued,
            ]);
            Message::query()->create([
                'customer_id' => $cNia->id,
                'type' => MessageType::PaymentReceived,
                'phone' => $cNia->phone,
                'body' => "Terima kasih, pembayaran Rp 200.000 dari {$cNia->name} telah diterima (simulasi).",
                'status' => MessageStatus::Sent,
                'sent_at' => now()->subHours(5),
            ]);
        }

        // Jalankan juga seeder secret simulasi bila tersedia agar halaman Cocokkan Secret terisi
        if (class_exists(SecretSimulationSeeder::class)) {
            $this->call([SecretSimulationSeeder::class]);
        }
    }
}
