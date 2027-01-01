<?php

namespace App\Services\Monitoring;

use App\Contracts\OltGateway;
use App\Contracts\RouterGateway;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\CustomerSessionEvent;
use App\Models\MonitoringHeartbeat;
use App\Models\MonitoringIncident;
use App\Models\Router;
use App\Models\Setting;
use App\Models\Ticket;
use App\Services\Notifications\TelegramNotifier;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Throwable;

class IncidentCorrelationService
{
    public function __construct(
        private readonly TelegramNotifier $telegram,
        private readonly RouterGateway $routerGateway,
        private readonly OltGateway $oltGateway,
    ) {}

    /**
     * Catat kegagalan pengecekan. Pesan Telegram & tiket otomatis hanya dibuat
     * setelah terkonfirmasi berturut-turut sejumlah $confirmHits.
     *
     * @param  array<int, array{id?: int, code?: string, name: string}>  $affectedCustomers
     */
    public function recordFailure(
        string $incidentKey,
        string $category,
        string $severity,
        string $locationLabel,
        string $suspectedCause,
        int $confirmHits = 3,
        ?int $routerId = null,
        ?int $odpId = null,
        ?int $areaId = null,
        ?int $customerId = null,
        array $affectedCustomers = [],
        int $affectedCount = 0,
        bool $suppressed = false,
    ): ?MonitoringIncident {
        $now = now();
        $confirmHits = max(1, $confirmHits);

        $incident = MonitoringIncident::query()
            ->where('incident_key', $incidentKey)
            ->whereIn('status', ['suspected', 'open'])
            ->first();

        if (! $incident) {
            $incident = MonitoringIncident::query()->create([
                'incident_key' => $incidentKey,
                'category' => $category,
                'severity' => $severity,
                'status' => 'suspected',
                'router_id' => $routerId,
                'odp_id' => $odpId,
                'area_id' => $areaId,
                'customer_id' => $customerId,
                'location_label' => $locationLabel,
                'affected_count' => $affectedCount > 0 ? $affectedCount : count($affectedCustomers),
                'affected_customers' => $affectedCustomers !== [] ? array_values($affectedCustomers) : null,
                'suspected_cause' => $this->ensureSuspectedPrefix($suspectedCause),
                'consecutive_hits' => 1,
                'consecutive_ok' => 0,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ]);
        } else {
            $incident->consecutive_hits++;
            $incident->consecutive_ok = 0;
            $incident->last_seen_at = $now;
            $incident->severity = $severity;
            $incident->location_label = $locationLabel;
            $incident->suspected_cause = $this->ensureSuspectedPrefix($suspectedCause);
            if ($affectedCustomers !== []) {
                $incident->affected_customers = array_values($affectedCustomers);
                $incident->affected_count = $affectedCount > 0 ? $affectedCount : count($affectedCustomers);
            } elseif ($affectedCount > 0) {
                $incident->affected_count = $affectedCount;
            }
            $incident->save();
        }

        // Bila ditekan oleh akar masalah (mis. router_offline), jangan buka alert/tiket baru
        if ($suppressed) {
            return $incident;
        }

        if ($incident->status === 'suspected' && $incident->consecutive_hits >= $confirmHits) {
            $incident->status = 'open';
            $incident->opened_at = $now;

            if ($this->shouldCreateAutoTicket($category)) {
                $ticket = $this->createAutoTicket($incident);
                $incident->ticket_id = $ticket->id;
            }

            $message = $this->formatOpenMessage($incident);
            $this->sendToTelegramGroup($message);
            $incident->last_notified_at = $now;
            $incident->save();
        }

        return $incident;
    }

