<?php

return [

    'test' => [
        'url' => env('TEST_WEBHOOK_URL')
    ],
    'loot' => [
        'url' => env('LOOT_WEBHOOK_URL', env('TEST_WEBHOOK_URL')),
        'min-value' => env('LOOT_WEBHOOK_MIN_VALUE', 1_000_000),
    ],
    'death' => [
        'url' => env('DEATH_WEBHOOK_URL', env('TEST_WEBHOOK_URL'))
    ],

];
