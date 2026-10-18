<?php

return [

    'notify_method' => env('WEBHOOK_NOTIFY_METHOD', 'forward'),

    'test' => [
        'url' => env('TEST_WEBHOOK_URL'),
    ],
    'loot' => [
        'url' => env('LOOT_WEBHOOK_URL', env('TEST_WEBHOOK_URL')),
        'min-value' => (int) env('LOOT_WEBHOOK_MIN_VALUE', 5_000_000),
    ],
    'death' => [
        'url' => env('DEATH_WEBHOOK_URL', env('TEST_WEBHOOK_URL')),
    ],

];
