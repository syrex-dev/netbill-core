<?php

namespace Database\Seeders;

use App\Enums\CustomerStatus;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Router;
use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Seeder simulasi PPPoE secret & pelanggan tanpa secret untuk menguji:
 * - Halaman "Cocokkan Secret" (/admin/match-secrets)
 * - Pencarian & pemilihan secret di Form/Detail Pelanggan
 * - Konversi secret yatim menjadi pelanggan baru
 * - Isolir manual pada secret buatan Winbox (tanpa penanda TantriCell)
 *
 * CATATAN KEAMANAN: Tidak pernah menyimpan atau mensimulasikan password secret.
 */
class SecretSimulationSeeder extends Seeder
{
    public function run(): void
    {
        $areaGriya = Area::query()->firstOrCreate(
            ['name' => 'Perumahan Griya Asri', 'rt' => '01', 'rw' => '05'],
            ['odp' => 'ODP-GA-01']
        );
        $areaKrajan = Area::query()->firstOrCreate(
            ['name' => 'Kampung Krajan', 'rt' => '03', 'rw' => '02'],
            ['odp' => 'ODP-KJ-02']
        );
        $areaMelati = Area::query()->firstOrCreate(
            ['name' => 'Cluster Melati', 'rt' => '04', 'rw' => '06'],
            ['odp' => 'ODP-CM-01']
        );

        $pkg10 = Package::query()->firstOrCreate(
            ['name' => 'Hemat 10 Mbps'],
            ['speed_mbps' => 10, 'price' => 150000, 'pppoe_profile' => 'profile-10m']
        );
        $pkg20 = Package::query()->firstOrCreate(
            ['name' => 'Rumah 20 Mbps'],
            ['speed_mbps' => 20, 'price' => 200000, 'pppoe_profile' => 'profile-20m']
        );
        $pkg50 = Package::query()->firstOrCreate(
            ['name' => 'Keluarga 50 Mbps'],
            ['speed_mbps' => 50, 'price' => 350000, 'pppoe_profile' => 'profile-50m']
        );

        $router = Router::query()->where('is_active', true)->orderBy('id')->first()
            ?? Router::query()->firstOrCreate(
                ['name' => 'MikroTik Utama (Simulasi)'],
                [
                    'host' => '192.168.88.1',
                    'port' => 8729,
                    'use_ssl' => true,
                    'verify_ssl' => true,
                    'username' => 'api-simulasi',
                    'password' => bin2hex(random_bytes(8)),
                    'isolation_profile' => 'isolir',
                    'read_only' => true,
                    'is_active' => true,
                    'last_status' => 'simulated',
                ]
            );

        // 1. Secret simulasi tambahan di router (TANPA kolom password!)
        $simulatedSecrets = [
            [
                'name' => 'rudi_ga',
                'profile' => 'profile-20m',
                'service' => 'pppoe',
                'disabled' => false,
                'comment' => 'Rudi Hartono Jl Mawar',
                'last_logged_out' => now()->subHours(5)->format('Y-m-d H:i:s'),
            ],
            [
                'name' => 'lina_m',
                'profile' => 'profile-10m',
                'service' => 'pppoe',
                'disabled' => false,
                'comment' => 'Bu Lina Marlina samping warung',
                'last_logged_out' => now()->subDays(1)->format('Y-m-d H:i:s'),
            ],
            [
                'name' => 'tono_kj',
                'profile' => 'profile-20m',
                'service' => 'pppoe',
                'disabled' => false,
                'comment' => 'Tono Saputra Krajan RT03',
                'last_logged_out' => now()->subMinutes(42)->format('Y-m-d H:i:s'),
            ],
            [
                'name' => 'agus_cm',
                'profile' => 'profile-50m',
                'service' => 'pppoe',
                'disabled' => false,
                'comment' => 'Agus Salim Blok C5',
                'last_logged_out' => now()->subDays(2)->format('Y-m-d H:i:s'),
            ],
            [
                'name' => 'warung_maju',
                'profile' => 'profile-20m',
                'service' => 'pppoe',
                'disabled' => false,
                'comment' => 'Warung Maju Jaya (belum terdaftar di web)',
                'last_logged_out' => now()->subHours(8)->format('Y-m-d H:i:s'),
            ],
            [
                'name' => 'kos_melati_02',
                'profile' => 'profile-10m',
                'service' => 'pppoe',
                'disabled' => false,
                'comment' => 'Kos Melati Kamar 2',
                'last_logged_out' => now()->subHours(3)->format('Y-m-d H:i:s'),
            ],
            [
                'name' => 'pak_rt_nonaktif',
                'profile' => 'profile-10m',
                'service' => 'pppoe',
                'disabled' => true,
                'comment' => 'Nonaktif sementara dari Winbox',
                'last_logged_out' => now()->subDays(14)->format('Y-m-d H:i:s'),
            ],
            [
                'name' => 'joko_winbox',
                'profile' => 'profile-20m',
                'service' => 'pppoe',
                'disabled' => false,
                'comment' => 'Pasang lama manual Winbox',
                'last_logged_out' => now()->subHours(12)->format('Y-m-d H:i:s'),
            ],
        ];

        // 2. Sesi aktif PPPoE simulasi untuk secret di atas
        $simulatedSessions = [
            ['name' => 'rudi_ga', 'address' => '10.10.0.21', 'uptime' => '5h 12m', 'caller_id' => 'AA:BB:CC:11:22:01', 'service' => 'pppoe'],
            ['name' => 'lina_m', 'address' => '10.10.0.22', 'uptime' => '1d 2h 40m', 'caller_id' => 'AA:BB:CC:11:22:02', 'service' => 'pppoe'],
            ['name' => 'agus_cm', 'address' => '10.10.0.24', 'uptime' => '2d 7h 15m', 'caller_id' => 'AA:BB:CC:11:22:04', 'service' => 'pppoe'],
            ['name' => 'warung_maju', 'address' => '10.10.0.25', 'uptime' => '8h 3m', 'caller_id' => 'AA:BB:CC:11:22:05', 'service' => 'pppoe'],
            ['name' => 'joko_winbox', 'address' => '10.10.0.28', 'uptime' => '12h 18m', 'caller_id' => 'AA:BB:CC:11:22:08', 'service' => 'pppoe'],
        ];

        Setting::setValue(
            'mikrotik.simulated_secrets',
            $simulatedSecrets,
            'mikrotik',
            'Daftar PPPoE secret tambahan untuk simulasi pencocokan & monitoring (tanpa password).'
        );

        Setting::setValue(
            'mikrotik.simulated_sessions',
            $simulatedSessions,
            'mikrotik',
            'Daftar sesi PPPoE aktif tambahan untuk simulasi monitoring.'
        );

        // 3. Pelanggan TANPA secret di web (muncul di saran kecocokan /admin/match-secrets)
        $unlinkedCustomers = [
            [
                'name' => 'Rudi Hartono',
                'phone' => '081288000101',
                'address' => 'Jl. Mawar No. 3, Griya Asri',
                'area_id' => $areaGriya->id,
                'package_id' => $pkg20->id,
                'due_day' => 10,
            ],
            [
                'name' => 'Lina Marlina',
                'phone' => '081288000102',
                'address' => 'Jl. Anggrek No. 21 (samping warung)',
                'area_id' => $areaGriya->id,
                'package_id' => $pkg10->id,
                'due_day' => 15,
            ],
            [
                'name' => 'Tono Saputra',
                'phone' => '081288000103',
                'address' => 'Kp. Krajan RT 03 RW 02',
                'area_id' => $areaKrajan->id,
                'package_id' => $pkg20->id,
                'due_day' => 20,
            ],
            [
                'name' => 'Agus Salim',
                'phone' => '081288000104',
                'address' => 'Cluster Melati Blok C5',
                'area_id' => $areaMelati->id,
                'package_id' => $pkg50->id,
                'due_day' => 5,
            ],
            [
                'name' => 'Wati Susanti',
                'phone' => '081288000105',
                'address' => 'Kp. Krajan Gg. Melati No. 7',
                'area_id' => $areaKrajan->id,
                'package_id' => $pkg10->id,
                'due_day' => 25,
            ],
        ];

        foreach ($unlinkedCustomers as $c) {
            Customer::query()->firstOrCreate(
                ['name' => $c['name'], 'phone' => '62'.substr($c['phone'], 1)],
                [
                    'address' => $c['address'],
                    'area_id' => $c['area_id'],
                    'package_id' => $c['package_id'],
                    'router_id' => $router->id,
                    'pppoe_username' => null,
                    'due_day' => $c['due_day'],
                    'status' => CustomerStatus::Active,
                    'installed_at' => now()->subMonth()->toDateString(),
                    'auto_isolation_enabled' => false,
                ]
            );
        }

        // 4. Satu pelanggan SUDAH terhubung ke secret buatan Winbox (tanpa penanda TantriCell)
        Customer::query()->firstOrCreate(
            ['router_id' => $router->id, 'pppoe_username' => 'joko_winbox'],
            [
                'name' => 'Joko Susilo',
                'phone' => '081288000199',
                'address' => 'Cluster Melati Blok A1',
                'area_id' => $areaMelati->id,
                'package_id' => $pkg20->id,
                'due_day' => 12,
                'status' => CustomerStatus::Active,
                'is_online' => true,
                'last_ip_address' => '10.10.0.28',
                'last_caller_id' => 'AA:BB:CC:11:22:08',
                'last_seen_at' => now(),
                'installed_at' => now()->subMonths(6)->toDateString(),
                'auto_isolation_enabled' => false,
            ]
        );
    }
}
