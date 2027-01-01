<?php

namespace App\Services\WhatsApp;

use App\Contracts\WhatsAppGateway;
use App\Support\PhoneNormalizer;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

class WahaWhatsAppGateway implements WhatsAppGateway
{
    private function client(): PendingRequest
    {
        $baseUrl = rtrim((string) config('services.waha.base_url', 'http://localhost:3000'), '/');
        $apiKey = (string) config('services.waha.api_key', '');
        $timeout = (int) config('services.waha.timeout', 15);

        $request = Http::baseUrl($baseUrl)->timeout($timeout)->acceptJson();

        if ($apiKey !== '') {
            $request = $request->withHeader('X-Api-Key', $apiKey);
        }

        return $request;
    }

    private function session(): string
    {
        return (string) config('services.waha.session', 'default');
    }

    public function getStatus(): array
    {
        try {
            $response = $this->client()->get("/api/sessions/{$this->session()}");

            if ($response->status() === 404) {
                return [
                    'connected' => false,
                    'status' => 'STOPPED',
                    'phone' => null,
                    'name' => null,
                    'error' => 'Sesi belum dibuat di WAHA.',
                ];
            }

            if (! $response->successful()) {
                return [
                    'connected' => false,
                    'status' => 'ERROR',
                    'phone' => null,
                    'name' => null,
                    'error' => "WAHA merespons HTTP {$response->status()}.",
                ];
            }

            $data = $response->json() ?? [];
            $status = strtoupper((string) ($data['status'] ?? 'UNKNOWN'));
            $me = $data['me'] ?? [];

            return [
                'connected' => $status === 'WORKING',
                'status' => $status,
                'phone' => isset($me['id']) ? preg_replace('/@.*$/', '', (string) $me['id']) : null,
                'name' => $me['pushName'] ?? null,
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'connected' => false,
                'status' => 'UNREACHABLE',
                'phone' => null,
                'name' => null,
                'error' => $e->getMessage(),
            ];
        }
    }

    public function getQrCodeDataUri(): ?string
    {
        try {
            $response = $this->client()
                ->withHeaders(['Accept' => 'image/png'])
                ->get("/api/{$this->session()}/auth/qr");

            if (! $response->successful()) {
                return null;
            }

            $contentType = (string) $response->header('Content-Type');
            if (str_contains($contentType, 'application/json')) {
                $json = $response->json();
                if (! empty($json['data']) && is_string($json['data'])) {
                    return str_starts_with($json['data'], 'data:')
                        ? $json['data']
                        : 'data:image/png;base64,'.$json['data'];
                }

                return null;
            }

            $body = $response->body();
            if ($body === '') {
                return null;
            }

            return 'data:image/png;base64,'.base64_encode($body);
        } catch (Throwable) {
            return null;
        }
    }

    public function connect(): array
    {
        try {
            $session = $this->session();
            $check = $this->client()->get("/api/sessions/{$session}");

            if ($check->status() === 404) {
                $payload = ['name' => $session];
                $webhookUrl = (string) config('services.waha.webhook_url', '');
                $webhookSecret = (string) config('services.waha.webhook_secret', '');

                if ($webhookUrl !== '' && $webhookSecret !== '') {
                    $payload['config'] = [
                        'webhooks' => [
                            [
                                'url' => $webhookUrl,
                                'events' => ['message', 'message.ack', 'session.status'],
                                'hmac' => ['key' => $webhookSecret],
                                'customHeaders' => [
                                    ['name' => 'X-Webhook-Secret', 'value' => $webhookSecret],
                                ],
                            ],
                        ],
                    ];
                }

                $res = $this->client()->post('/api/sessions', $payload);
            } else {
                $res = $this->client()->post("/api/sessions/{$session}/restart");
            }

            if ($res->successful()) {
                return ['success' => true, 'message' => 'Sesi WhatsApp berhasil dimulai/disambungkan ulang.'];
            }

            return ['success' => false, 'message' => "Gagal memulai sesi WAHA (HTTP {$res->status()})."];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Tidak dapat terhubung ke WAHA: '.$e->getMessage()];
        }
    }

    public function disconnect(): array
    {
        try {
            $res = $this->client()->post("/api/sessions/{$this->session()}/logout");

            if ($res->successful()) {
                return ['success' => true, 'message' => 'Sesi WhatsApp berhasil diputuskan.'];
            }

            return ['success' => false, 'message' => "Gagal memutuskan sesi WAHA (HTTP {$res->status()})."];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => 'Tidak dapat terhubung ke WAHA: '.$e->getMessage()];
        }
    }

    public function sendText(string $phone, string $body): array
    {
        $normalized = PhoneNormalizer::normalize($phone);
        if ($normalized === '') {
            return ['success' => false, 'gateway_id' => null, 'error' => 'Nomor tujuan kosong.'];
        }

        try {
            $res = $this->client()->post('/api/sendText', [
                'session' => $this->session(),
                'chatId' => "{$normalized}@c.us",
                'text' => $body,
            ]);

            if (! $res->successful()) {
                return [
                    'success' => false,
                    'gateway_id' => null,
                    'error' => "WAHA HTTP {$res->status()}: ".mb_substr($res->body(), 0, 200),
                ];
            }

            $data = $res->json() ?? [];
            $gatewayId = $data['id'] ?? ($data['key']['id'] ?? null);
            if (is_array($gatewayId)) {
                $gatewayId = $gatewayId['_serialized'] ?? ($gatewayId['id'] ?? null);
            }

            return [
                'success' => true,
                'gateway_id' => $gatewayId ? (string) $gatewayId : null,
                'error' => null,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'gateway_id' => null,
                'error' => $e->getMessage(),
            ];
        }
    }
}
