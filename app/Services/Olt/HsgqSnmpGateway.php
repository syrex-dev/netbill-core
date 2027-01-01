<?php

namespace App\Services\Olt;

use App\Contracts\OltGateway;
use Throwable;

/**
 * Adapter SNMP read-only untuk OLT HSGQ EPON.
 *
 * PENTING:
 * - Seluruh OID spesifik HSGQ (.1.3.6.1.4.1.50224.3.3.*) berstatus BELUM DIVERIFIKASI
 *   sampai diuji langsung pada unit OLT asli milik pengguna.
 * - Hanya memakai SNMP read-only dengan community selain "public" melalui VPN WireGuard.
 * - Tidak pernah melakukan full subtree walk pada .50224 agar CPU OLT tidak terbebani.
 */
class HsgqSnmpGateway implements OltGateway
{
    public const OID_SYS_DESCR = '.1.3.6.1.2.1.1.1.0';

    public const OID_SYS_OBJECT_ID = '.1.3.6.1.2.1.1.2.0';

    public const OID_SYS_NAME = '.1.3.6.1.2.1.1.5.0';

    // BELUM DIVERIFIKASI pada OLT asli pengguna (basis riset komunitas EPON HSGQ enterprise .50224)
    public const OID_EPON_ONU_NAME_COL = '.1.3.6.1.4.1.50224.3.3.2.1.2';

    public const OID_EPON_ONU_STATUS_COL = '.1.3.6.1.4.1.50224.3.3.2.1.9';

    public const OID_EPON_ONU_RX_COL = '.1.3.6.1.4.1.50224.3.3.3.1.4';

    public const OID_EPON_ONU_TX_COL = '.1.3.6.1.4.1.50224.3.3.3.1.5';

    public function detectDevice(array $config): array
    {
        $err = $this->validateConfig($config);
        if ($err !== null) {
            return [
                'success' => false,
                'simulated' => false,
                'detected' => false,
                'vendor' => null,
                'model' => null,
                'pon_mode' => null,
                'firmware' => null,
                'sys_descr' => null,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => $err,
            ];
        }

        if (! function_exists('snmp2_get')) {
            return [
                'success' => false,
                'simulated' => false,
                'detected' => false,
                'vendor' => null,
                'model' => null,
                'pon_mode' => null,
                'firmware' => null,
                'sys_descr' => null,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => 'Ekstensi PHP snmp belum aktif di server ini. Aktifkan php-snmp di VPS Linux untuk deteksi OLT asli.',
            ];
        }

        $target = trim($config['host']).':'.(int) ($config['port'] ?? 161);
        $community = trim($config['community']);
        $timeoutUs = 2_000_000;
        $retries = 1;

        try {
            $sysDescr = (string) (@snmp2_get($target, $community, self::OID_SYS_DESCR, $timeoutUs, $retries) ?: '');
            $sysName = (string) (@snmp2_get($target, $community, self::OID_SYS_NAME, $timeoutUs, $retries) ?: '');
            $sysDescr = trim(preg_replace('/^(STRING:\s*|"|\s+)/', '', trim($sysDescr)) ?? '', '" ');
            $sysName = trim(preg_replace('/^(STRING:\s*|"|\s+)/', '', trim($sysName)) ?? '', '" ');

            if ($sysDescr === '' && $sysName === '') {
                return [
                    'success' => false,
                    'simulated' => false,
                    'detected' => false,
                    'vendor' => null,
                    'model' => null,
                    'pon_mode' => null,
                    'firmware' => null,
                    'sys_descr' => null,
                    'oid_status' => 'BELUM DIVERIFIKASI',
                    'message' => 'OLT tidak merespons SNMP. Pastikan IP hanya lewat VPN WireGuard, port UDP 161 diizinkan, dan community read-only benar.',
                ];
            }

            $hay = strtoupper($sysDescr.' '.$sysName);
            $vendor = str_contains($hay, 'HSGQ') ? 'HSGQ' : 'Tidak Dikenal';
            $ponMode = str_contains($hay, 'GPON') ? 'GPON' : (str_contains($hay, 'EPON') ? 'EPON' : 'Tidak Dikenal');

            $model = null;
            if (preg_match('/(HSGQ[-\s]?[A-Z0-9]+|[EG][0-9]{2}[A-Z0-9]*)/i', $sysDescr, $m)) {
                $model = strtoupper(trim($m[1]));
            }

            $firmware = null;
            if (preg_match('/(?:V|Ver(?:sion)?\s*)([0-9]+\.[0-9]+(?:\.[0-9A-Za-z\-]+)*)/i', $sysDescr, $m)) {
                $firmware = 'V'.ltrim($m[1], 'vV');
            }

            return [
                'success' => true,
                'simulated' => false,
                'detected' => $vendor === 'HSGQ',
                'vendor' => $vendor,
                'model' => $model ?: ($sysName !== '' ? $sysName : 'Tidak terbaca'),
                'pon_mode' => $ponMode,
                'firmware' => $firmware ?: 'Tidak terbaca',
                'sys_descr' => $sysDescr,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => $vendor === 'HSGQ'
                    ? "Terdeteksi {$vendor} {$model} ({$ponMode}, firmware {$firmware}). OID tetap berstatus BELUM DIVERIFIKASI sampai diuji."
                    : "Perangkat merespons SNMP tetapi tidak teridentifikasi sebagai HSGQ ({$sysDescr}). Pemantauan OLT tetap nonaktif.",
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'detected' => false,
                'vendor' => null,
                'model' => null,
                'pon_mode' => null,
                'firmware' => null,
                'sys_descr' => null,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => 'Gagal membaca SNMP OLT: '.$e->getMessage(),
            ];
        }
    }

