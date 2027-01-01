<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Terbitkan tagihan bulanan otomatis setiap pagi pukul 06.00 WIB (Asia/Jakarta)
Schedule::command('billing:generate-invoices')->dailyAt('06:00');

// Antrekan pengingat tagihan WhatsApp setiap pagi pukul 08.05 WIB (jendela kirim 08.00-20.00 WIB)
Schedule::command('whatsapp:queue-reminders')->dailyAt('08:05');

// Isolir otomatis pelanggan yang menunggak > 7 hari (bisa diatur) pukul 09.00 WIB
Schedule::command('mikrotik:auto-isolate')->dailyAt('09:00');

// Rekonsiliasi ulang buka isolir bila router sempat mati saat pembayaran diterima
Schedule::command('mikrotik:reconcile-unisolate')->hourly();

// Cek status router & Netwatch AP/ODP tiap 1 menit (alert WA/Telegram terkonfirmasi)
Schedule::command('mikrotik:check-alerts')->everyMinute()->withoutOverlapping();

// Polling monitoring riwayat grafik trafik & sesi pelanggan setiap 5 menit
Schedule::command('mikrotik:poll --prune')->everyFiveMinutes()->withoutOverlapping();

// Polling OLT HSGQ EPON (SNMP read-only, otomatis skip bila belum terdeteksi & diverifikasi)
Schedule::command('olt:poll')->everyFiveMinutes()->withoutOverlapping();

// Watchdog anti silent-stop & ping dead-man-switch eksternal setiap 1 menit
Schedule::command('monitoring:watchdog')->everyMinute()->withoutOverlapping();

// Backup konfigurasi router terenkripsi terjadwal setiap pukul 02.30 WIB
Schedule::command('mikrotik:backup')->dailyAt('02:30');

// Tandai voucher hotspot yang melewati masa aktif sebagai kedaluwarsa
Schedule::command('hotspot:expire-vouchers')->hourly();