    /**
     * Catat pengecekan sehat. Setelah $confirmRecoverHits kali berturut-turut sehat,
     * insiden ditutup sebagai recovered, kirim pesan pulih beserta lama gangguan,
     * dan tambahkan catatan pada tiket (tanpa menutup tiket otomatis).
     */
    public function recordSuccess(string $incidentKey, int $confirmRecoverHits = 2): ?MonitoringIncident
    {
        $now = now();
        $confirmRecoverHits = max(1, $confirmRecoverHits);

        $incident = MonitoringIncident::query()
            ->where('incident_key', $incidentKey)
            ->whereIn('status', ['suspected', 'open'])
            ->first();

        if (! $incident) {
            return null;
        }

        if ($incident->status === 'suspected') {
            $incident->consecutive_ok++;
            if ($incident->consecutive_ok >= 1) {
                // Alarm palsu yang belum sempat terkonfirmasi langsung dibersihkan tanpa kirim pesan
                $incident->delete();

                return null;
            }
            $incident->save();

            return $incident;
        }

        $incident->consecutive_ok++;
        $incident->last_seen_at = $now;

        if ($incident->consecutive_ok >= $confirmRecoverHits) {
            $startRef = $incident->first_seen_at ?? $incident->opened_at ?? $now;
            $durationSeconds = max(0, (int) $startRef->diffInSeconds($now));

            $incident->status = 'recovered';
            $incident->recovered_at = $now;
            $incident->duration_seconds = $durationSeconds;
            $incident->recovery_notified_at = $now;
            $incident->save();

            $durationText = $this->formatDuration($durationSeconds);
            $this->appendRecoveryNoteToTicket($incident, $durationText);
            $this->sendToTelegramGroup($this->formatRecoveredMessage($incident, $durationText));
        } else {
            $incident->save();
        }

        return $incident;
    }

    public function hasOpenRouterOffline(int $routerId): bool
    {
        return MonitoringIncident::query()
            ->where('incident_key', "router_offline:{$routerId}")
            ->where('status', 'open')
            ->exists();
    }

    public function hasOpenPonDown(?string $ponPort = null): bool
    {
        $q = MonitoringIncident::query()
            ->where('category', 'olt_pon_down')
            ->where('status', 'open');

        if ($ponPort !== null && $ponPort !== '') {
            $q->where('incident_key', 'olt_pon_down:'.str($ponPort)->slug('-'));
        }

        return $q->exists();
    }

    /**
     * Cek konektivitas internet utama (WAN) lewat ping dari RB5009 (policy=test).
     */
    public function evaluateWanPing(Router $router): void
    {
        if (! (bool) Setting::getValue('monitoring.wan_check_enabled', false)) {
            return;
        }

        $confirmHits = max(1, (int) Setting::getValue('monitoring.confirm_fail_checks', 3));
        $recoverHits = max(1, (int) Setting::getValue('monitoring.confirm_recover_checks', 2));
        $targetsRaw = (string) Setting::getValue('monitoring.wan_ping_targets', '1.1.1.1,8.8.8.8');
        $targets = array_values(array_filter(array_map('trim', explode(',', $targetsRaw)), function (string $ip): bool {
            return filter_var($ip, FILTER_VALIDATE_IP) !== false;
        }));

        if ($targets === []) {
            $targets = ['1.1.1.1', '8.8.8.8'];
        }

        $anyAlive = false;
        foreach ($targets as $ip) {
            $res = $this->routerGateway->pingFromRouter($router, $ip, 2);
            if (! empty($res['success']) && (int) ($res['data']['received'] ?? 0) > 0) {
                $anyAlive = true;
                break;
            }
        }

        $key = "wan_down:{$router->id}";
        if (! $anyAlive) {
            $this->recordFailure(
                incidentKey: $key,
                category: 'wan_down',
                severity: 'critical',
                locationLabel: "WAN {$router->name} (target: ".implode(', ', $targets).')',
                suspectedCause: 'Gangguan upstream/ISP utama atau kabel WAN terlepas.',
                confirmHits: $confirmHits,
                routerId: $router->id,
                suppressed: $this->hasOpenRouterOffline($router->id),
            );
        } else {
            $this->recordSuccess($key, $recoverHits);
        }
    }

