# PRD: Sistem Manajemen RT RW Net

Versi 1.0 | 31 Desember 2026

## 0. Instruksi untuk AI Agent (Antigravity)

- Perlakukan dokumen ini sebagai sumber kebenaran. Bila ada yang ambigu atau bertentangan, tanyakan dulu.
- Sebelum menulis kode, buat rencana implementasi, skema database final, dan daftar tugas. Tunggu persetujuan.
- Kerjakan satu fase per giliran (bagian 11). Setelah tiap fase: jalankan migrasi dan test, verifikasi di browser, laporkan hasil, lalu berhenti.
- Cek dokumentasi resmi untuk versi paket yang kompatibel. Jangan menebak API.
- Kredensial hanya di `.env`. Sediakan `.env.example`.
- Antarmuka, pesan error, dan dokumentasi dalam Bahasa Indonesia. Nama tabel, kolom, dan kode dalam Bahasa Inggris.

## 1. Latar belakang dan tujuan

Pemilik usaha WiFi RT RW Net membutuhkan satu web untuk mengelola pelanggan, tagihan, pembayaran, pesan WhatsApp, dan operasional lapangan.

Tujuan:

1. Data seluruh pelanggan tersimpan rapi di satu tempat.
2. Tagihan bulanan terbit otomatis tanpa duplikat.
3. Penagihan terkirim lewat WhatsApp dari web.
4. Pemilik bisa melihat pemasukan, tunggakan, dan laba kapan saja.

Di luar cakupan versi 1: aplikasi mobile native, payment gateway, voucher hotspot, multi-usaha (SaaS).

## 2. Asumsi

- Satu usaha, satu nomor WhatsApp.
- Pelanggan memakai PPPoE di router MikroTik.
- Pelanggan ditagih bulanan dengan tanggal jatuh tempo masing-masing.
- Skala awal sampai 1.000 pelanggan.

## 3. Tech stack

| Bagian | Pilihan |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Panel admin | Filament 5 (Livewire 4, Tailwind) |
| Database | PostgreSQL |
| Antrean dan jadwal | Laravel Queue (driver database), Scheduler |
| Hak akses | spatie/laravel-permission |
| Log aktivitas | spatie/laravel-activitylog |
| Impor/ekspor | maatwebsite/excel atau OpenSpout |
| PDF | barryvdh/laravel-dompdf |
| WhatsApp | WAHA (self-hosted, Docker) |
| MikroTik | Library PHP untuk RouterOS API |
| Test | Pest |
| Server | Ubuntu VPS, Nginx, Supervisor |

Integrasi WhatsApp dan MikroTik wajib berada di balik interface (`WhatsAppGateway`, `RouterGateway`), lengkap dengan implementasi palsu untuk test.

## 4. Peran dan hak akses

| Modul | Owner | Admin | Kolektor | Teknisi |
|---|---|---|---|---|
| Pelanggan | Penuh | Penuh | Lihat (wilayahnya) | Lihat |
| Tagihan | Penuh | Penuh | Lihat (wilayahnya) | Tidak |
| Pembayaran | Penuh | Catat | Catat tunai | Tidak |
| WhatsApp | Penuh | Kirim dan template | Kirim tagihan | Tidak |
| Tiket dan perangkat | Penuh | Penuh | Tidak | Penuh |
| Keuangan dan laporan | Penuh | Tunggakan saja | Setoran sendiri | Tidak |
| Pengaturan dan pengguna | Penuh | Tidak | Tidak | Tidak |

Pembatalan pembayaran hanya boleh dilakukan Owner.

## 5. Kebutuhan fungsional

### 5.1 Dashboard

- Jumlah pelanggan aktif, isolir, dan berhenti.
- Pemasukan bulan ini, total tunggakan, jatuh tempo hari ini.
- Grafik pemasukan 12 bulan.
- Status koneksi WhatsApp dan router.

### 5.2 Pelanggan

- Input manual, edit, cari, filter, dan aksi massal.
- Kode pelanggan otomatis. Nomor WA dinormalisasi ke format 62.
- Status: aktif, isolir, berhenti. Pelanggan tidak dihapus permanen.
- Halaman detail berisi riwayat tagihan, pembayaran, pesan, dan tiket.

### 5.3 Impor dan ekspor

