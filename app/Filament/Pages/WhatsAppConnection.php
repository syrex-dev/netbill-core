<?php

namespace App\Filament\Pages;

use App\Contracts\WhatsAppGateway;
use App\Support\PhoneNormalizer;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class WhatsAppConnection extends Page
{
    protected string $view = 'filament.pages.whatsapp-connection';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'WhatsApp';

    protected static ?string $navigationLabel = 'Koneksi WhatsApp';

    protected static ?string $title = 'Koneksi WhatsApp';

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

    public string $lastCheckedAt = '';

    public string $activePreset = 'koneksi';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('whatsapp.manage') ?? false;
    }

    public function mount(WhatsAppGateway $gateway): void
    {
        $this->refreshStatus($gateway);
    }

    public function refreshStatus(WhatsAppGateway $gateway): void
    {
        $this->connection = $gateway->getStatus();
        $this->qrDataUri = $this->connection['connected'] ? null : $gateway->getQrCodeDataUri();
        $this->lastCheckedAt = now()->format('H:i:s');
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

    public function applyPreset(string $preset): void
    {
        $this->activePreset = $preset;

        $this->testBody = match ($preset) {
            'tagihan' => "Halo Bapak/Ibu,\n\nPengingat tagihan WiFi TantriCell bulan ini sudah terbit. Pembayaran dapat dilakukan melalui kolektor lapangan atau transfer manual.\n\nTerima kasih.",
            'gangguan' => "Info Layanan TantriCell:\n\nSaat ini sedang dilakukan pengecekan jaringan di area Anda. Tim teknisi sedang menindaklanjuti agar koneksi segera normal kembali.",
            default => 'Pesan uji koneksi dari TantriCell RT RW Net.',
        };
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

    /**
     * @return array{label: string, tone: string, summary: string}
     */
    public function getStatusMetaProperty(): array
    {
        if ($this->connection['connected']) {
            return [
                'label' => 'Terhubung',
                'tone' => 'success',
                'summary' => 'Perangkat tertaut aktif dan siap mengirim pengingat tagihan serta notifikasi.',
            ];
        }

        return match (strtoupper((string) ($this->connection['status'] ?? 'UNKNOWN'))) {
            'SCAN_QR_CODE' => [
                'label' => 'Menunggu Scan QR',
                'tone' => 'warning',
                'summary' => 'Scan QR Code melalui menu Perangkat Tertaut di aplikasi WhatsApp Anda.',
            ],
            'STARTING' => [
                'label' => 'Memulai Sesi',
                'tone' => 'info',
                'summary' => 'Engine WhatsApp sedang menyiapkan sesi dan QR Code. Halaman diperbarui otomatis.',
            ],
            'STOPPED' => [
                'label' => 'Terhenti',
                'tone' => 'neutral',
                'summary' => 'Sesi belum berjalan. Klik Sambungkan untuk memulai dan memunculkan QR Code.',
            ],
            'UNREACHABLE', 'ERROR', 'FAILED' => [
                'label' => 'Tidak Terjangkau',
                'tone' => 'danger',
                'summary' => 'Server gateway WhatsApp belum merespons. Periksa container atau gunakan mode simulasi.',
            ],
            default => [
                'label' => 'Belum Terhubung',
                'tone' => 'warning',
                'summary' => 'Perlu menautkan ulang perangkat WhatsApp sebelum pengiriman berjalan.',
            ],
        };
    }

    public function getFormattedPhoneProperty(): ?string
    {
        $raw = preg_replace('/\D+/', '', (string) ($this->connection['phone'] ?? ''));
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, '62')) {
            $rest = substr($raw, 2);
            if (strlen($rest) >= 10) {
                return '+62 '.substr($rest, 0, 3).'-'.substr($rest, 3, 4).'-'.substr($rest, 7);
            }

            return '+62 '.$rest;
        }

        return $raw;
    }

    public function getEngineLabelProperty(): string
    {
        $driver = strtolower((string) config('services.waha.driver', 'waha'));
        if ($driver === 'fake') {
            return 'Simulasi (Offline)';
        }

        $engine = strtoupper((string) config('services.waha.engine', 'NOWEB'));

        return $engine === 'NOWEB' ? 'NOWEB (Baileys)' : $engine;
    }
}
