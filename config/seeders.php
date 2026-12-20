<?php

return [
    'images' => [
        'base_url' => env('SEEDER_IMAGES_BASE_URL', 'https://top-stm.ru'),
        'disk' => env('SEEDER_IMAGES_DISK', 'public'),
        'timeout' => (int) env('SEEDER_IMAGES_TIMEOUT', 15),
        'retries' => (int) env('SEEDER_IMAGES_RETRIES', 2),
        'skip_existing' => (bool) env('SEEDER_IMAGES_SKIP_EXISTING', true),
        'overwrite' => (bool) env('SEEDER_IMAGES_OVERWRITE', false),
    ],
];