    /**
     * Evaluasi CPU, suhu, dan voltase RB5009 secara dinamis.
     * PENTING: Tidak mengasumsikan 24V - baseline voltase dipelajari otomatis
     * dari pembacaan normal per sensor dan dapat dikoreksi pemilik di Pengaturan.
     *
     * @param  array<string, mixed>  $sysInfo
     * @param  array<int, array{name: string, value: string, type?: string}>  $healthRows
     */
    public function evaluateRouterHealth(Router $router, array $sysInfo, array $healthRows): void
    {
        $confirmHits = max(1, (int) Setting::getValue('monitoring.confirm_fail_checks', 3));
        $recoverHits = max(1, (int) Setting::getValue('monitoring.confirm_recover_checks', 2));

        // 1. CPU Load
        $cpuThreshold = max(30, min(100, (int) Setting::getValue('monitoring.cpu_high_percent', 85)));
        if (isset($sysInfo['cpu_load']) && is_numeric($sysInfo['cpu_load'])) {
            $cpu = (int) $sysInfo['cpu_load'];
            $cpuKey = "router_cpu:{$router->id}";
            if ($cpu >= $cpuThreshold) {
                $this->recordFailure(
                    incidentKey: $cpuKey,
                    category: 'router_cpu',
                    severity: 'warning',
                    locationLabel: "Router {$router->name} (CPU {$cpu}%, batas {$cpuThreshold}%)",
                    suspectedCause: 'Lonjakan trafik, broadcast/looping jaringan, atau beban koneksi PPPoE/Hotspot meningkat.',
                    confirmHits: $confirmHits,
                    routerId: $router->id,
                );
            } else {
                $this->recordSuccess($cpuKey, $recoverHits);
            }
        }

        // 2. Suhu & Voltase dari /system/health/print
        $tempThreshold = max(40, min(110, (int) Setting::getValue('monitoring.temp_high_celsius', 70)));
        $manualVoltMinRaw = Setting::getValue('monitoring.voltage_min', null);
        $manualVoltMaxRaw = Setting::getValue('monitoring.voltage_max', null);
        $manualVoltMin = is_numeric($manualVoltMinRaw) ? (float) $manualVoltMinRaw : null;
        $manualVoltMax = is_numeric($manualVoltMaxRaw) ? (float) $manualVoltMaxRaw : null;
        $baselines = Setting::getValue('monitoring.voltage_baselines', []);
        if (! is_array($baselines)) {
            $baselines = [];
        }
        $baselinesDirty = false;

        foreach ($healthRows as $row) {
            $name = strtolower(trim((string) ($row['name'] ?? '')));
            $rawValue = (string) ($row['value'] ?? '');
            if ($name === '' || ! preg_match('/-?\d+(?:\.\d+)?/', $rawValue, $m)) {
                continue;
            }
            $numVal = (float) $m[0];

            // Suhu
            if (str_contains($name, 'temp')) {
                $tempKey = "router_temp:{$router->id}:{$name}";
                if ($numVal >= $tempThreshold) {
                    $this->recordFailure(
                        incidentKey: $tempKey,
                        category: 'router_temp',
                        severity: $numVal >= ($tempThreshold + 8) ? 'critical' : 'warning',
                        locationLabel: "Router {$router->name} ({$name}: {$numVal} °C, batas {$tempThreshold} °C)",
                        suspectedCause: 'Ventilasi panel panas, debu pada heatsink, atau suhu ruangan meningkat.',
                        confirmHits: $confirmHits,
                        routerId: $router->id,
                    );
                } else {
                    $this->recordSuccess($tempKey, $recoverHits);
                }
            }

            // Voltase (auto-learn baseline per sensor, tidak mengasumsikan 24V!)
            if (str_contains($name, 'voltage') && $numVal > 0) {
                $sensorKey = "{$router->id}:{$name}";
                $existing = isset($baselines[$sensorKey]) && is_numeric($baselines[$sensorKey])
                    ? (float) $baselines[$sensorKey]
                    : null;

                // Simpan pembacaan awal sebagai baseline bila belum ada
                if ($existing === null) {
                    $baselines[$sensorKey] = round($numVal, 2);
                    $baselinesDirty = true;
                    $existing = $numVal;
                }

                // Tentukan rentang wajar: gunakan koreksi manual pemilik bila diisi, atau ±15% dari baseline otomatis
                $lowLimit = $manualVoltMin ?? round($existing * 0.85, 2);
                $highLimit = $manualVoltMax ?? round($existing * 1.15, 2);
                $voltKey = "router_voltage:{$router->id}:{$name}";

                if ($numVal < $lowLimit || $numVal > $highLimit) {
                    $this->recordFailure(
                        incidentKey: $voltKey,
                        category: 'router_voltage',
                        severity: 'warning',
                        locationLabel: "Router {$router->name} ({$name}: {$numVal} V, rentang wajar {$lowLimit}–{$highLimit} V)",
                        suspectedCause: 'Adaptor/PSU melemah, sumber daya/aki drop, atau suplai listrik tidak stabil.',
                        confirmHits: $confirmHits,
                        routerId: $router->id,
                    );
                } else {
                    // Perbarui baseline perlahan (exponential moving average) hanya saat pembacaan normal
                    $updated = round(($existing * 0.9) + ($numVal * 0.1), 2);
                    if (abs($updated - $existing) >= 0.05) {
                        $baselines[$sensorKey] = $updated;
                        $baselinesDirty = true;
                    }
                    $this->recordSuccess($voltKey, $recoverHits);
                }
            }
        }

        if ($baselinesDirty) {
            Setting::setValue(
                'monitoring.voltage_baselines',
                $baselines,
                'monitoring',
                'Acuan voltase normal otomatis per sensor RB5009 (tanpa asumsi 24V).'
            );
        }
    }

