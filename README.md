# Sistem Manajemen RT RW Net — TantriCell

Aplikasi web untuk mengelola pelanggan, tagihan bulanan, pembayaran & kwitansi PDF, penagihan WhatsApp (WAHA), operasional lapangan (tiket & inventaris), keuangan/laporan, serta integrasi PPPoE MikroTik.

Dibangun mengacu penuh pada [prd.md](prd.md).

## Tech Stack

- **Backend:** Laravel 13, PHP 8.5 (kompatibel 8.4+ untuk `activitylog` v5 & `pest` v5)
- **Panel Admin:** Filament 5 (Livewire 4, Tailwind CSS 4, mode gelap, responsif HP)
- **Database:** PostgreSQL 18 (partial unique index, row locking, transaksi atomik)
- **Antrean & Jadwal:** Laravel Queue (`database` driver) & Scheduler
- **Hak Akses & Audit:** `spatie/laravel-permission` v8 & `spatie/laravel-activitylog` v5
- **Impor/Ekspor Excel & CSV:** `openspout/openspout` v4 (streaming hemat memori)
- **PDF Kwitansi & Laporan:** `barryvdh/laravel-dompdf` v3
- **WhatsApp Gateway:** `WhatsAppGateway` interface → `WahaWhatsAppGateway` (Docker) & `FakeWhatsAppGateway`
- **MikroTik RouterOS:** `RouterGateway` interface → `MikroTikRouterGateway` (`evilfreelancer/routeros-api-php`) & `FakeRouterGateway` (mode simulasi aktif default)
- **Pengujian:** Pest 5

## Peran & Hak Akses

| Modul | Owner | Admin | Kolektor | Teknisi |
|---|---|---|---|---|
| Pelanggan | Penuh | Penuh | Lihat (wilayahnya) | Lihat |
| Tagihan | Penuh | Penuh | Lihat (wilayahnya) | Tidak |
| Pembayaran | Penuh | Catat | Catat tunai | Tidak |
| WhatsApp | Penuh | Kirim & template | Kirim tagihan | Tidak |
| Tiket & perangkat | Penuh | Penuh | Tidak | Penuh |
| Keuangan & laporan | Penuh | Tunggakan saja | Setoran sendiri | Tidak |
| Pengaturan & pengguna | Penuh | Tidak | Tidak | Tidak |

Pembatalan (`void`) pembayaran hanya dapat dilakukan oleh **Owner**. Pelanggan dan pembayaran tidak pernah dihapus permanen.

## Setup Lokal (Windows)

Environment pengembangan yang dipakai:
- **Web & PHP:** Laravel Herd (`http://tantricell.test`, PHP 8.5)
- **Database:** PostgreSQL 18.2 di Laragon (`127.0.0.1:5432`)
- **Docker (WAHA):** WSL Ubuntu (`docker compose -f docker-compose.waha.yml up -d`)

Langkah cepat:

```powershell
# 1. Salin environment dan isi kredensial database / OWNER_PASSWORD
Copy-Item .env.example .env

# 2. Pasang dependensi & buat key aplikasi
composer install
php artisan key:generate

# 3. Jalankan migrasi & seeder awal
php artisan migrate --seed

# 4. (Opsional) Isi data contoh untuk pengembangan lokal
php artisan db:seed --class=DemoDataSeeder

# 5. Jalankan queue worker (untuk impor pelanggan & antrean WhatsApp)
php artisan queue:work
```

Akses panel di `http://tantricell.test` (login memakai `OWNER_EMAIL` dan `OWNER_PASSWORD` dari `.env`).

## Perintah Artisan Penting

| Perintah | Jadwal Default | Fungsi |
|---|---|---|
| `php artisan billing:generate-invoices` | Harian `06:00` WIB | Terbitkan tagihan bulanan otomatis H-7 tanpa duplikat |
| `php artisan whatsapp:queue-reminders` | Harian `08:05` WIB | Antrekan pengingat tagihan baru, H-3, hari H, H+3 |
| `php artisan mikrotik:auto-isolate` | Harian `09:00` WIB | Isolir otomatis pelanggan menunggak > 7 hari |
| `php artisan queue:work` | Supervisor / terus-menerus | Memproses impor pelanggan & pengiriman WA |

## Menjalankan Pengujian

Pastikan database `tantricell_test` tersedia di PostgreSQL, lalu jalankan:

```powershell
php vendor\bin\pest
```

## Deploy Produksi & Backup

Lihat panduan lengkap deploy Ubuntu VPS (Nginx, Supervisor, Cron, SSL, WAHA Docker loopback, backup harian 14 hari & pemulihan) di [docs/DEPLOY.md](docs/DEPLOY.md).
