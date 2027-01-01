<?php

namespace App\Filament\Pages;

use App\Contracts\OltGateway;
use App\Models\Setting;
use App\Support\PaymentChannels;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;

class SettingsPage extends Page
{
    use WithFileUploads;

    protected string $view = 'filament.pages.settings-page';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?string $navigationLabel = 'Pengaturan Sistem';

    protected static ?string $title = 'Pengaturan Sistem';

    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 7;

    public string $businessName = 'TantriCell';

    public int $issueDaysBeforeDue = 7;

    public int $isolationGraceDays = 7;

    public string $billingMode = 'postpaid';

    public bool $billingProrataEnabled = true;

    public int $billingInstallationFee = 0;

    public string $billingBankAccounts = '';

    public string $billingDoorToDoorNote = '';

    /** @var array<int, array{type: string, provider: string, account_number: string, account_name: string}> */
    public array $paymentChannels = [];

    public mixed $qrisImage = null;

    public ?string $existingQrisPath = null;

    public string $qrisMerchantName = '';

    public string $qrisNmid = '';

    public string $waStartHour = '08:00';

    public string $waEndHour = '20:00';

    public int $waDelayMin = 8;

    public int $waDelayMax = 20;

    public int $waDailyLimit = 200;

    public bool $mikrotikSimulation = true;

    public string $mikrotikIsolationProfile = 'isolir';

    public string $monitoringOwnerWhatsapp = '';

    public string $monitoringTelegramChatId = '';

    public int $monitoringCooldownMinutes = 30;

    public int $monitoringMassDisconnectThreshold = 5;

    public int $monitoringBackupRetentionDays = 30;

    // Bagian 12.7 - Deteksi Dini Gangguan, Watchdog & OLT HSGQ EPON
    public int $confirmFailChecks = 3;

    public int $confirmRecoverChecks = 2;

    public int $odpConfirmChecks = 2;

    public bool $wanCheckEnabled = false;

    public string $wanPingTargets = '1.1.1.1,8.8.8.8';

    public int $odpDisconnectThreshold = 3;

    public int $areaDisconnectThreshold = 5;

    public int $flappingThreshold = 5;

    public int $flappingWindowMinutes = 60;

    public int $cpuHighPercent = 85;

    public int $tempHighCelsius = 70;

    public string $voltageMin = '';

    public string $voltageMax = '';

    /** @var array<string, float|int> */
    public array $voltageBaselines = [];

    public bool $autoTicketEnabled = true;

    public int $watchdogStaleMinutes = 10;

    public string $heartbeatWebhookUrl = '';

    public string $oltHost = '';

    public int $oltSnmpPort = 161;

    public string $oltSnmpCommunity = '';

    public bool $oltCommunitySaved = false;

    public string $oltDetectedModel = '';

    public string $oltDetectedFirmware = '';

    public string $oltDetectedSysDescr = '';

    public bool $oltVerified = false;

    public bool $oltEnabled = false;

    public float $oltRxWarnDbm = -26.0;

    public float $oltRxCriticalDbm = -28.5;