    /**
     * Evaluasi putus massal yang dikelompokkan per ODP terlebih dahulu,
     * lalu per Area untuk pelanggan tanpa ODP.
     *
     * @param  array<int, Customer>  $disconnectedCustomers
     */
    public function evaluateOdpAndAreaDisconnects(Router $router, array $disconnectedCustomers): void
    {
        $confirmHits = max(1, (int) Setting::getValue('monitoring.odp_confirm_checks', 2));
        $recoverHits = max(1, (int) Setting::getValue('monitoring.confirm_recover_checks', 2));
        $odpThreshold = max(2, (int) Setting::getValue('monitoring.odp_disconnect_threshold', 3));
        $areaThreshold = max(2, (int) Setting::getValue('monitoring.area_disconnect_threshold', 5));
        $routerOffline = $this->hasOpenRouterOffline($router->id);

        $byOdp = [];
        $byArea = [];

        foreach ($disconnectedCustomers as $cust) {
            if ($cust->odp_id !== null) {
                $byOdp[$cust->odp_id][] = $cust;
            } elseif ($cust->area_id !== null) {
                $byArea[$cust->area_id][] = $cust;
            }
        }

        $triggeredOdpKeys = [];
        foreach ($byOdp as $odpId => $custs) {
            $key = "odp_down:{$odpId}";
            if (count($custs) >= $odpThreshold) {
                $triggeredOdpKeys[] = $key;
                $first = $custs[0];
                $odpName = $first->odp ? "{$first->odp->code} · {$first->odp->name}" : "ODP #{$odpId}";
                $areaName = $first->area?->name;
                $location = $areaName ? "{$odpName} ({$areaName})" : $odpName;
                $list = array_map(fn (Customer $c): array => ['id' => $c->id, 'code' => $c->code, 'name' => $c->name], $custs);

                $this->recordFailure(
                    incidentKey: $key,
                    category: 'odp_down',
                    severity: 'critical',
                    locationLabel: "{$location} - Router {$router->name}",
                    suspectedCause: 'Kabel distribusi/splitter ODP putus, gangguan satu jalur PON, atau pemadaman listrik lokal.',
                    confirmHits: $confirmHits,
                    routerId: $router->id,
                    odpId: (int) $odpId,
                    areaId: $first->area_id,
                    affectedCustomers: $list,
                    affectedCount: count($list),
                    suppressed: $routerOffline || $this->hasOpenPonDown(),
                );
            }
        }

        // Pulihkan ODP yang sudah tidak melewati ambang putus
        MonitoringIncident::query()
            ->where('category', 'odp_down')
            ->where('router_id', $router->id)
            ->whereIn('status', ['suspected', 'open'])
            ->whereNotIn('incident_key', $triggeredOdpKeys)
            ->each(fn (MonitoringIncident $inc) => $this->recordSuccess($inc->incident_key, $recoverHits));

        $triggeredAreaKeys = [];
        foreach ($byArea as $areaId => $custs) {
            $key = "area_down:{$areaId}";
            if (count($custs) >= $areaThreshold) {
                $triggeredAreaKeys[] = $key;
                $first = $custs[0];
                $areaName = $first->area?->name ?? "Area #{$areaId}";
                $list = array_map(fn (Customer $c): array => ['id' => $c->id, 'code' => $c->code, 'name' => $c->name], $custs);

                $this->recordFailure(
                    incidentKey: $key,
                    category: 'area_down',
                    severity: 'warning',
                    locationLabel: "Area {$areaName} - Router {$router->name}",
                    suspectedCause: 'Pemadaman listrik di area terkait atau gangguan jalur distribusi utama.',
                    confirmHits: $confirmHits,
                    routerId: $router->id,
                    areaId: (int) $areaId,
                    affectedCustomers: $list,
                    affectedCount: count($list),
                    suppressed: $routerOffline || $this->hasOpenPonDown(),
                );
            }
        }

        MonitoringIncident::query()
            ->where('category', 'area_down')
            ->where('router_id', $router->id)
            ->whereIn('status', ['suspected', 'open'])
            ->whereNotIn('incident_key', $triggeredAreaKeys)
            ->each(fn (MonitoringIncident $inc) => $this->recordSuccess($inc->incident_key, $recoverHits));
    }

