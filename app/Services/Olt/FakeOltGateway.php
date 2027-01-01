<?php

namespace App\Services\Olt;

use App\Contracts\OltGateway;

class FakeOltGateway implements OltGateway
{
    /** @var array<string, mixed>|null */
    public ?array $customDetect = null;

    /** @var array<string, mixed>|null */
    public ?array $customReadings = null;

    public function detectDevice(array $config): array
    {
        $community = trim((string) ($config['community'] ?? ''));
        if ($community === '' || strcasecmp($community, 'public') === 0) {
            return [
                'success' => false,
                'simulated' => true,
                'detected' => false,
                'vendor' => null,
                'model' => null,
                'pon_mode' => null,
                'firmware' => null,
                'sys_descr' => null,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => 'Community SNMP tidak boleh kosong atau menggunakan "public".',
            ];
        }

        if ($this->customDetect !== null) {
            return $this->customDetect;
        }

        return [
            'success' => true,
            'simulated' => true,
            'detected' => true,
            'vendor' => 'HSGQ',
            'model' => 'HSGQ-E04R (Simulasi)',
            'pon_mode' => 'EPON',
            'firmware' => 'V2.0.1-SIM',
            'sys_descr' => 'HSGQ EPON OLT E04R Software Version V2.0.1-SIM (Simulasi)',
            'oid_status' => 'BELUM DIVERIFIKASI',
            'message' => 'Model & firmware terdeteksi (Mode Simulasi). Verifikasi langsung pada OLT asli sebelum diaktifkan.',
        ];
    }

    public function readPonAndOptical(array $config): array
    {
        $community = trim((string) ($config['community'] ?? ''));
        if ($community === '' || strcasecmp($community, 'public') === 0) {
            return [
                'success' => false,
                'simulated' => true,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => 'Community SNMP tidak boleh kosong atau menggunakan "public".',
                'pon_ports' => [],
                'onus' => [],
            ];
        }

        if ($this->customReadings !== null) {
            return $this->customReadings;
        }

        return [
            'success' => true,
            'simulated' => true,
            'oid_status' => 'BELUM DIVERIFIKASI',
            'message' => 'Data port PON & redaman ONT (Mode Simulasi - OID HSGQ EPON belum diverifikasi pada unit asli).',
            'pon_ports' => [
                ['port' => 'PON 1', 'status' => 'up', 'tx_dbm' => 4.2, 'online_onus' => 12, 'total_onus' => 12],
                ['port' => 'PON 2', 'status' => 'up', 'tx_dbm' => 4.0, 'online_onus' => 8, 'total_onus' => 9],
            ],
            'onus' => [
                ['id' => '1', 'name' => 'ONT-PLG-0001', 'pon_port' => 'PON 1', 'status' => 'up', 'rx_dbm' => -19.5, 'tx_dbm' => 2.1],
                ['id' => '2', 'name' => 'ONT-PLG-0002', 'pon_port' => 'PON 2', 'status' => 'up', 'rx_dbm' => -22.8, 'tx_dbm' => 2.0],
            ],
        ];
    }
}
