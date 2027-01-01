<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [
                'key' => 'business.name',
                'value' => 'TantriCell',
                'group' => 'business',
                'description' => 'Nama usaha RT RW Net yang tampil di panel dan kwitansi.',
            ],
            [
                'key' => 'billing.issue_days_before_due',
                'value' => 7,
                'group' => 'billing',
                'description' => 'Jumlah hari sebelum jatuh tempo untuk menerbitkan tagihan otomatis.',
            ],
            [
                'key' => 'billing.isolation_grace_days',
                'value' => 7,
                'group' => 'billing',
                'description' => 'Jumlah hari tunggakan sebelum pelanggan diisolir otomatis.',
            ],
            [
                'key' => 'billing.mode',
                'value' => 'postpaid',
                'group' => 'billing',
                'description' => 'Sistem penagihan: postpaid (pascabayar) atau prepaid (prabayar), dapat dipilih oleh Owner.',
            ],
            [
                'key' => 'billing.prorata_enabled',
                'value' => true,
                'group' => 'billing',
                'description' => 'Hitung prorata otomatis pada tagihan pertama pelanggan yang dipasang di tengah bulan.',
            ],
            [
                'key' => 'billing.installation_fee',
                'value' => 0,
                'group' => 'billing',
                'description' => 'Biaya pemasangan baru yang ditagihkan sekali pada tagihan pertama pelanggan.',
            ],
            [
                'key' => 'billing.bank_accounts',
                'value' => '',
                'group' => 'billing',
                'description' => 'Daftar rekening bank usaha untuk transfer manual (tanpa payment gateway).',
            ],
            [
                'key' => 'billing.door_to_door_note',
                'value' => 'Pembayaran dapat dilakukan melalui tim penagihan (kolektor) langsung ke rumah atau transfer manual ke rekening resmi usaha.',
                'group' => 'billing',
                'description' => 'Informasi penagihan door-to-door yang tampil di halaman tagihan dan portal pelanggan.',
            ],
            [
                'key' => 'whatsapp.send_start_hour',
                'value' => '08:00',
                'group' => 'whatsapp',
                'description' => 'Jam mulai pengiriman pesan WhatsApp otomatis.',
            ],
            [
                'key' => 'whatsapp.send_end_hour',
                'value' => '20:00',
                'group' => 'whatsapp',
                'description' => 'Jam berakhir pengiriman pesan WhatsApp otomatis.',
            ],
            [
                'key' => 'whatsapp.delay_min_seconds',
                'value' => 8,
                'group' => 'whatsapp',
                'description' => 'Jeda acak minimal antar pesan WhatsApp (detik).',
            ],
            [
                'key' => 'whatsapp.delay_max_seconds',
                'value' => 20,
                'group' => 'whatsapp',
                'description' => 'Jeda acak maksimal antar pesan WhatsApp (detik).',
            ],
            [
                'key' => 'whatsapp.daily_limit',
                'value' => 200,
                'group' => 'whatsapp',
                'description' => 'Batas maksimal pengiriman pesan WhatsApp per hari.',
            ],
            [
                'key' => 'mikrotik.simulation_mode',
                'value' => (bool) env('MIKROTIK_SIMULATION_MODE', true),
                'group' => 'mikrotik',
                'description' => 'Mode simulasi MikroTik (aktif secara default agar tidak mengubah router asli).',
            ],
            [
                'key' => 'monitoring.owner_whatsapp',
                'value' => '',
                'group' => 'monitoring',
                'description' => 'Nomor WhatsApp pemilik penerima peringatan router offline / putus massal.',
            ],
            [
                'key' => 'monitoring.telegram_chat_id',
                'value' => '',
                'group' => 'monitoring',
                'description' => 'Chat ID Telegram penerima peringatan (token bot disimpan di .env: TELEGRAM_BOT_TOKEN).',
            ],
            [
                'key' => 'monitoring.alert_cooldown_minutes',
                'value' => 30,
                'group' => 'monitoring',
                'description' => 'Jeda minimal (menit) sebelum peringatan sejenis dikirim ulang.',
            ],
            [
                'key' => 'monitoring.mass_disconnect_threshold',
                'value' => 5,
                'group' => 'monitoring',
                'description' => 'Jumlah minimal pelanggan putus bersamaan dalam satu siklus untuk memicu peringatan.',
            ],
            [
                'key' => 'monitoring.backup_retention_days',
                'value' => 30,
                'group' => 'monitoring',
                'description' => 'Lama penyimpanan backup konfigurasi router terenkripsi (hari).',
            ],
        ];

        foreach ($defaults as $item) {
            Setting::query()->firstOrCreate(
                ['key' => $item['key']],
                [
                    'value' => $item['value'],
                    'group' => $item['group'],
                    'description' => $item['description'],
                ]
            );
        }
    }
}