    /**
     * Deteksi pelanggan yang sering putus-nyambung (flapping) dalam jendela waktu tertentu.
     * Bila ≥ 3 pelanggan di satu ODP sama-sama flapping, gabungkan menjadi 1 insiden per ODP.
     */
    public function evaluateFlapping(Router $router): void
    {
        $threshold = max(2, (int) Setting::getValue('monitoring.flapping_threshold', 5));
        $windowMinutes = max(10, (int) Setting::getValue('monitoring.flapping_window_minutes', 60));
        $recoverHits = max(1, (int) Setting::getValue('monitoring.confirm_recover_checks', 2));

        $counts = CustomerSessionEvent::query()
            ->where('router_id', $router->id)
            ->where('event', 'disconnected')
            ->where('occurred_at', '>=', now()->subMinutes($windowMinutes))
            ->selectRaw('customer_id, COUNT(*) as dc_count')
            ->groupBy('customer_id')
            ->havingRaw('COUNT(*) >= ?', [$threshold])
            ->get();

        $custIds = $counts->pluck('customer_id')->filter()->all();
        $customers = $custIds !== []
            ? Customer::query()->with(['odp', 'area'])->whereIn('id', $custIds)->get()->keyBy('id')
            : collect();

        $byOdp = [];
        $singles = [];

        foreach ($counts as $row) {
            $cust = $customers->get($row->customer_id);
            if (! $cust) {
                continue;
            }
            if ($cust->odp_id !== null) {
                $byOdp[$cust->odp_id][] = ['customer' => $cust, 'count' => (int) $row->dc_count];
            } else {
                $singles[] = ['customer' => $cust, 'count' => (int) $row->dc_count];
            }
        }

        $activeKeys = [];

        foreach ($byOdp as $odpId => $entries) {
            if (count($entries) >= 3) {
                $key = "flapping_odp:{$odpId}";
                $activeKeys[] = $key;
                $first = $entries[0]['customer'];
                $odpLabel = $first->odp ? "{$first->odp->code} · {$first->odp->name}" : "ODP #{$odpId}";
                $list = array_map(fn (array $e): array => [
                    'id' => $e['customer']->id,
                    'code' => $e['customer']->code,
                    'name' => "{$e['customer']->name} ({$e['count']}x putus)",
                ], $entries);

                $this->recordFailure(
                    incidentKey: $key,
                    category: 'flapping_odp',
                    severity: 'warning',
                    locationLabel: "{$odpLabel} (dalam {$windowMinutes} menit)",
                    suspectedCause: 'Redaman kabel distribusi/splitter tinggi atau konektor utama longgar/kotor.',
                    confirmHits: 2,
                    routerId: $router->id,
                    odpId: (int) $odpId,
                    areaId: $first->area_id,
                    affectedCustomers: $list,
                    affectedCount: count($list),
                    suppressed: $this->hasOpenPonDown(),
                );
            } else {
                foreach ($entries as $e) {
                    $singles[] = $e;
                }
            }
        }

        foreach ($singles as $e) {
            /** @var Customer $c */
            $c = $e['customer'];
            $key = "flapping_cust:{$c->id}";
            $activeKeys[] = $key;
            $loc = $c->area?->name ? "{$c->name} · {$c->area->name}" : $c->name;

            $this->recordFailure(
                incidentKey: $key,
                category: 'flapping_customer',
                severity: 'warning',
                locationLabel: "{$loc} ({$e['count']}x putus dalam {$windowMinutes} menit)",
                suspectedCause: 'Konektor/patchcord kotor, redaman tinggi, adaptor ONT melemah, atau kabel drop tertekuk.',
                confirmHits: 2,
                routerId: $router->id,
                odpId: $c->odp_id,
                areaId: $c->area_id,
                customerId: $c->id,
                affectedCustomers: [['id' => $c->id, 'code' => $c->code, 'name' => $c->name]],
                affectedCount: 1,
                suppressed: $this->hasOpenPonDown(),
            );
        }

        MonitoringIncident::query()
            ->whereIn('category', ['flapping_customer', 'flapping_odp'])
            ->where('router_id', $router->id)
            ->whereIn('status', ['suspected', 'open'])
            ->whereNotIn('incident_key', $activeKeys)
            ->each(fn (MonitoringIncident $inc) => $this->recordSuccess($inc->incident_key, $recoverHits));
    }

