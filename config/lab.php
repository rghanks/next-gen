<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Laboratory Information System (LIS) Global Settings
    |--------------------------------------------------------------------------
    */

    'enabled_globally' => env('LIS_ENABLED', true),

    'branches' => [
        1 => [
            'enabled' => true,
            'name' => 'Main Hospital Lab',
        ],
    ],

    'tat' => [
        'routine_hours' => 4,
        'stat_hours' => 1,
    ],

    'outsource' => [
        'storage_disk' => 'public',
    ],

    'whatsapp_bridge' => [
        'enabled' => env('WHATSAPP_BRIDGE_ENABLED', true),
        'url' => rtrim((string) env('WHATSAPP_BRIDGE_URL', 'http://127.0.0.1:3001'), '/'),
        'secret' => (string) env('WHATSAPP_BRIDGE_SECRET', ''),
        'timeout' => (int) env('WHATSAPP_BRIDGE_TIMEOUT', 30),
    ],
];
