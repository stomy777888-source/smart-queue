<?php

return [

    // How the pages learn that something changed. With "null" they still work: they ask every few seconds.
    'default' => env('BROADCAST_CONNECTION', 'reverb'),

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY', 'local-key'),
            'secret' => env('REVERB_APP_SECRET', 'local-secret'),
            'app_id' => env('REVERB_APP_ID', 'smart-queue'),
            'options' => [
                'host' => env('REVERB_HOST', '127.0.0.1'),
                'port' => env('REVERB_PORT', 6001),
                'scheme' => env('REVERB_SCHEME', 'http'),
                'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
            ],
            // If Reverb is not running, do not make the employee wait
            'client_options' => ['connect_timeout' => 1, 'timeout' => 2],
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
