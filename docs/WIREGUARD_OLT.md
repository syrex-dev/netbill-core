# Panduan Akses OLT HSGQ dari VPS melalui WireGuard (SNMP Baca Saja)

> **Status:** Panduan ini dan seluruh OID HSGQ berstatus **`BELUM DIVERIFIKASI`** sampai diuji langsung pada unit OLT HSGQ EPON dan RB5009 asli.

Dokumen ini menjelaskan cara agar aplikasi TantriCell di **VPS** dapat membaca status **OLT HSGQ EPON** lewat **SNMP read-only** tanpa pernah membuka port UDP `161` ke internet publik.

## 1. Topologi Singkat

```text
[VPS TantriCell]
  wg0: 10.77.0.2/24
         |
         |  (Terowongan WireGuard terenkripsi)
         v
[MikroTik RB5009]
  wg-vps: 10.77.0.1/24
  bridge/mgmt-olt: 192.168.100.1/24
         |
         |  (LAN manajemen internal / VLAN khusus OLT)
         v
[OLT HSGQ EPON]
  IP Manajemen: 192.168.100.2/24 (UDP 161 SNMP read-only)
```

*(Ganti subnet `10.77.0.x` dan `192.168.100.x` sesuai jaringan Anda yang sebenarnya.)*

## 2. Konfigurasi WireGuard di VPS

Di `/etc/wireguard/wg0.conf` pada VPS, tambahkan subnet manajemen OLT ke dalam `AllowedIPs` milik peer RB5009:

```ini
[Peer]
PublicKey = <PUBLIC_KEY_RB5009>
AllowedIPs = 10.77.0.1/32, 192.168.100.0/24
Endpoint = <IP_PUBLIK_STATIS_RB5009>:51820
PersistentKeepalive = 25
```

Muat ulang antarmuka WireGuard di VPS:

```bash
sudo systemctl restart wg-quick@wg0
ip route | grep 192.168.100.0/24
```

Pastikan paket `php-snmp` dan `snmp` terpasang di VPS Linux:

```bash
sudo apt update && sudo apt install -y php-snmp snmp
sudo systemctl restart php8.5-fpm  # sesuaikan versi PHP
```

## 3. Konfigurasi Firewall & Routing di MikroTik RB5009

Aturan prinsip **least-privilege**: hanya IP WireGuard VPS (`10.77.0.2`) yang boleh mengakses port SNMP (`UDP 161`) milik IP OLT (`192.168.100.2`).

```routeros
# 1. Izinkan HANYA VPS WireGuard -> OLT port SNMP UDP 161 (baca saja)
/ip/firewall/filter/add chain=forward \
    in-interface=wg-vps \
    src-address=10.77.0.2 \
    dst-address=192.168.100.2 \
    protocol=udp dst-port=161 \
    action=accept comment="TantriCell: VPS -> OLT SNMP RO"

# 2. Blokir semua akses lain dari VPS ke jaringan manajemen OLT (opsional tapi disarankan)
/ip/firewall/filter/add chain=forward \
    in-interface=wg-vps \
    dst-address=192.168.100.0/24 \
    action=drop comment="TantriCell: drop akses lain ke subnet OLT"
```

> Pastikan rule `accept` berada **di atas** rule `drop`.  
> Jika gateway OLT **bukan** RB5009 (misalnya IP OLT tidak tahu rute balik ke `10.77.0.0/24`), tambahkan NAT terbatas:
>
> ```routeros
> /ip/firewall/nat/add chain=srcnat \
>     src-address=10.77.0.2 \
>     dst-address=192.168.100.2 \
>     protocol=udp dst-port=161 \
>     action=masquerade comment="TantriCell: SNAT SNMP VPS -> OLT"
> ```

## 4. Konfigurasi SNMP di OLT HSGQ EPON

Di web UI / CLI OLT HSGQ:

1. Aktifkan **SNMP v2c Read-Only**.
2. **Hapus atau ganti** community default `public` dan `private`. Buat string acak minimal 16 karakter (mis. `tc_ro_x9K2mP7qR4vW`).
3. **Jangan** aktifkan SNMP Write / Read-Write.
4. Batasi akses SNMP (ACL bila didukung) hanya dari IP RB5009 / `10.77.0.2`.

## 5. Uji Konektivitas Aman (Tanpa Full Walk `.50224`)

Jalankan dari VPS untuk mengecek `sysDescr` dan `sysName` saja (**ringan, tidak membebani CPU OLT**):

```bash
snmpget -v2c -c '<COMMUNITY_RO>' -t 2 -r 1 192.168.100.2 \
    .1.3.6.1.2.1.1.1.0 .1.3.6.1.2.1.1.5.0
```

> **PERINGATAN:** Jangan jalankan `snmpwalk` penuh pada cabang `.1.3.6.1.4.1.50224` saat jam sibuk karena dapat mengembalikan ribuan baris dan membebani CPU OLT.

## 6. Mengaktifkan di TantriCell

1. Buka **Pengaturan Sistem → OLT HSGQ EPON (SNMP Baca Saja via WireGuard)**.
2. Masukkan IP privat OLT (`192.168.100.2`), port `161`, dan community read-only Anda.
3. Klik **Deteksi Model & Firmware**.
4. Pastikan model & firmware yang muncul cocok dengan unit asli Anda.
5. Centang **Model & Firmware Cocok**, lalu **Aktifkan Polling OLT**, dan simpan.

Selama langkah 3–5 belum selesai, pemantauan OLT otomatis **nonaktif** dan seluruh fitur TantriCell lainnya tetap berjalan normal.