    /**
     * Polling OLT HSGQ EPON (SNMP read-only).
     * Otomatis dilewati bila belum terdeteksi/terverifikasi atau dinonaktifkan.
     *
     * @return array{skipped: bool, message: string, pon_down: int, optical_bad: int}
     */
    public function pollOltIfReady(): array
    {
        $enabled = (bool) Setting::getValue('monitoring.olt_enabled', false);
        $detectedModel = trim((string) Setting::getValue('monitoring.olt_detected_model', ''));
        $verified = (bool) Setting::getValue('monitoring.olt_verified', false);

        if (! $enabled || $detectedModel === '' || ! $verified) {
            return [
                'skipped' => true,
                'message' => 'Pemantauan OLT nonaktif (menunggu deteksi & verifikasi model/firmware/OID pada unit asli).',
                'pon_down' => 0,
                'optical_bad' => 0,
            ];
        }

        $config = $this->getOltConnectionConfig();
        $res = $this->oltGateway->readPonAndOptical($config);
        if (! $res['success']) {
            MonitoringHeartbeat::touchKey('olt_poll', 'error', $res['message']);

            return ['skipped' => false, 'message' => $res['message'], 'pon_down' => 0, 'optical_bad' => 0];
        }

        $confirmHits = max(1, (int) Setting::getValue('monitoring.confirm_fail_checks', 3));
        $recoverHits = max(1, (int) Setting::getValue('monitoring.confirm_recover_checks', 2));
        $rxWarn = (float) Setting::getValue('monitoring.olt_rx_warn_dbm', -26.0);
        $rxCrit = (float) Setting::getValue('monitoring.olt_rx_critical_dbm', -28.5);

        $ponDown = 0;
        foreach ($res['pon_ports'] as $port) {
            $portName = (string) ($port['port'] ?? 'PON');
            $key = 'olt_pon_down:'.str($portName)->slug('-');
            if (($port['status'] ?? 'up') === 'down') {
                $ponDown++;
                $this->recordFailure(
                    incidentKey: $key,
                    category: 'olt_pon_down',
                    severity: 'critical',
                    locationLabel: "OLT {$detectedModel} · {$portName}",
                    suspectedCause: 'SFP PON bermasalah, kabel feeder utama putus, atau port PON ter-disable.',
                    confirmHits: $confirmHits,
                    affectedCount: (int) ($port['total_onus'] ?? 0),
                );
            } else {
                $this->recordSuccess($key, $recoverHits);
            }
        }

        $badByPort = [];
        foreach ($res['onus'] as $onu) {
            $rx = $onu['rx_dbm'] ?? null;
            if ($rx === null || $rx > $rxWarn) {
                continue;
            }
            $port = (string) ($onu['pon_port'] ?? 'PON');
            $badByPort[$port][] = [
                'name' => "{$onu['name']} ({$rx} dBm)",
                'critical' => $rx <= $rxCrit,
            ];
        }

        $activeOptKeys = [];
        $opticalBad = 0;
        foreach ($badByPort as $portName => $items) {
            $key = 'olt_optical_bad:'.str($portName)->slug('-');
            $activeOptKeys[] = $key;
            $opticalBad += count($items);
            $hasCrit = collect($items)->contains(fn (array $i): bool => $i['critical']);

            $this->recordFailure(
                incidentKey: $key,
                category: 'olt_optical_bad',
                severity: $hasCrit ? 'critical' : 'warning',
                locationLabel: "OLT {$detectedModel} · {$portName} (Rx ≤ {$rxWarn} dBm)",
                suspectedCause: 'Redaman kabel tinggi akibat tekukan, sambungan kotor, atau splitter melemah.',
                confirmHits: $confirmHits,
                affectedCustomers: array_map(fn (array $i): array => ['name' => $i['name']], $items),
                affectedCount: count($items),
                suppressed: $this->hasOpenPonDown($portName),
            );
        }

        MonitoringIncident::query()
            ->where('category', 'olt_optical_bad')
            ->whereIn('status', ['suspected', 'open'])
            ->whereNotIn('incident_key', $activeOptKeys)
            ->each(fn (MonitoringIncident $inc) => $this->recordSuccess($inc->incident_key, $recoverHits));

        MonitoringHeartbeat::touchKey('olt_poll', 'ok', "PON down: {$ponDown}, ONT redaman buruk: {$opticalBad}.");

        return [
            'skipped' => false,
            'message' => "Polling OLT selesai: PON down {$ponDown}, ONT redaman buruk {$opticalBad}.",
            'pon_down' => $ponDown,
            'optical_bad' => $opticalBad,
        ];
    }

