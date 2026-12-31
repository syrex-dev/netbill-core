<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppGateway;
use Illuminate\Support\Str;

class FakeWhatsAppGateway implements WhatsAppGateway
{
    public bool $connected = true;

    public bool $shouldFail = false;

    public string $failureMessage = 'Simulasi gagal kirim.';

    /** @var list<array{phone: string, body: string, gateway_id: string}> */
    public array $sentMessages = [];

    public function getStatus(): array
    {
        return [
            'connected' => $this->connected,
            'status' => $this->connected ? 'WORKING' : 'SCAN_QR_CODE',
            'phone' => $this->connected ? '6281100000000' : null,
            'name' => $this->connected ? 'TantriCell Simulasi' : null,
            'error' => null,
        ];
    }

    public function getQrCodeDataUri(): ?string
    {
        if ($this->connected) {
            return null;
        }

        // SVG QR placeholder sederhana untuk mode simulasi/test
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="180" height="180"><rect width="180" height="180" fill="#fff"/><rect x="20" y="20" width="50" height="50" fill="#000"/><rect x="110" y="20" width="50" height="50" fill="#000"/><rect x="20" y="110" width="50" height="50" fill="#000"/><text x="90" y="102" font-size="11" text-anchor="middle" fill="#0284c7">QR SIMULASI</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function connect(): array
    {
        $this->connected = true;

        return ['success' => true, 'message' => 'Mode simulasi: WhatsApp tersambung.'];
    }

    public function disconnect(): array
    {
        $this->connected = false;

        return ['success' => true, 'message' => 'Mode simulasi: WhatsApp diputuskan.'];
    }

    public function sendText(string $phone, string $body): array
    {
        if ($this->shouldFail) {
            return [
                'success' => false,
                'gateway_id' => null,
                'error' => $this->failureMessage,
            ];
        }

        $id = 'fake_'.Str::random(16);
        $this->sentMessages[] = [
            'phone' => $phone,
            'body' => $body,
            'gateway_id' => $id,
        ];

        return [
            'success' => true,
            'gateway_id' => $id,
            'error' => null,
        ];
    }
}
