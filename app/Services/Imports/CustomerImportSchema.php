<?php

namespace App\Services\Imports;

class CustomerImportSchema
{
    /**
     * @return array<string, array{label: string, required: bool, aliases: list<string>}>
     */
    public static function fields(): array
    {
        return [
            'nama' => [
                'label' => 'Nama Lengkap',
                'required' => true,
                'aliases' => ['nama', 'nama_lengkap', 'name', 'pelanggan', 'customer'],
            ],
            'nomor_wa' => [
                'label' => 'Nomor WA',
                'required' => true,
                'aliases' => ['nomor_wa', 'no_wa', 'wa', 'whatsapp', 'telepon', 'telp', 'hp', 'no_hp', 'phone'],
            ],
            'alamat' => [
                'label' => 'Alamat',
                'required' => true,
                'aliases' => ['alamat', 'address', 'lokasi'],
            ],
            'paket' => [
                'label' => 'Paket',
                'required' => true,
                'aliases' => ['paket', 'nama_paket', 'package', 'layanan'],
            ],
            'tanggal_jatuh_tempo' => [
                'label' => 'Tanggal Jatuh Tempo (1–31)',
                'required' => true,
                'aliases' => ['tanggal_jatuh_tempo', 'tgl_jatuh_tempo', 'jatuh_tempo', 'due_day', 'due_date'],
            ],
            'rt' => [
                'label' => 'RT',
                'required' => false,
                'aliases' => ['rt'],
            ],
            'rw' => [
                'label' => 'RW',
                'required' => false,
                'aliases' => ['rw'],
            ],
            'wilayah' => [
                'label' => 'Wilayah / ODP',
                'required' => false,
                'aliases' => ['wilayah', 'area', 'dusun', 'blok', 'odp'],
            ],
            'tanggal_pasang' => [
                'label' => 'Tanggal Pasang',
                'required' => false,
                'aliases' => ['tanggal_pasang', 'tgl_pasang', 'installed_at', 'tanggal_daftar'],
            ],
            'username_pppoe' => [
                'label' => 'Username PPPoE',
                'required' => false,
                'aliases' => ['username_pppoe', 'pppoe_username', 'pppoe', 'user_pppoe', 'username'],
            ],
            'catatan' => [
                'label' => 'Catatan',
                'required' => false,
                'aliases' => ['catatan', 'keterangan', 'note', 'notes'],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function requiredKeys(): array
    {
        return array_keys(array_filter(
            self::fields(),
            fn (array $meta): bool => $meta['required']
        ));
    }

    /**
     * @return list<string>
     */
    public static function allKeys(): array
    {
        return array_keys(self::fields());
    }

    /**
     * Buat pemetaan awal otomatis berdasarkan kemiripan nama header file.
     *
     * @param  list<string>  $headers
     * @return array<string, string|null>
     */
    public static function guessMapping(array $headers): array
    {
        $normalizedHeaders = [];
        foreach ($headers as $header) {
            $norm = self::normalizeHeader($header);
            if ($norm !== '' && ! isset($normalizedHeaders[$norm])) {
                $normalizedHeaders[$norm] = $header;
            }
        }

        $mapping = [];
        foreach (self::fields() as $key => $meta) {
            $matched = null;
            foreach ($meta['aliases'] as $alias) {
                $normAlias = self::normalizeHeader($alias);
                if (isset($normalizedHeaders[$normAlias])) {
                    $matched = $normalizedHeaders[$normAlias];
                    break;
                }
            }
            $mapping[$key] = $matched;
        }

        return $mapping;
    }

    public static function normalizeHeader(string $header): string
    {
        $clean = mb_strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9]+/u', '_', $clean) ?? $clean;

        return trim($clean, '_');
    }
}
