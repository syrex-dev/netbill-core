<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Http;
use Throwable;

class TelegramNotifier
{
    public function send(string $chatId, string $message): bool
    {
        $token = trim((string) config('services.telegram.bot_token', ''));
        $chatId = trim($chatId);

        if ($token === '' || $chatId === '') {
            return false;
        }

        try {
            $response = Http::timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'disable_web_page_preview' => true,
            ]);

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
