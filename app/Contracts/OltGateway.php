<?php

namespace App\Contracts;

interface OltGateway
{
    /**
     * Deteksi model, mode (EPON/GPON), dan versi firmware OLT HSGQ lewat SNMP read-only
     * (OID standar MIB-2: sysDescr, sysName, sysObjectID - tanpa full subtree walk .50224).
     *
     * @param  array{host: string, port: int, community: string, version?: string}  $config
     * @return array{
     *     success: bool,
     *     simulated: bool,
     *     detected: bool,
     *     vendor: ?string,
     *     model: ?string,
     *     pon_mode: ?string,
     *     firmware: ?string,
     *     sys_descr: ?string,
     *     oid_status: string,
     *     message: string
     * }
     */
    public function detectDevice(array $config): array;

    /**
     * Baca status port PON dan redaman optik ONU/ONT secara read-only.
     * Wajib menggunakan OID spesifik (dilarang full walk .50224).
     *
     * @param  array{host: string, port: int, community: string, version?: string, pon_mode?: string}  $config
     * @return array{
     *     success: bool,
     *     simulated: bool,
     *     oid_status: string,
     *     message: string,
     *     pon_ports: array<int, array{port: string, status: string, tx_dbm: ?float, online_onus: int, total_onus: int}>,
     *     onus: array<int, array{id: string, name: string, pon_port: string, status: string, rx_dbm: ?float, tx_dbm: ?float}>
     * }
     */
    public function readPonAndOptical(array $config): array;
}
