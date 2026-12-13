<?php

return [
    'provider' => env('TRANSLATION_PROVIDER', 'mymemory'),
    'timeout' => (int) env('TRANSLATION_TIMEOUT', 8),

    'mymemory' => [
        'endpoint' => env('TRANSLATION_MYMEMORY_URL', 'https://api.mymemory.translated.net/get'),
        'email' => env('TRANSLATION_MYMEMORY_EMAIL'),
    ],

    'libretranslate' => [
        'endpoint' => env('TRANSLATION_API_URL', 'https://libretranslate.com/translate'),
        'api_key' => env('TRANSLATION_API_KEY'),
    ],

    'deepl' => [
        'endpoint' => env('TRANSLATION_DEEPL_URL', 'https://api-free.deepl.com/v2/translate'),
        'api_key' => env('TRANSLATION_API_KEY'),
    ],
];