    public function readPonAndOptical(array $config): array
    {
        $err = $this->validateConfig($config);
        if ($err !== null) {
            return [
                'success' => false,
                'simulated' => false,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => $err,
                'pon_ports' => [],
                'onus' => [],
            ];
        }

        if (! function_exists('snmp2_real_walk')) {
            return [
                'success' => false,
                'simulated' => false,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => 'Ekstensi PHP snmp belum aktif di server ini.',
                'pon_ports' => [],
                'onus' => [],
            ];
        }

        $target = trim($config['host']).':'.(int) ($config['port'] ?? 161);
        $community = trim($config['community']);
        $timeoutUs = 2_500_000;
        $retries = 1;

        try {
            // Hanya walk kolom spesifik (dilarang full walk .50224!)
            $statusRows = @snmp2_real_walk($target, $community, self::OID_EPON_ONU_STATUS_COL, $timeoutUs, $retries) ?: [];
            $nameRows = @snmp2_real_walk($target, $community, self::OID_EPON_ONU_NAME_COL, $timeoutUs, $retries) ?: [];
            $rxRows = @snmp2_real_walk($target, $community, self::OID_EPON_ONU_RX_COL, $timeoutUs, $retries) ?: [];

            $onus = [];
            $ports = [];
            foreach ($statusRows as $oid => $rawVal) {
                $idx = trim((string) substr((string) strrchr($oid, '.'), 1));
                if ($idx === '') {
                    continue;
                }
                $isUp = str_contains((string) $rawVal, '1');
                $name = '';
                foreach ($nameRows as $nOid => $nVal) {
                    if (str_ends_with($nOid, ".{$idx}")) {
                        $name = trim(preg_replace('/^(STRING:\s*|"|\s+)/', '', trim((string) $nVal)) ?? '', '" ');
                        break;
                    }
                }
                $rxDbm = null;
                foreach ($rxRows as $rOid => $rVal) {
                    if (preg_match('/\.'.preg_quote($idx, '/').'(?:\.0\.0)?$/', $rOid)) {
                        if (preg_match('/-?\d+/', (string) $rVal, $m)) {
                            $rxDbm = round(((int) $m[0]) / 100, 2);
                        }
                        break;
                    }
                }
                $ponPort = 'EPON';
                $onus[] = [
                    'id' => $idx,
                    'name' => $name !== '' ? $name : "ONU-{$idx}",
                    'pon_port' => $ponPort,
                    'status' => $isUp ? 'up' : 'down',
                    'rx_dbm' => $rxDbm,
                    'tx_dbm' => null,
                ];
                if (! isset($ports[$ponPort])) {
                    $ports[$ponPort] = ['port' => $ponPort, 'status' => 'down', 'tx_dbm' => null, 'online_onus' => 0, 'total_onus' => 0];
                }
                $ports[$ponPort]['total_onus']++;
                if ($isUp) {
                    $ports[$ponPort]['online_onus']++;
                    $ports[$ponPort]['status'] = 'up';
                }
            }

            return [
                'success' => true,
                'simulated' => false,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => 'Pembacaan SNMP selesai (OID HSGQ EPON masih berstatus BELUM DIVERIFIKASI).',
                'pon_ports' => array_values($ports),
                'onus' => $onus,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'simulated' => false,
                'oid_status' => 'BELUM DIVERIFIKASI',
                'message' => 'Gagal membaca data PON/optik OLT: '.$e->getMessage(),
                'pon_ports' => [],
                'onus' => [],
            ];
        }
    }

    /**
     * @param  array{host?: string, port?: int, community?: string}  $config
     */
    private function validateConfig(array $config): ?string
    {
        $host = trim((string) ($config['host'] ?? ''));
        if ($host === '' || (! filter_var($host, FILTER_VALIDATE_IP) && ! preg_match('/^[a-zA-Z0-9.\-]{1,120}$/', $host))) {
            return 'Alamat IP/host OLT tidak valid.';
        }

        // Larang IP publik terbuka untuk SNMP jika belum lewat subnet privat/VPN
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
            return 'Demi keamanan, SNMP OLT hanya diizinkan melalui IP privat/VPN WireGuard, bukan IP publik langsung.';
        }

        $community = trim((string) ($config['community'] ?? ''));
        if ($community === '' || strcasecmp($community, 'public') === 0 || strcasecmp($community, 'private') === 0) {
            return 'Community SNMP read-only tidak boleh kosong atau memakai "public"/"private".';
        }

        $port = (int) ($config['port'] ?? 161);
        if ($port < 1 || $port > 65535) {
            return 'Port SNMP tidak valid (harus 1-65535).';
        }

        return null;
    }
}
