<?php

use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/waha', WhatsAppWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('api.webhooks.waha');