- Unduh template .xlsx dan .csv.
- Alur: unggah, pemetaan kolom, pratinjau, konfirmasi, proses lewat antrean.
- Kolom wajib: nama, nomor_wa, alamat, paket, tanggal_jatuh_tempo.
- Kolom opsional: rt, rw, wilayah, tanggal_pasang, username_pppoe, catatan.
- Duplikat dideteksi dari username PPPoE atau gabungan nomor WA dan nama. Pilihan: lewati atau perbarui.
- Nomor WA yang sama pada nama berbeda hanya diberi peringatan.
- Ringkasan hasil dan unduhan baris gagal beserta alasannya.
- Ekspor pelanggan, tagihan, dan pembayaran ke Excel.

### 5.4 Paket dan wilayah

CRUD paket (nama, kecepatan, harga, profil PPPoE) dan wilayah/ODP.

### 5.5 Tagihan

- Terbit otomatis 7 hari sebelum jatuh tempo, ditambah tombol buat manual.
- Berisi item: biaya paket, prorata, biaya pasang, diskon, biaya lain.
- Status: belum bayar, sebagian, lunas, batal. "Menunggak" dihitung dari jatuh tempo.
- Halaman publik tagihan lewat token acak, tanpa login.

### 5.6 Pembayaran

- Metode tunai atau transfer, dengan unggah bukti.
- Mendukung cicilan dan bayar beberapa bulan sekaligus.
- Kwitansi PDF bernomor urut.
- Tidak bisa dihapus, hanya dibatalkan dengan alasan.

### 5.7 WhatsApp

- Halaman koneksi: scan QR, status, putuskan, sambungkan ulang.
- Template dengan variabel `{nama}`, `{periode}`, `{total}`, `{jatuh_tempo}`, `{link_tagihan}`.
- Jenis: tagihan baru, H-3, hari H, H+3, pembayaran diterima, isolir, pengumuman.
- Kirim manual, massal (dengan pratinjau), atau otomatis.
- Status pesan diperbarui lewat webhook: antre, terkirim, sampai, dibaca, gagal.
- Pelanggan bisa berhenti menerima pengumuman.

### 5.8 Operasional

- Tiket gangguan: pelanggan, kategori, prioritas, teknisi, status, foto.
- Inventaris perangkat dan peminjaman ke pelanggan.
- Pengeluaran per kategori dan laporan laba rugi bulanan.
- Laporan tunggakan, pemasukan per wilayah dan paket, setoran kolektor. Ekspor Excel dan PDF.

### 5.9 MikroTik

- Kredensial router disimpan terenkripsi, ada tombol uji koneksi.
- Isolir dan buka isolir PPPoE, otomatis atau manual.
- Mode simulasi aktif secara default.
- Pengecualian isolir per pelanggan dan log setiap perintah.

## 6. Aturan bisnis

1. Satu tagihan bulanan aktif per pelanggan per periode (partial unique index, mengabaikan status batal).
2. Jatuh tempo tanggal 29 sampai 31 memakai hari terakhir bulan bila tanggalnya tidak ada.
3. Prorata = harga paket x hari aktif / jumlah hari bulan tersebut, dibulatkan ke rupiah.
4. Pembayaran dialokasikan ke tagihan tertua lebih dulu. Kelebihan menjadi saldo pelanggan.
5. Isolir dilakukan bila tagihan menunggak lebih dari 7 hari (bisa diatur).
6. Isolir dibuka otomatis setelah semua tagihan menunggak lunas.
7. Pelanggan berhenti tidak dibuatkan tagihan baru. Tunggakannya tetap tercatat.
8. Pengingat otomatis tidak terkirim dua kali untuk tagihan dan jenis yang sama, dan batal bila sudah lunas.
9. Pengiriman pesan memakai jeda acak 8 sampai 20 detik, jam 08.00 sampai 20.00, dengan batas harian yang bisa diatur.
10. Uang disimpan sebagai integer rupiah. Zona waktu Asia/Jakarta.

## 7. Model data awal

