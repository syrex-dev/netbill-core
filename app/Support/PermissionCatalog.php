<?php

namespace App\Support;

use App\Enums\UserRole;
use Illuminate\Support\Str;

class PermissionCatalog
{
    /**
     * Daftar seluruh permission sistem yang dikelompokkan berdasarkan modul (Bahasa Indonesia).
     *
     * @return array<string, array{label: string, description: string, permissions: array<string, string>}>
     */
    public static function groups(): array
    {
        return [
            'customers' => [
                'label' => 'Pelanggan',
                'description' => 'Akses melihat, menambah, mengubah, dan mengimpor data pelanggan.',
                'permissions' => [
                    'customers.view' => 'Lihat daftar & detail pelanggan',
                    'customers.create' => 'Tambah pelanggan baru',
                    'customers.update' => 'Ubah data, status, & isolir pelanggan',
                    'customers.import' => 'Impor data pelanggan (Excel/CSV)',
                ],
            ],
            'invoices' => [
                'label' => 'Tagihan & Pembayaran',
                'description' => 'Akses mengelola tagihan bulanan, pembayaran, dan pembatalan (void).',
                'permissions' => [
                    'invoices.view' => 'Lihat tagihan',
                    'invoices.manage' => 'Buat & batalkan tagihan',
                    'payments.record' => 'Catat pembayaran (tunai & transfer)',
                    'payments.record_cash' => 'Catat pembayaran tunai saja (kolektor)',
                    'payments.void' => 'Batalkan (void) pembayaran',
                ],
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'description' => 'Akses pengiriman pesan, template, dan koneksi perangkat WAHA.',
                'permissions' => [
                    'whatsapp.send' => 'Kirim pesan & pengumuman massal',
                    'whatsapp.send_invoice' => 'Kirim pengingat tagihan',
                    'whatsapp.templates' => 'Kelola template pesan',
                    'whatsapp.manage' => 'Kelola koneksi & scan QR WAHA',
                ],
            ],
            'reports' => [
                'label' => 'Keuangan & Laporan',
                'description' => 'Akses pengeluaran, laporan laba rugi, tunggakan, dan setoran.',
                'permissions' => [
                    'expenses.manage' => 'Catat & kelola pengeluaran',
                    'reports.finance' => 'Lihat laporan keuangan & komisi lengkap',
                    'reports.arrears' => 'Lihat laporan tunggakan',
                    'reports.own_deposit' => 'Lihat setoran tunai sendiri',
                ],
            ],
            'master' => [
                'label' => 'Master Data',
                'description' => 'Akses wilayah layanan dan paket internet.',
                'permissions' => [
                    'areas.view' => 'Lihat wilayah',
                    'areas.manage' => 'Kelola wilayah (tambah/ubah/hapus)',
                    'packages.view' => 'Lihat paket internet',
                    'packages.manage' => 'Kelola paket internet (tambah/ubah/hapus)',
                ],
            ],
            'operations' => [
                'label' => 'Operasional & Perangkat',
                'description' => 'Akses penanganan tiket gangguan dan inventaris perangkat.',
                'permissions' => [
                    'tickets.manage' => 'Kelola tiket gangguan',
                    'devices.manage' => 'Kelola inventaris & peminjaman perangkat',
                ],
            ],
            'network' => [
                'label' => 'Jaringan & MikroTik',
                'description' => 'Akses router RB5009, sinkronisasi pelanggan, monitoring, dan log router.',
                'permissions' => [
                    'routers.manage' => 'Kelola router, sinkronisasi & monitoring MikroTik',
                ],
            ],
            'system' => [
                'label' => 'Pengaturan & Hak Akses',
                'description' => 'Hak akses sensitif tingkat pemilik sistem.',
                'permissions' => [
                    'users.manage' => 'Kelola pengguna, peran & hak akses dinamis',
                    'settings.manage' => 'Kelola pengaturan sistem & log aktivitas',
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function all(): array
    {
        $names = [];
        foreach (self::groups() as $group) {
            foreach (array_keys($group['permissions']) as $name) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @return array<string, string>
     */
    public static function flatOptions(): array
    {
        $options = [];
        foreach (self::groups() as $group) {
            foreach ($group['permissions'] as $name => $label) {
                $options[$name] = "{$group['label']} — {$label}";
            }
        }

        return $options;
    }

    public static function label(string $permission): string
    {
        foreach (self::groups() as $group) {
            if (isset($group['permissions'][$permission])) {
                return $group['permissions'][$permission];
            }
        }

        return $permission;
    }

    /**
     * Peran inti sistem yang tidak boleh dihapus.
     *
     * @return list<string>
     */
    public static function systemRoles(): array
    {
        return array_map(fn (UserRole $r): string => $r->value, UserRole::cases());
    }

    public static function isSystemRole(string $roleName): bool
    {
        return in_array($roleName, self::systemRoles(), true);
    }

    public static function roleLabel(string $roleName): string
    {
        return UserRole::tryFrom($roleName)?->label()
            ?? Str::headline(str_replace(['-', '_'], ' ', $roleName));
    }

    public static function roleColor(string $roleName): string
    {
        return UserRole::tryFrom($roleName)?->color() ?? 'info';
    }
}