    /**
     * Watchdog internal + ping dead-man's-switch eksternal agar pemilik tetap
     * mendapat peringatan walau cron/scheduler/VPS mati total.
     *
     * @return array{stale_checks: array<int, string>, pinged_external: bool}
     */
    public function runWatchdog(): array
    {
        $staleMinutes = max(3, (int) Setting::getValue('monitoring.watchdog_stale_minutes', 10));
        $staleChecks = [];

        foreach (['check_alerts' => 'Cek Router & Netwatch (1 mnt)', 'router_poll' => 'Polling Trafik & Sesi (5 mnt)'] as $key => $label) {
            $hb = MonitoringHeartbeat::query()->find($key);
            if (! $hb || ! $hb->last_run_at) {
                continue;
            }
            $minsAgo = (int) $hb->last_run_at->diffInMinutes(now());
            if ($minsAgo >= $staleMinutes) {
                $staleChecks[] = "{$label} (terakhir {$minsAgo} menit lalu)";
            }
        }

        if ($staleChecks !== []) {
            $this->recordFailure(
                incidentKey: 'watchdog_stale:scheduler',
                category: 'watchdog_stale',
                severity: 'critical',
                locationLabel: 'Aplikasi Monitoring TantriCell',
                suspectedCause: 'Cron schedule:run berhenti, queue worker macet, atau proses polling menggantung.',
                confirmHits: 1,
                affectedCount: count($staleChecks),
                affectedCustomers: array_map(fn (string $s): array => ['name' => $s], $staleChecks),
            );
        } else {
            $this->recordSuccess('watchdog_stale:scheduler', 1);
        }

        // Ping external dead-man's-switch (HTTPS only, timeout singkat 5s)
        $pingedExternal = false;
        $webhookUrl = trim((string) Setting::getValue('monitoring.heartbeat_webhook_url', ''));
        if ($webhookUrl !== '' && str_starts_with($webhookUrl, 'https://') && filter_var($webhookUrl, FILTER_VALIDATE_URL)) {
            try {
                $res = Http::timeout(5)->get($webhookUrl);
                $pingedExternal = $res->successful();
            } catch (Throwable) {
                $pingedExternal = false;
            }
        }

        MonitoringHeartbeat::touchKey('watchdog', 'ok', 'Stale: '.count($staleChecks).', external ping: '.($pingedExternal ? 'ok' : 'skip/fail'));

        return [
            'stale_checks' => $staleChecks,
            'pinged_external' => $pingedExternal,
        ];
    }

    /**
     * @return array{host: string, port: int, community: string, pon_mode: string}
     */
    public function getOltConnectionConfig(): array
    {
        $encCommunity = (string) Setting::getValue('monitoring.olt_snmp_community_enc', '');
        $community = '';
        if ($encCommunity !== '') {
            try {
                $community = Crypt::decryptString($encCommunity);
            } catch (Throwable) {
                $community = '';
            }
        }

        return [
            'host' => trim((string) Setting::getValue('monitoring.olt_host', '')),
            'port' => (int) Setting::getValue('monitoring.olt_snmp_port', 161),
            'community' => $community,
            'pon_mode' => 'EPON',
        ];
    }

    private function shouldCreateAutoTicket(string $category): bool
    {
        if (! (bool) Setting::getValue('monitoring.auto_ticket_enabled', true)) {
            return false;
        }

        return $category !== 'watchdog_stale';
    }

    /**
     * Buat tiket otomatis terbuka untuk SEMUA teknisi (technician_id = null).
     */
    private function createAutoTicket(MonitoringIncident $incident): Ticket
    {
        $lines = [
            "Insiden otomatis: {$incident->categoryLabel()}",
            "Lokasi: {$incident->location_label}",
            'Waktu mulai: '.($incident->first_seen_at?->translatedFormat('d M Y, H:i') ?? now()->translatedFormat('d M Y, H:i')).' WIB',
            "Terkonfirmasi: {$incident->consecutive_hits}x pengecekan berturut-turut",
            "Dugaan penyebab: {$incident->suspected_cause}",
        ];

        $affected = $incident->affected_customers ?? [];
        if ($affected !== []) {
            $names = array_map(fn (array $a): string => isset($a['code']) ? "{$a['name']} ({$a['code']})" : $a['name'], array_slice($affected, 0, 15));
            $lines[] = "Terdampak ({$incident->affected_count}): ".implode(', ', $names);
            if ($incident->affected_count > 15) {
                $lines[] = '...dan '.($incident->affected_count - 15).' lainnya.';
            }
        }

        return Ticket::query()->create([
            'customer_id' => $incident->customer_id,
            'router_id' => $incident->router_id,
            'odp_id' => $incident->odp_id,
            'technician_id' => null, // Sesuai keputusan pemilik: terbuka untuk semua teknisi
            'category' => $incident->categoryLabel(),
            'priority' => $incident->severity === 'critical' ? TicketPriority::Urgent : TicketPriority::High,
            'status' => TicketStatus::Open,
            'source' => 'auto_monitoring',
            'incident_id' => $incident->id,
            'description' => implode("\n", $lines),
        ]);
    }

