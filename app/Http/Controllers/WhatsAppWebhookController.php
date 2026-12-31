<?php

namespace App\Http\Controllers;

use App\Services\WhatsApp\WhatsAppAutoReplyService;
use App\Services\WhatsApp\WhatsAppMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsAppWebhookController extends Controller
{
    public function __invoke(Request $request, WhatsAppMessageService $service, WhatsAppAutoReplyService $autoReply): JsonResponse
    {
        $configuredSecret = (string) config('services.waha.webhook_secret', '');
        if ($configuredSecret === '') {
            return response()->json(['message' => 'Webhook secret belum dikonfigurasi.'], 503);
        }

        $hmacHeader = (string) $request->header('X-Webhook-Hmac', '');
        $secretHeader = (string) $request->header('X-Webhook-Secret', '');

        $isValid = false;

        // 1. Verifikasi resmi WAHA: HMAC-SHA512 hex dari raw request body
        if ($hmacHeader !== '') {
            $computedHmac = hash_hmac('sha512', $request->getContent(), $configuredSecret);
            $isValid = hash_equals($computedHmac, strtolower(trim($hmacHeader)));
        }

        // 2. Fallback header kustom X-Webhook-Secret (dari WHATSAPP_HOOK_CUSTOM_HEADERS)
        if (! $isValid && $secretHeader !== '') {
            $isValid = hash_equals($configuredSecret, $secretHeader);
        }

        if (! $isValid) {
            return response()->json(['message' => 'Signature webhook tidak valid.'], 401);
        }

        $handled = $service->handleWebhook($request->all());
        $reply = $autoReply->handleIncoming($request->all());

        return response()->json([
            'ok' => true,
            'handled' => $handled || $reply['replied'],
            'auto_reply' => $reply['action'],
        ]);
    }
}