| Tabel | Kolom utama |
|---|---|
| users | name, email, password |
| areas | name, rt, rw, odp |
| packages | name, speed_mbps, price, pppoe_profile |
| routers | name, host, port, username, password (terenkripsi) |
| customers | code, name, phone, address, area_id, package_id, router_id, pppoe_username, due_day, status, installed_at, isolation_exempt, broadcast_opt_out |
| invoices | number, customer_id, type, period, due_date, total, paid_amount, status, public_token |
| invoice_items | invoice_id, description, amount |
| payments | receipt_number, customer_id, amount, method, proof_path, received_by, paid_at, voided_at, void_reason |
| payment_allocations | payment_id, invoice_id, amount |
| message_templates | type, body, is_active |
| messages | customer_id, invoice_id, type, phone, body, status, gateway_id, scheduled_at, sent_at, error |
| tickets | customer_id, technician_id, category, priority, status, description |
| devices | type, serial_number, status, customer_id |
| expenses | category, amount, spent_at, note |
| import_batches | file_name, total, success, failed, user_id |
| router_logs | customer_id, action, simulated, result |
| settings | key, value |

Relasi kolektor dengan wilayah memakai tabel pivot `area_user`.

## 8. Kebutuhan non-fungsional

- Daftar pelanggan dan tagihan terbuka di bawah 2 detik untuk 1.000 pelanggan.
- Responsif di HP dan mendukung mode gelap.
- Rate limit login, Policy di setiap resource, CSRF aktif.
- Webhook diverifikasi dengan secret. WAHA tidak terbuka ke publik.
- Nomor kwitansi dan alokasi pembayaran diproses dalam transaksi database dengan penguncian baris.
- Backup database harian, disimpan 14 hari, dengan panduan pemulihan.

## 9. Alur utama

1. **Pelanggan baru:** input atau impor, tagihan pertama (prorata dan biaya pasang), pesan tagihan.
2. **Penagihan:** scheduler menerbitkan tagihan, antrean mengirim WA, pengingat menyusul bila belum lunas.
3. **Pembayaran:** catat, alokasikan, terbitkan kwitansi, kirim konfirmasi, buka isolir bila perlu.
4. **Gangguan:** buat tiket, tugaskan teknisi, selesaikan, tutup.

## 10. Kriteria penerimaan

- Impor 500 baris selesai tanpa timeout, baris salah dilaporkan.
- Pembuatan tagihan dijalankan dua kali tidak menghasilkan duplikat.
- Scan QR berhasil dan pesan uji terkirim.
- Pembayaran sebagian, lunas, lebih bayar, dan pembatalan menghasilkan saldo yang benar.
- Kolektor tidak bisa melihat data di luar wilayahnya.
- Mode simulasi tidak mengubah apa pun di router.
- Semua test Pest lulus.

## 11. Fase pengerjaan

1. Setup proyek, autentikasi, peran, paket, wilayah, pelanggan.
2. Impor dan ekspor.
3. Tagihan, pembayaran, kwitansi.
4. WhatsApp: koneksi, template, antrean, pengingat.
5. Dashboard, pengeluaran, laporan.
6. Tiket dan inventaris.
7. MikroTik.
8. Pengamanan, pengujian akhir, seeder, README, panduan deploy.

## 12. Roadmap lanjutan: Integrasi MikroTik & Fitur Ekspansi (Versi 2)

> **Status:** Jawaban teknis diterima (31 Desember 2026). Menunggu penyelesaian prasyarat audit **AUD-01 s/d AUD-06 & AUD-08** sebelum memulai **Fase 9**.
>
> **Spesifikasi pengguna:**
> - **Router:** MikroTik **RB5009UG+S+** (arm64), **RouterOS v7.20.7 (long-term)**
> - **Layanan:** **PPPoE dan Hotspot** (Fase 13 termasuk dalam cakupan)
> - **Hosting produksi:** **VPS** (wajib VPN **WireGuard** antara VPS dan RB5009)
> - **IP publik router:** **Statis**
> - **OLT / ONT:** OLT merek **HSGQ**, ONT campur
> - **Payment gateway:** **TIDAK DIGUNAKAN** (keputusan pemilik 31 Desember 2026). Penagihan utama dilakukan oleh **tim penagihan door-to-door (kolektor tunai)**, ditambah opsi **transfer bank manual** dengan unggah bukti transfer yang diverifikasi Admin/Owner (tanpa gateway pihak ketiga).
> - **Usulan tambahan:** ditunda (belum dipilih)

### 12.1 Aturan keamanan router (wajib)

