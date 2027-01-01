<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'waha' => [
        'driver' => env('WAHA_DRIVER', 'waha'), // waha | fake
        'engine' => env('WAHA_ENGINE', 'NOWEB'), // NOWEB (Baileys, ringan tanpa browser) | WEBJS
        'base_url' => env('WAHA_BASE_URL', 'http://localhost:3000'),
        'api_key' => env('WAHA_API_KEY'),
        'session' => env('WAHA_SESSION', 'default'),
        'webhook_url' => env('WAHA_WEBHOOK_URL'),
        'webhook_secret' => env('WAHA_WEBHOOK_SECRET'),
        'timeout' => (int) env('WAHA_TIMEOUT', 15),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
    ],

    'map' => [
        'satellite_tile_url' => env('MAP_SATELLITE_TILE_URL') ?: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        'satellite_attribution' => env('MAP_SATELLITE_ATTRIBUTION') ?: 'Imagery &copy; Esri',
        'satellite_max_native_zoom' => (int) (env('MAP_SATELLITE_MAX_NATIVE_ZOOM') ?: 17),
    ],

];
