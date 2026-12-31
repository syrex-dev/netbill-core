<?php

namespace Database\Seeders;

use App\Enums\MessageType;
use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

class MessageTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'type' => MessageType::InvoiceCreated,
                'name' => 'Tagihan Baru Terbit',
                'body' => "Halo {nama},\n\nTagihan internet periode {periode} sebesar {total} telah terbit dengan jatuh tempo {jatuh_tempo}.\n\nDetail tagihan: {link_tagihan}\n\nTerima kasih.",
            ],
            [
                'type' => MessageType::ReminderHMinus3,
                'name' => 'Pengingat H-3 Jatuh Tempo',
                'body' => "Halo {nama},\n\nMengingatkan tagihan internet periode {periode} sebesar {total} akan jatuh tempo pada {jatuh_tempo} (3 hari lagi).\n\nDetail tagihan: {link_tagihan}\n\nTerima kasih.",
            ],
            [
                'type' => MessageType::ReminderDue,
                'name' => 'Pengingat Hari H Jatuh Tempo',
                'body' => "Halo {nama},\n\nHari ini ({jatuh_tempo}) adalah jatuh tempo tagihan internet periode {periode} sebesar {total}.\n\nMohon segera melakukan pembayaran. Detail: {link_tagihan}\n\nTerima kasih.",
            ],
            [
                'type' => MessageType::ReminderHPlus3,
                'name' => 'Pengingat H+3 Menunggak',
                'body' => "Halo {nama},\n\nTagihan internet periode {periode} sebesar {total} telah melewati jatuh tempo ({jatuh_tempo}).\n\nMohon segera melunasi agar layanan tidak terisolir. Detail: {link_tagihan}\n\nTerima kasih.",
            ],
            [
                'type' => MessageType::PaymentReceived,
                'name' => 'Konfirmasi Pembayaran Diterima',
                'body' => "Halo {nama},\n\nTerima kasih! Pembayaran sebesar {total} untuk periode {periode} telah kami terima.\n\nDetail tagihan: {link_tagihan}",
            ],
            [
                'type' => MessageType::Isolated,
                'name' => 'Pemberitahuan Isolir Layanan',
                'body' => "Halo {nama},\n\nLayanan internet Anda sementara diisolir karena tagihan periode {periode} sebesar {total} (jatuh tempo {jatuh_tempo}) belum lunas.\n\nLayanan akan aktif kembali setelah pelunasan. Detail: {link_tagihan}",
            ],
            [
                'type' => MessageType::Broadcast,
                'name' => 'Pengumuman Umum',
                'body' => "Halo {nama},\n\nInformasi penting dari layanan WiFi kami:\n(tulis isi pengumuman di sini)\n\nTerima kasih.",
            ],
        ];

        foreach ($templates as $item) {
            MessageTemplate::query()->firstOrCreate(
                ['type' => $item['type']->value],
                [
                    'name' => $item['name'],
                    'body' => $item['body'],
                    'is_active' => true,
                ]
            );
        }
    }
}
