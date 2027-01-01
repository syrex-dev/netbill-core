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

        // SVG QR placeholder rapi untuk simulasi alur Scan Perangkat Tertaut (Baileys / NOWEB)
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 210 210" width="210" height="210">'
            .'<rect width="210" height="210" rx="8" fill="#ffffff"/>'
            .'<rect x="14" y="14" width="54" height="54" rx="6" fill="none" stroke="#0f172a" stroke-width="8"/>'
            .'<rect x="28" y="28" width="26" height="26" rx="3" fill="#0f172a"/>'
            .'<rect x="142" y="14" width="54" height="54" rx="6" fill="none" stroke="#0f172a" stroke-width="8"/>'
            .'<rect x="156" y="28" width="26" height="26" rx="3" fill="#0f172a"/>'
            .'<rect x="14" y="142" width="54" height="54" rx="6" fill="none" stroke="#0f172a" stroke-width="8"/>'
            .'<rect x="28" y="156" width="26" height="26" rx="3" fill="#0f172a"/>'
            .'<g fill="#0f172a">'
            .'<rect x="82" y="18" width="10" height="10"/><rect x="102" y="18" width="10" height="10"/><rect x="122" y="18" width="10" height="10"/>'
            .'<rect x="82" y="38" width="10" height="10"/><rect x="112" y="38" width="20" height="10"/>'
            .'<rect x="92" y="58" width="20" height="10"/><rect x="122" y="58" width="10" height="10"/>'
            .'<rect x="18" y="82" width="10" height="10"/><rect x="38" y="82" width="20" height="10"/><rect x="14" y="102" width="14" height="10"/>'
            .'<rect x="42" y="112" width="14" height="10"/><rect x="18" y="122" width="18" height="10"/>'
            .'<rect x="148" y="82" width="14" height="10"/><rect x="172" y="82" width="20" height="10"/>'
            .'<rect x="148" y="102" width="24" height="10"/><rect x="182" y="102" width="10" height="20"/>'
            .'<rect x="142" y="126" width="14" height="10"/><rect x="166" y="126" width="14" height="10"/>'
            .'<rect x="82" y="142" width="12" height="12"/><rect x="106" y="142" width="20" height="12"/><rect x="138" y="148" width="12" height="12"/>'
            .'<rect x="160" y="148" width="32" height="12"/><rect x="82" y="166" width="24" height="12"/><rect x="118" y="166" width="16" height="26"/>'
            .'<rect x="146" y="170" width="22" height="12"/><rect x="178" y="170" width="14" height="22"/>'
            .'<rect x="82" y="184" width="14" height="10"/><rect x="102" y="184" width="10" height="10"/>'
            .'</g>'
            .'<rect x="68" y="82" width="74" height="46" rx="8" fill="#ffffff" stroke="#0d9488" stroke-width="2"/>'
            .'<text x="105" y="102" font-family="sans-serif" font-size="10" font-weight="700" text-anchor="middle" fill="#0f766e">SIMULASI</text>'
            .'<text x="105" y="117" font-family="sans-serif" font-size="9" font-weight="600" text-anchor="middle" fill="#475569">SCAN QR</text>'
            .'</svg>';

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