- Koneksi melalui **RouterOS API** (utamakan **API-SSL port 8729** dengan sertifikat). Port API, Winbox, dan SSH **tidak boleh** terbuka ke internet publik. Bila aplikasi berjalan di VPS, koneksi wajib melalui VPN (**WireGuard** untuk RouterOS v7, atau **L2TP+IPsec / SSTP / OpenVPN** untuk RouterOS v6).
- Gunakan **user API khusus** dengan hak minimal dan batasan `address` (bukan user `admin` / `full`).
- Mulai dengan **mode baca saja** (`read_only = true` default per router). Perintah tulis ke router baru diaktifkan setelah persetujuan eksplisit pemilik.
- **Mode Simulasi** tetap default (`true`). Sebelum perubahan pertama di router asli, sediakan panduan backup biner (`.backup`) dan export konfigurasi (`.rsc`).
- Jangan pernah mengubah atau menghapus secret, user, atau konfigurasi yang **tidak dikelola aplikasi** (gunakan penanda komentar/mapping eksplisit).
- Semua aksi massal wajib menampilkan **pratinjau** dan setiap perintah dicatat di `router_logs`.
- Bila router offline/timeout, pencatatan pembayaran dan fitur lain **tetap berjalan cepat**; perintah router masuk **antrean** dengan retry otomatis.

### 12.2 Koeksistensi dengan Winbox

- Aplikasi terhubung langsung ke RouterOS API, bukan ke Winbox.
- Perubahan dari web harus terlihat di Winbox, dan perubahan dari Winbox harus terdeteksi web saat sinkronisasi.
- Sediakan tombol **Salin Alamat Router** untuk ditempel di Winbox pada halaman detail/daftar router.

### 12.3 Fase lanjutan (satu fase per giliran)

- **Fase 9 — Koneksi & baca data (read-only):** panduan sambung router, uji koneksi dengan pesan error Bahasa Indonesia yang jelas, info sistem (uptime, CPU, memori, versi RouterOS), interface, profil PPPoE, secret, sesi aktif, tombol salin alamat Winbox, dukungan multi-router, flag `read_only` per router, dan antrean retry perintah router.
- **Fase 10 — Sinkronisasi pelanggan:** impor pelanggan dari PPPoE secret yang ada (pencocokan + pratinjau), pemetaan paket ke profil PPPoE, penerapan perubahan pelanggan baru/ganti paket/berhenti/isolir/buka isolir ke router (hanya saat `read_only = false` & simulasi mati), marker kepemilikan aplikasi, serta laporan selisih data web vs router.
- **Fase 11 — Monitoring:** status online/offline pelanggan, waktu terakhir online, histori putus sesi, grafik trafik interface & pemakaian per pelanggan, peringatan ke WA/Telegram pemilik saat router mati atau putus massal (dengan cooldown anti-spam), serta backup konfigurasi router terjadwal yang disimpan privat & terenkripsi.
- **Fase 12 — Portal pelanggan & konfirmasi transfer manual *(tanpa payment gateway)*:** login OTP WhatsApp (OTP di-hash, TTL 5 menit, batas percobaan & rate limit), lihat tagihan & riwayat pembayaran, info rekening bank usaha & jadwal penagihan door-to-door, form konfirmasi/unggah bukti transfer manual (diverifikasi Admin/Owner → otomatis memanggil `PaymentService::recordPayment`, menerbitkan kwitansi PDF, mengirim konfirmasi WA, dan mengantrekan buka isolir), lapor gangguan langsung menjadi tiket, serta ajukan ganti paket (disetujui Admin/Owner + sinkron profil MikroTik).
- **Fase 13 — Voucher hotspot *(kondisional: hanya jika memakai hotspot)*:** paket voucher, generate massal, cetak, masa aktif, penjualan via reseller, dan laporan.
- **Fase 14 — Operasional lapangan:** peta pelanggan & ODP beserta kapasitas port, pendaftaran calon pelanggan online & jadwal pemasangan, tampilan HP (PWA) teknisi & kolektor, balasan otomatis WA (cek tagihan & lapor gangguan), serta komisi kolektor & reseller.

### 12.4 Kandidat usulan tambahan *(belum disetujui)*

Akan dipilih pengguna sebelum dijadwalkan (lihat detail manfaat, risiko, dan perkiraan usaha pada rencana implementasi).

### 12.5 Penyempurnaan Fase 11 — Monitoring Router Harian (Pengganti Winbox, Read-Only)

> **Status:** Menunggu persetujuan sebelum mulai coding (31 Desember 2026). Mode Simulasi dan `read_only = true` tetap aktif secara default.

Cakupan tambahan pada halaman **Monitoring Router** (`/admin/router-monitoring`, khusus Owner, hanya baca):

