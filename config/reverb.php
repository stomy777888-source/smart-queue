<?php

// Laravel Reverb: the small server that keeps a WebSocket open with every page.
// These values work on your computer. On a real site, set your own key and secret in .env.
return [

    'default' => 'reverb',

    'servers' => [
        'reverb' => [
            'host' => env('REVERB_SERVER_HOST', '0.0.0.0'), // phones on the Wi-Fi connect to it too
            'port' => env('REVERB_SERVER_PORT', 6001),
            'path' => '',
            'hostname' => env('REVERB_HOST', '127.0.0.1'),
            'options' => ['tls' => []],
            'max_request_size' => 10_000,
            'scaling' => ['enabled' => false],
            'pulse_ingest_interval' => 15,
            'telescope_ingest_interval' => 15,
        ],
    ],

    'apps' => [
        'provider' => 'config',
        'apps' => [
            [
                'key' => env('REVERB_APP_KEY', 'local-key'),
                'secret' => env('REVERB_APP_SECRET', 'local-secret'),
                'app_id' => env('REVERB_APP_ID', 'smart-queue'),
                'options' => [
                    'host' => env('REVERB_HOST', '127.0.0.1'),
                    'port' => env('REVERB_PORT', 6001),
                    'scheme' => env('REVERB_SCHEME', 'http'),
                    'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
                ],
                'allowed_origins' => ['*'],
                'ping_interval' => 60,
                'activity_timeout' => 30,
                'max_message_size' => 10_000,
                'accept_client_events_from' => 'none', // pages only listen, they never send
            ],
        ],
    ],

    // What the browser connects to. The host is empty on purpose: the page uses its own address,
    // so it works from localhost and from a phone that opened 192.168.1.20.
    'browser' => [
        'host' => env('REVERB_BROWSER_HOST'),
        'port' => env('REVERB_BROWSER_PORT', env('REVERB_PORT', 6001)),
        'scheme' => env('REVERB_BROWSER_SCHEME', env('REVERB_SCHEME', 'http')),
    ],

];
