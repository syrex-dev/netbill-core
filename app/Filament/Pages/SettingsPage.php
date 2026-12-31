<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\PaymentChannels;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Livewire\WithFileUploads;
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

    public string $billingBankAccounts = '';

    public string $billingDoorToDoorNote = '';

    /** @var array<int, array{type: string, provider: string, account_number: string, account_name: string}> */
    public array $paymentChannels = [];

    public $qrisImage = null;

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

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    public function mount(): void
    {
        $this->businessName = (string) Setting::getValue('business.name', 'TantriCell');
        $this->issueDaysBeforeDue = (int) Setting::getValue('billing.issue_days_before_due', 7);
        $this->isolationGraceDays = (int) Setting::getValue('billing.isolation_grace_days', 7);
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
        ]);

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

        Notification::make()
            ->title('Pengaturan berhasil disimpan')
            ->success()
            ->send();
    }
}