- **Resources & Health:** CPU, memori, uptime, versi, **suhu (`cpu-temperature`)**, dan **voltase (`jack-voltage`, `2pin-voltage`, `poe-in-voltage`)** dari `/system/health/print` RB5009UG+S+.
- **Interfaces real-time:** status link & laju trafik Tx/Rx (bps/Mbps) live lewat `wire:poll` (hanya saat halaman dibuka & tab aktif), sementara riwayat grafik tetap disimpan berkala tiap 5 menit oleh `mikrotik:poll`.
- **PPP Active & Secrets lengkap:** status online/offline, IP, uptime, **terakhir putus (`last-logged-out`)**, terhubung langsung ke **nama pelanggan** & link profil pelanggan di web.
- **Simple Queues:** pemakaian bandwidth per pelanggan (rate upload/download, bytes, max-limit) dari `/queue/simple/print`.
- **Hotspot Active & DHCP Leases:** sesi aktif hotspot (`/ip/hotspot/active/print`) dan daftar sewa IP DHCP (`/ip/dhcp-server/lease/print`).
- **Netwatch (status AP/ODP):** status `up`/`down`/`unknown` beserta waktu perubahan terakhir dari `/tool/netwatch/print` + peringatan otomatis bila perangkat penting `down`.
- **Log router:** `/log/print` dengan pencarian kata kunci dan filter topik (`pppoe`, `hotspot`, `dhcp`, `system`, `error`, `warning`, dll.).
- **Ping dari router:** diagnostik `/ping` read-only dengan validasi target (IP/hostname saja, tanpa karakter injeksi), `count` maksimal 5, dan rate limit per aksi.
- **Perlindungan CPU RB5009:** polling UI otomatis menggunakan `wire:poll.visible` (default 10 detik, jeda dapat diatur / dijeda manual), cache singkat per tab agar hanya data tab aktif yang dibaca dari router, timeout ketat & `attempts = 2`, tidak mem-polling saat tab browser tidak terlihat.
- **Hak minimal user API RouterOS v7.20.7:** `read,api` cukup untuk seluruh pembacaan di atas; tambahan **`test`** hanya diperlukan agar fitur **Ping** (`/ping`) berjalan — tanpa `write`, `full`, atau `sensitive`.
- **Peringatan WA & Telegram (tanpa pesan berulang):** menambah dukungan **Telegram Bot API** (opsional selain WhatsApp pemilik) untuk peringatan `router_offline`, `router_recovered`, `mass_disconnect`, dan **`netwatch_down` / `netwatch_recovered`** dengan cooldown anti-spam per router & per host.
- **Responsif di HP:** kartu ringkas mobile-first, tab geser horizontal, tabel dengan scroll rapi & fokus informasi utama.

### 12.6 Penghubungan Secret PPPoE ke Pelanggan (Pakai Ulang Fase 10, Tanpa Ubah Router)

> **Status:** Disetujui (31 Desember 2026). Mode Simulasi dan `read_only = true` tetap aktif secara default. Koneksi langsung ke **RB5009UG+S+** asli berstatus **BELUM DIVERIFIKASI**.

**Prinsip keamanan utama:**
- **Hanya mengubah database web** (`customers.router_id` & `customers.pppoe_username`). Tidak mengirim perintah tulis apa pun ke router MikroTik saat menghubungkan atau melepas secret.
- **Tidak membaca, menampilkan, atau menyimpan password PPPoE secret.** Memakai ulang `getPppoeSecrets()` yang sudah menggunakan `.proplist=name,profile,service,disabled,comment,last-logged-out`.
- **Tidak ada penghubungan otomatis.** Semua saran kecocokan wajib dikonfirmasi manual oleh pengguna.

**Pemakaian ulang dari Fase 10 (tidak membangun ulang dari nol):**
- `RouterGateway::getPppoeSecrets()` dan `RouterGateway::getActiveSessions()` untuk daftar secret, status online, dan `last_logged_out`.
- `CustomerRouterSyncService::diff()` diperluas agar mengembalikan juga daftar **pelanggan tanpa secret**, daftar **secret belum terhubung**, status online, `last_logged_out`, serta **skor & alasan saran kecocokan** dari nama pelanggan / komentar / username.
- `CustomerRouterSyncService::importSecrets()` dipakai ulang untuk menjadikan secret tanpa pelanggan langsung sebagai pelanggan baru.
- `ViewCustomer` + `SessionEventsRelationManager` + `customer_traffic_samples` (yang diisi oleh `mikrotik:poll`) dipakai ulang untuk menampilkan status online/offline, IP, MAC/Caller ID, riwayat sesi, dan trafik 30 hari setelah pelanggan terhubung.

