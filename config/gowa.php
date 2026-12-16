<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Aktifkan Integrasi Go WhatsApp (go-whatsapp-web-multidevice)
    |--------------------------------------------------------------------------
    */
    'enabled' => env('GOWA_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Base URL Server REST API GoWA
    |--------------------------------------------------------------------------
    */
    'base_url' => rtrim((string) env('GOWA_BASE_URL', 'http://127.0.0.1:3000'), '/'),

    /*
    |--------------------------------------------------------------------------
    | Kredensial Basic Auth (--basic-auth=user:pass pada server GoWA)
    |--------------------------------------------------------------------------
    */
    'basic_user' => env('GOWA_BASIC_USER', 'ptsp_nganjuk'),
    'basic_pass' => env('GOWA_BASIC_PASS', 'RahasiaKemenag2026'),

    /*
    |--------------------------------------------------------------------------
    | Opsional: Device ID (untuk GoWA v8+ Multi-Account) & Webhook Secret
    |--------------------------------------------------------------------------
    */
    'device_id' => env('GOWA_DEVICE_ID', ''),
    'webhook_secret' => env('GOWA_WEBHOOK_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Timeout Request HTTP (detik)
    |--------------------------------------------------------------------------
    */
    'timeout' => (int) env('GOWA_TIMEOUT', 15),
];
