<?php

namespace App\Filament\Pages;

use App\Contracts\WhatsAppGateway;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class WhatsAppConnection extends Page
{
    protected string $view = 'filament.pages.whatsapp-connection';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'WhatsApp';

    protected static ?string $navigationLabel = 'Koneksi WhatsApp';

    protected static ?string $title = 'Koneksi WhatsApp (WAHA)';

    protected static ?string $slug = 'whatsapp-connection';

    protected static ?int $navigationSort = 1;

    /** @var array{connected: bool, status: string, phone: ?string, name: ?string, error: ?string} */
    public array $connection = [
        'connected' => false,
        'status' => 'UNKNOWN',
        'phone' => null,
        'name' => null,
        'error' => null,
    ];

    public ?string $qrDataUri = null;

    public string $testPhone = '';

    public string $testBody = 'Pesan uji koneksi dari TantriCell RT RW Net.';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('whatsapp.manage') ?? false;
    }

    public function mount(WhatsAppGateway $gateway): void
    {
        $this->refreshStatus($gateway);
    }

    public function refreshStatus(WhatsAppGateway $gateway): void
    {
        $this->connection = $gateway->getStatus();
        $this->qrDataUri = $this->connection['connected'] ? null : $gateway->getQrCodeDataUri();
    }

    public function connect(WhatsAppGateway $gateway): void
    {
        $result = $gateway->connect();
        $this->refreshStatus($gateway);

        Notification::make()
            ->title($result['success'] ? 'Sesi dimulai' : 'Gagal memulai sesi')
            ->body($result['message'])
            ->{$result['success'] ? 'success' : 'danger'}()
            ->send();
    }

    public function disconnect(WhatsAppGateway $gateway): void
    {
        $result = $gateway->disconnect();
        $this->refreshStatus($gateway);

        Notification::make()
            ->title($result['success'] ? 'Sesi diputuskan' : 'Gagal memutuskan sesi')
            ->body($result['message'])
            ->{$result['success'] ? 'success' : 'danger'}()
            ->send();
    }

    public function sendTestMessage(WhatsAppGateway $gateway): void
    {
        $normalized = PhoneNormalizer::normalize($this->testPhone);
        if (! preg_match('/^62\d{8,15}$/', $normalized) || trim($this->testBody) === '') {
            Notification::make()
                ->title('Nomor atau isi pesan tidak valid')
                ->body('Masukkan nomor WA yang valid (08... atau 628...) dan isi pesan.')
                ->warning()
                ->send();

            return;
        }

        $result = $gateway->sendText($normalized, trim($this->testBody));

        Notification::make()
            ->title($result['success'] ? 'Pesan uji terkirim' : 'Gagal mengirim pesan uji')
            ->body($result['success']
                ? "Terkirim ke {$normalized} (ID: ".($result['gateway_id'] ?? '-').').'
                : ($result['error'] ?? 'Terjadi kesalahan.'))
            ->{$result['success'] ? 'success' : 'danger'}()
            ->send();
    }
}
