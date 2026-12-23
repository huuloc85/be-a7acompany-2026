<?php

return [
    'systems' => [
        'spike' => [
            'transport' => 'iot',
            'stale_seconds' => 20,
            'enabled' => env('CAP5A_SPIKE_ENABLED', false),
            'device_id' => env('CAP5A_SPIKE_IOT_DEVICE_ID'),
            'commands_enabled' => env('CAP5A_SPIKE_COMMANDS_ENABLED', false),
            'command_key' => env('CAP5A_SPIKE_COMMAND_KEY'),
            'lifecycle_enabled' => env('CAP5A_SPIKE_LIFECYCLE_ENABLED', false),
            'lifecycle_device_id' => env('CAP5A_SPIKE_IOT_LIFECYCLE_DEVICE_ID'),
            'lifecycle_key' => env('CAP5A_SPIKE_LIFECYCLE_KEY'),
            'screen_enabled' => env('CAP5A_SPIKE_SCREEN_ENABLED', false),
            'screen_gateway_key' => env('CAP5A_SPIKE_SCREEN_GATEWAY_KEY'),
            'screen_ws_url' => env('CAP5A_SPIKE_SCREEN_WS_URL'),
        ],
    ],
];
