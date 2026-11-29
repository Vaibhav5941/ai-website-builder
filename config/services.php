<?php

return [
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.6-flash'),
        'base_url' => 'https://generativelanguage.googleapis.com/v1beta',
        'timeout' => (int) env('GEMINI_TIMEOUT', 60),
        'attempts' => (int) env('GEMINI_ATTEMPTS', 3),
    ],
];