    public string $oltDetectMessage = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('settings.manage') ?? false;
    }

    public function mount(): void
    {
        $this->businessName = (string) Setting::getValue('business.name', 'TantriCell');
        $this->issueDaysBeforeDue = (int) Setting::getValue('billing.issue_days_before_due', 7);
        $this->isolationGraceDays = (int) Setting::getValue('billing.isolation_grace_days', 7);
        $this->billingMode = in_array(Setting::getValue('billing.mode', 'postpaid'), ['postpaid', 'prepaid'], true)
            ? (string) Setting::getValue('billing.mode', 'postpaid')
            : 'postpaid';
        $this->billingProrataEnabled = (bool) Setting::getValue('billing.prorata_enabled', true);
        $this->billingInstallationFee = (int) Setting::getValue('billing.installation_fee', 0);
        $this->billingBankAccounts = (string) Setting::getValue('billing.bank_accounts', '');
        $this->billingDoorToDoorNote = (string) Setting::getValue(
            'billing.door_to_door_note',
            'Pembayaran dapat dilakukan melalui tim penagihan (kolektor) langsung ke rumah atau transfer manual ke rekening resmi usaha.'
        );
        $this->paymentChannels = PaymentChannels::all();
        $qris = PaymentChannels::qrisInfo();
        $this->existingQrisPath = $qris['path'];
        $this->qrisMerchantName = $qris['merchant_name'];
        $this->qrisNmid = $qris['nmid'];
        $this->waStartHour = (string) Setting::getValue('whatsapp.send_start_hour', '08:00');
        $this->waEndHour = (string) Setting::getValue('whatsapp.send_end_hour', '20:00');
        $this->waDelayMin = (int) Setting::getValue('whatsapp.delay_min_seconds', 8);
        $this->waDelayMax = (int) Setting::getValue('whatsapp.delay_max_seconds', 20);
        $this->waDailyLimit = (int) Setting::getValue('whatsapp.daily_limit', 200);
        $this->mikrotikSimulation = (bool) Setting::getValue('mikrotik.simulation_mode', true);
        $this->mikrotikIsolationProfile = (string) Setting::getValue('mikrotik.isolation_profile', 'isolir');
        $this->monitoringOwnerWhatsapp = (string) Setting::getValue('monitoring.owner_whatsapp', '');
        $this->monitoringTelegramChatId = (string) Setting::getValue('monitoring.telegram_chat_id', '');
        $this->monitoringCooldownMinutes = (int) Setting::getValue('monitoring.alert_cooldown_minutes', 30);
        $this->monitoringMassDisconnectThreshold = (int) Setting::getValue('monitoring.mass_disconnect_threshold', 5);
        $this->monitoringBackupRetentionDays = (int) Setting::getValue('monitoring.backup_retention_days', 30);
        $this->confirmFailChecks = (int) Setting::getValue('monitoring.confirm_fail_checks', 3);
        $this->confirmRecoverChecks = (int) Setting::getValue('monitoring.confirm_recover_checks', 2);
        $this->odpConfirmChecks = (int) Setting::getValue('monitoring.odp_confirm_checks', 2);
        $this->wanCheckEnabled = (bool) Setting::getValue('monitoring.wan_check_enabled', false);
        $this->wanPingTargets = (string) Setting::getValue('monitoring.wan_ping_targets', '1.1.1.1,8.8.8.8');
        $this->odpDisconnectThreshold = (int) Setting::getValue('monitoring.odp_disconnect_threshold', 3);
        $this->areaDisconnectThreshold = (int) Setting::getValue('monitoring.area_disconnect_threshold', 5);
        $this->flappingThreshold = (int) Setting::getValue('monitoring.flapping_threshold', 5);
        $this->flappingWindowMinutes = (int) Setting::getValue('monitoring.flapping_window_minutes', 60);
        $this->cpuHighPercent = (int) Setting::getValue('monitoring.cpu_high_percent', 85);
        $this->tempHighCelsius = (int) Setting::getValue('monitoring.temp_high_celsius', 70);
        $vMin = Setting::getValue('monitoring.voltage_min', null);
        $vMax = Setting::getValue('monitoring.voltage_max', null);
        $this->voltageMin = is_numeric($vMin) ? (string) $vMin : '';
        $this->voltageMax = is_numeric($vMax) ? (string) $vMax : '';
        $rawBaselines = Setting::getValue('monitoring.voltage_baselines', []);
        $this->voltageBaselines = is_array($rawBaselines) ? $rawBaselines : [];
        $this->autoTicketEnabled = (bool) Setting::getValue('monitoring.auto_ticket_enabled', true);
        $this->watchdogStaleMinutes = (int) Setting::getValue('monitoring.watchdog_stale_minutes', 10);
        $this->heartbeatWebhookUrl = (string) Setting::getValue('monitoring.heartbeat_webhook_url', '');
        $this->oltHost = (string) Setting::getValue('monitoring.olt_host', '');
        $this->oltSnmpPort = (int) Setting::getValue('monitoring.olt_snmp_port', 161);
        $this->oltCommunitySaved = trim((string) Setting::getValue('monitoring.olt_snmp_community_enc', '')) !== '';
        $this->oltDetectedModel = (string) Setting::getValue('monitoring.olt_detected_model', '');
        $this->oltDetectedFirmware = (string) Setting::getValue('monitoring.olt_detected_firmware', '');
        $this->oltDetectedSysDescr = (string) Setting::getValue('monitoring.olt_detected_sysdescr', '');
        $this->oltVerified = (bool) Setting::getValue('monitoring.olt_verified', false);
        $this->oltEnabled = (bool) Setting::getValue('monitoring.olt_enabled', false);
        $this->oltRxWarnDbm = (float) Setting::getValue('monitoring.olt_rx_warn_dbm', -26.0);
        $this->oltRxCriticalDbm = (float) Setting::getValue('monitoring.olt_rx_critical_dbm', -28.5);
    }

    public function detectOlt(): void
    {
        $host = trim($this->oltHost);
        if ($host === '' || filter_var($host, FILTER_VALIDATE_IP) === false) {
            Notification::make()->title('IP OLT harus berupa alamat IP privat VPN yang valid.')->danger()->send();

            return;
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
            Notification::make()->title('Demi keamanan, IP OLT wajib IP privat (hanya lewat VPN WireGuard), bukan IP publik.')->danger()->send();

            return;
        }

        $community = trim($this->oltSnmpCommunity);
        if ($community === '' && $this->oltCommunitySaved) {
            try {
                $community = Crypt::decryptString((string) Setting::getValue('monitoring.olt_snmp_community_enc', ''));
            } catch (Throwable) {
                $community = '';
            }
        }

        $lower = strtolower($community);
        if ($community === '' || in_array($lower, ['public', 'private'], true)) {
            Notification::make()->title('Community SNMP wajib diisi dan tidak boleh "public" atau "private".')->danger()->send();

            return;
        }

        $result = app(OltGateway::class)->detectDevice([
            'host' => $host,
            'port' => $this->oltSnmpPort,
            'community' => $community,
            'pon_mode' => 'EPON',
        ]);

        if (! $result['success']) {
            $this->oltDetectMessage = $result['message'];
            Notification::make()->title('Deteksi OLT gagal')->body($result['message'])->danger()->send();

            return;
        }

        $this->oltDetectedModel = (string) ($result['model'] ?? '');
        $this->oltDetectedFirmware = (string) ($result['firmware'] ?? '');
        $this->oltDetectedSysDescr = (string) ($result['sys_descr'] ?? '');
        $this->oltVerified = false;
        $this->oltEnabled = false;
        $this->oltDetectMessage = $result['message'].' (OID HSGQ masih berstatus BELUM DIVERIFIKASI).';

        Setting::setValue('monitoring.olt_host', $host, 'monitoring');
        Setting::setValue('monitoring.olt_snmp_port', (int) $this->oltSnmpPort, 'monitoring');
        if (trim($this->oltSnmpCommunity) !== '') {
            Setting::setValue('monitoring.olt_snmp_community_enc', Crypt::encryptString($community), 'monitoring');
            $this->oltCommunitySaved = true;
            $this->oltSnmpCommunity = '';
        }
        Setting::setValue('monitoring.olt_detected_model', $this->oltDetectedModel, 'monitoring');
        Setting::setValue('monitoring.olt_detected_firmware', $this->oltDetectedFirmware, 'monitoring');
        Setting::setValue('monitoring.olt_detected_sysdescr', $this->oltDetectedSysDescr, 'monitoring');
        Setting::setValue('monitoring.olt_verified', false, 'monitoring');
        Setting::setValue('monitoring.olt_enabled', false, 'monitoring');

        Notification::make()
            ->title('Model OLT terdeteksi: '.$this->oltDetectedModel)
            ->body('Periksa kesesuaian model/firmware, lalu centang verifikasi sebelum mengaktifkan pemantauan OLT.')
            ->warning()
            ->send();
    }

    public function addPaymentChannel(): void
    {
        $this->paymentChannels[] = [
            'type' => 'bank',
            'provider' => '',
            'account_number' => '',
            'account_name' => '',
        ];
    }

    public function removePaymentChannel(int $index): void
    {
        unset($this->paymentChannels[$index]);
        $this->paymentChannels = array_values($this->paymentChannels);
    }

    public function removeQris(): void
    {
        $current = PaymentChannels::qrisInfo();
        if ($current['path'] !== null && Storage::disk('local')->exists($current['path'])) {
            Storage::disk('local')->delete($current['path']);
        }
        Setting::setValue('billing.qris_image_path', '', 'billing');
        $this->existingQrisPath = null;
        $this->qrisImage = null;

        Notification::make()
            ->title('Gambar QRIS dihapus')
            ->warning()
            ->send();
    }

    public function save(): void
    {
        $this->validate([
            'businessName' => ['required', 'string', 'max:100'],
            'issueDaysBeforeDue' => ['required', 'integer', 'min:1', 'max:28'],
            'isolationGraceDays' => ['required', 'integer', 'min:1', 'max:60'],
            'billingMode' => ['required', 'in:postpaid,prepaid'],
            'billingInstallationFee' => ['required', 'integer', 'min:0', 'max:100000000'],
            'billingBankAccounts' => ['nullable', 'string', 'max:1000'],
            'billingDoorToDoorNote' => ['nullable', 'string', 'max:500'],
            'paymentChannels' => ['array', 'max:20'],
            'paymentChannels.*.type' => ['required', 'in:bank,ewallet'],
            'paymentChannels.*.provider' => ['nullable', 'string', 'max:60'],
            'paymentChannels.*.account_number' => ['nullable', 'string', 'max:60'],
            'paymentChannels.*.account_name' => ['nullable', 'string', 'max:120'],
            'qrisImage' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'qrisMerchantName' => ['nullable', 'string', 'max:120'],
            'qrisNmid' => ['nullable', 'string', 'max:60'],
            'waStartHour' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'waEndHour' => ['required', 'regex:/^\d{2}:\d{2}$/'],
            'waDelayMin' => ['required', 'integer', 'min:0', 'max:120'],
            'waDelayMax' => ['required', 'integer', 'gte:waDelayMin', 'max:300'],
            'waDailyLimit' => ['required', 'integer', 'min:1', 'max:5000'],
            'mikrotikIsolationProfile' => ['required', 'string', 'max:100'],
            'monitoringOwnerWhatsapp' => ['nullable', 'string', 'max:20'],
            'monitoringTelegramChatId' => ['nullable', 'string', 'max:64'],
            'monitoringCooldownMinutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'monitoringMassDisconnectThreshold' => ['required', 'integer', 'min:1', 'max:500'],
            'monitoringBackupRetentionDays' => ['required', 'integer', 'min:1', 'max:365'],
            'confirmFailChecks' => ['required', 'integer', 'min:1', 'max:10'],
            'confirmRecoverChecks' => ['required', 'integer', 'min:1', 'max:10'],
            'odpConfirmChecks' => ['required', 'integer', 'min:1', 'max:10'],
            'wanPingTargets' => ['nullable', 'string', 'max:255'],
            'odpDisconnectThreshold' => ['required', 'integer', 'min:2', 'max:100'],
            'areaDisconnectThreshold' => ['required', 'integer', 'min:2', 'max:200'],
            'flappingThreshold' => ['required', 'integer', 'min:2', 'max:50'],
            'flappingWindowMinutes' => ['required', 'integer', 'min:10', 'max:1440'],
            'cpuHighPercent' => ['required', 'integer', 'min:30', 'max:100'],
            'tempHighCelsius' => ['required', 'integer', 'min:40', 'max:110'],
            'voltageMin' => ['nullable', 'numeric', 'min:5', 'max:70'],
            'voltageMax' => ['nullable', 'numeric', 'min:5', 'max:70'],
            'watchdogStaleMinutes' => ['required', 'integer', 'min:3', 'max:120'],
            'heartbeatWebhookUrl' => ['nullable', 'url', 'starts_with:https://', 'max:500'],
            'oltHost' => ['nullable', 'ip'],
            'oltSnmpPort' => ['required', 'integer', 'min:1', 'max:65535'],
            'oltSnmpCommunity' => ['nullable', 'string', 'max:120'],
            'oltRxWarnDbm' => ['required', 'numeric', 'min:-45', 'max:-5'],
            'oltRxCriticalDbm' => ['required', 'numeric', 'min:-45', 'max:-5'],
        ]);

        // Tolak IP publik & community default untuk OLT SNMP
        $cleanOltHost = trim($this->oltHost);
        if ($cleanOltHost !== '' && filter_var($cleanOltHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
            $this->addError('oltHost', 'IP OLT wajib alamat privat VPN (WireGuard), bukan IP publik.');

            return;
        }

        $cleanCommunity = trim($this->oltSnmpCommunity);
        if ($cleanCommunity !== '' && in_array(strtolower($cleanCommunity), ['public', 'private'], true)) {
            $this->addError('oltSnmpCommunity', 'Community SNMP tidak boleh menggunakan "public" atau "private".');

            return;
        }

        if ($this->voltageMin !== '' && $this->voltageMax !== '' && (float) $this->voltageMax <= (float) $this->voltageMin) {
            $this->addError('voltageMax', 'Batas atas voltase harus lebih besar dari batas bawah.');

            return;
        }

        $canEnableOlt = $this->oltDetectedModel !== '' && $this->oltVerified;
        if ($this->oltEnabled && ! $canEnableOlt) {
            $this->oltEnabled = false;
            $this->addError('oltEnabled', 'Deteksi dan verifikasi model/firmware OLT terlebih dahulu sebelum mengaktifkan.');

            return;
        }

        $cleanChannels = [];
        foreach ($this->paymentChannels as $ch) {
            $provider = trim((string) ($ch['provider'] ?? ''));
            $number = trim((string) ($ch['account_number'] ?? ''));
            $name = trim((string) ($ch['account_name'] ?? ''));
            if ($provider === '' && $number === '') {
                continue;
            }
            $cleanChannels[] = [
                'type' => (($ch['type'] ?? 'bank') === 'ewallet') ? 'ewallet' : 'bank',
                'provider' => $provider,
                'account_number' => $number,
                'account_name' => $name,
            ];
        }
        $this->paymentChannels = $cleanChannels;

        Setting::setValue('billing.payment_channels', $cleanChannels, 'billing', 'Daftar rekening bank & e-wallet resmi (manual, tanpa payment gateway).');
        $syncedBankText = $cleanChannels !== []
            ? PaymentChannels::toLinesText($cleanChannels)
            : trim($this->billingBankAccounts);
        $this->billingBankAccounts = $syncedBankText;

        if ($this->qrisImage) {
            $oldQris = PaymentChannels::qrisInfo();
            if ($oldQris['path'] !== null && Storage::disk('local')->exists($oldQris['path'])) {
                Storage::disk('local')->delete($oldQris['path']);
            }
            $storedPath = $this->qrisImage->store('settings/qris', 'local');
            Setting::setValue('billing.qris_image_path', $storedPath, 'billing', 'Path gambar QRIS statis di disk privat.');
            $this->existingQrisPath = $storedPath;
            $this->qrisImage = null;
        }
        Setting::setValue('billing.qris_merchant_name', trim($this->qrisMerchantName), 'billing');
        Setting::setValue('billing.qris_nmid', trim($this->qrisNmid), 'billing');

        Setting::setValue('business.name', trim($this->businessName), 'business');
        Setting::setValue('billing.issue_days_before_due', (int) $this->issueDaysBeforeDue, 'billing');
        Setting::setValue('billing.isolation_grace_days', (int) $this->isolationGraceDays, 'billing');
        Setting::setValue('billing.mode', $this->billingMode === 'prepaid' ? 'prepaid' : 'postpaid', 'billing');
        Setting::setValue('billing.prorata_enabled', (bool) $this->billingProrataEnabled, 'billing');
        Setting::setValue('billing.installation_fee', max(0, (int) $this->billingInstallationFee), 'billing');
        Setting::setValue('billing.bank_accounts', $syncedBankText, 'billing');
        Setting::setValue('billing.door_to_door_note', trim($this->billingDoorToDoorNote), 'billing');
        Setting::setValue('whatsapp.send_start_hour', trim($this->waStartHour), 'whatsapp');
        Setting::setValue('whatsapp.send_end_hour', trim($this->waEndHour), 'whatsapp');
        Setting::setValue('whatsapp.delay_min_seconds', (int) $this->waDelayMin, 'whatsapp');
        Setting::setValue('whatsapp.delay_max_seconds', (int) $this->waDelayMax, 'whatsapp');
        Setting::setValue('whatsapp.daily_limit', (int) $this->waDailyLimit, 'whatsapp');
        Setting::setValue('mikrotik.simulation_mode', (bool) $this->mikrotikSimulation, 'mikrotik');
        Setting::setValue('mikrotik.isolation_profile', trim($this->mikrotikIsolationProfile), 'mikrotik');
        Setting::setValue('monitoring.owner_whatsapp', trim($this->monitoringOwnerWhatsapp), 'monitoring');
        Setting::setValue('monitoring.telegram_chat_id', trim($this->monitoringTelegramChatId), 'monitoring');
        Setting::setValue('monitoring.alert_cooldown_minutes', (int) $this->monitoringCooldownMinutes, 'monitoring');
        Setting::setValue('monitoring.mass_disconnect_threshold', (int) $this->monitoringMassDisconnectThreshold, 'monitoring');
        Setting::setValue('monitoring.backup_retention_days', (int) $this->monitoringBackupRetentionDays, 'monitoring');
        Setting::setValue('monitoring.confirm_fail_checks', (int) $this->confirmFailChecks, 'monitoring');
        Setting::setValue('monitoring.confirm_recover_checks', (int) $this->confirmRecoverChecks, 'monitoring');
        Setting::setValue('monitoring.odp_confirm_checks', (int) $this->odpConfirmChecks, 'monitoring');
        Setting::setValue('monitoring.wan_check_enabled', (bool) $this->wanCheckEnabled, 'monitoring');
        Setting::setValue('monitoring.wan_ping_targets', trim($this->wanPingTargets) ?: '1.1.1.1,8.8.8.8', 'monitoring');
        Setting::setValue('monitoring.odp_disconnect_threshold', (int) $this->odpDisconnectThreshold, 'monitoring');
        Setting::setValue('monitoring.area_disconnect_threshold', (int) $this->areaDisconnectThreshold, 'monitoring');
        Setting::setValue('monitoring.flapping_threshold', (int) $this->flappingThreshold, 'monitoring');
        Setting::setValue('monitoring.flapping_window_minutes', (int) $this->flappingWindowMinutes, 'monitoring');
        Setting::setValue('monitoring.cpu_high_percent', (int) $this->cpuHighPercent, 'monitoring');
        Setting::setValue('monitoring.temp_high_celsius', (int) $this->tempHighCelsius, 'monitoring');
        Setting::setValue('monitoring.voltage_min', $this->voltageMin !== '' ? (float) $this->voltageMin : null, 'monitoring');
        Setting::setValue('monitoring.voltage_max', $this->voltageMax !== '' ? (float) $this->voltageMax : null, 'monitoring');
        Setting::setValue('monitoring.auto_ticket_enabled', (bool) $this->autoTicketEnabled, 'monitoring');
        Setting::setValue('monitoring.watchdog_stale_minutes', (int) $this->watchdogStaleMinutes, 'monitoring');
        Setting::setValue('monitoring.heartbeat_webhook_url', trim($this->heartbeatWebhookUrl), 'monitoring');
        Setting::setValue('monitoring.olt_host', $cleanOltHost, 'monitoring');
        Setting::setValue('monitoring.olt_snmp_port', (int) $this->oltSnmpPort, 'monitoring');
        if ($cleanCommunity !== '') {
            Setting::setValue('monitoring.olt_snmp_community_enc', Crypt::encryptString($cleanCommunity), 'monitoring');
            $this->oltCommunitySaved = true;
            $this->oltSnmpCommunity = '';
        }
        Setting::setValue('monitoring.olt_verified', (bool) $this->oltVerified, 'monitoring');
        Setting::setValue('monitoring.olt_enabled', (bool) $this->oltEnabled && $canEnableOlt, 'monitoring');
        Setting::setValue('monitoring.olt_rx_warn_dbm', (float) $this->oltRxWarnDbm, 'monitoring');
        Setting::setValue('monitoring.olt_rx_critical_dbm', (float) $this->oltRxCriticalDbm, 'monitoring');

        Notification::make()
            ->title('Pengaturan berhasil disimpan')
            ->success()
            ->send();
    }
}