    private function appendRecoveryNoteToTicket(MonitoringIncident $incident, string $durationText): void
    {
        if (! $incident->ticket_id) {
            return;
        }
        $ticket = Ticket::query()->find($incident->ticket_id);
        if (! $ticket) {
            return;
        }

        $recoveredAt = $incident->recovered_at?->translatedFormat('d M Y, H:i') ?? now()->translatedFormat('d M Y, H:i');
        $note = "\n\n[Sistem - PULIH pukul {$recoveredAt} WIB | Lama gangguan: {$durationText}]";
        $ticket->update([
            'description' => trim((string) $ticket->description).$note,
        ]);
    }

    private function formatOpenMessage(MonitoringIncident $incident): string
    {
        $sevTag = $incident->severity === 'critical' ? '[KRITIS]' : '[PERINGATAN]';
        $lines = [
            "{$sevTag} {$incident->categoryLabel()}",
            "Lokasi: {$incident->location_label}",
        ];

        $affected = $incident->affected_customers ?? [];
        if ($affected !== []) {
            $lines[] = "Terdampak: {$incident->affected_count} item/pelanggan";
            foreach (array_slice($affected, 0, 15) as $item) {
                $label = isset($item['code']) ? "{$item['name']} ({$item['code']})" : $item['name'];
                $lines[] = "- {$label}";
            }
            if ($incident->affected_count > 15) {
                $lines[] = '- ...dan '.($incident->affected_count - 15).' lainnya';
            }
        }

        $startTime = ($incident->first_seen_at ?? now())->translatedFormat('d M Y, H:i');
        $lines[] = "Waktu mulai: {$startTime} WIB (terkonfirmasi {$incident->consecutive_hits}x cek)";
        $lines[] = "Dugaan penyebab: {$incident->suspected_cause}";

        if ($incident->ticket_id && ($ticket = Ticket::query()->find($incident->ticket_id))) {
            $lines[] = "Tiket teknisi: {$ticket->code} (terbuka untuk semua teknisi)";
        }

        return implode("\n", $lines);
    }

    private function formatRecoveredMessage(MonitoringIncident $incident, string $durationText): string
    {
        $startTime = ($incident->first_seen_at ?? $incident->opened_at ?? now())->translatedFormat('d M Y, H:i');
        $endTime = ($incident->recovered_at ?? now())->translatedFormat('d M Y, H:i');

        $lines = [
            "[PULIH] {$incident->categoryLabel()}",
            "Lokasi: {$incident->location_label}",
            "Waktu mulai: {$startTime} WIB",
            "Waktu pulih: {$endTime} WIB",
            "Lama gangguan: {$durationText}",
        ];

        if ($incident->ticket_id && ($ticket = Ticket::query()->find($incident->ticket_id))) {
            $lines[] = "Tiket terkait: {$ticket->code} (menunggu konfirmasi teknisi)";
        }

        return implode("\n", $lines);
    }

    private function sendToTelegramGroup(string $message): bool
    {
        $chatId = trim((string) Setting::getValue('monitoring.telegram_chat_id', ''));
        if ($chatId === '' || trim((string) config('services.telegram.bot_token', '')) === '') {
            return false;
        }

        return $this->telegram->send($chatId, $message);
    }

    private function ensureSuspectedPrefix(string $cause): string
    {
        $cause = trim($cause);
        if (str_starts_with($cause, '[Dugaan]')) {
            return $cause;
        }

        return "[Dugaan] {$cause}";
    }

    private function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds} detik";
        }
        $minutes = intdiv($seconds, 60);
        $remSec = $seconds % 60;
        if ($minutes < 60) {
            return $remSec > 0 ? "{$minutes} menit {$remSec} detik" : "{$minutes} menit";
        }
        $hours = intdiv($minutes, 60);
        $remMin = $minutes % 60;

        return $remMin > 0 ? "{$hours} jam {$remMin} menit" : "{$hours} jam";
    }
}