**Cakupan fitur:**
- **Pemilih secret yang bisa dicari di form & detail pelanggan:** pada form Buat/Ubah Pelanggan (`CustomerResource`) dan aksi cepat di Detail Pelanggan (`ViewCustomer`), pengguna dapat memilih router lalu memilih secret dari daftar searchable yang menampilkan: **nama secret**, **profil**, **komentar**, **status online/offline**, dan **terakhir putus (`last_logged_out`)**. Secret yang sudah dipakai pelanggan lain di router yang sama ditandai/tidak bisa dipilih ulang.
- **Aksi Lepas Secret:** pelanggan yang sudah terhubung bisa dilepas dari secret kapan saja (mengosongkan `pppoe_username` tanpa menghapus pelanggan dan tanpa menyentuh router).
- **Halaman "Cocokkan Secret" (`/admin/match-secrets`, khusus izin `routers.manage`):**
  - Menampilkan dua sisi berdampingan (responsif di HP): **Secret belum terhubung** vs **Pelanggan tanpa secret** pada router terpilih.
  - Menampilkan **saran kecocokan** berdasarkan kemiripan nama pelanggan, kode pelanggan, atau komentar secret (beserta alasan kecocokan & skor), tetapi **tidak pernah menghubungkan otomatis** — setiap pasangan harus dikonfirmasi manual.
  - Tombol **"Jadikan Pelanggan Baru"** pada secret yang belum punya pasangan pelanggan (memakai ulang `importSecrets()` dengan pratinjau paket, nomor WA, alamat, dan tanggal jatuh tempo).
- **Keunikan per router (1 secret = 1 pelanggan per router):** migrasi database mengganti index unik global `customers_pppoe_username_unique` (saat ini hanya pada `pppoe_username`) menjadi unik per pasangan `(COALESCE(router_id, 0), pppoe_username)` untuk PostgreSQL (serta menyesuaikan validasi di `CustomerResource` dan `CustomerRouterSyncService::importSecrets()`).
- **Status & trafik di detail pelanggan:** setelah terhubung, halaman `ViewCustomer` menampilkan status online/offline, terakhir online/putus, IP terakhir, MAC/Caller ID, trafik 30 hari (serta tombol ambil/perbarui status dari router baca-saja bila diperlukan), dan riwayat sesi PPPoE.

**Ketentuan isolir & keamanan yang disetujui (31 Desember 2026):**
1. **Secret tanpa penanda `TantriCell` (buatan Winbox):** isolir **manual** diizinkan **setelah dialog konfirmasi menampilkan nama pelanggan dan nama secret** (dengan peringatan bila tidak memiliki penanda). **Isolir otomatis mati secara default** (`customers.auto_isolation_enabled = false`) sampai pemilik mengaktifkannya per pelanggan.
2. **Simpan & pulihkan profil asli secret:** sebelum perintah isolir dijalankan ke router, profil PPPoE secret saat itu disimpan ke `customers.original_pppoe_profile`. Saat buka isolir, router dikembalikan ke `original_pppoe_profile` tersebut (bukan sekadar profil paket di web), lalu kolom dikosongkan setelah berhasil. Jika `original_pppoe_profile` belum terisi (mis. data lama), fallback ke `package.pppoe_profile`.
3. **Gagal/ditolak = status web tidak berubah:** bila perintah isolir atau buka isolir ke router ditolak atau gagal (termasuk mode `read_only = true`, koneksi offline, atau secret tidak ditemukan), `customers.status` (dan `original_pppoe_profile`) di database web **tidak boleh berubah**.
4. **Cek duplikat & backup sebelum migrasi index unik:** sebelum mengganti `customers_pppoe_username_unique` ke keunikan per router `(COALESCE(router_id, 0), pppoe_username)`, wajib cek duplikat data dan membuat backup database `tantricell`.
5. **Koneksi RB5009 asli:** tetap berstatus **BELUM DIVERIFIKASI** sampai diuji langsung melalui WireGuard API-SSL `8729` (mulai dari `MIKROTIK_SIMULATION_MODE=false` + `read_only = true` + `policy=read,api`).

