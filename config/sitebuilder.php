<?php

return [
    'demo_password' => env('DEMO_PASSWORD'),

    'uploads' => [
        'max_files' => 20,
        // kind => allowed MIME type => [extensions, max kilobytes]
        'kinds' => [
            'document' => ['application/pdf' => [['pdf'], 10240]],
            'price_list' => [
                'text/csv' => [['csv'], 1024],
                'text/plain' => [['csv'], 1024],
                'application/csv' => [['csv'], 1024],
                'application/pdf' => [['pdf'], 10240],
                'image/jpeg' => [['jpg', 'jpeg'], 5120],
                'image/png' => [['png'], 5120],
                'image/webp' => [['webp'], 5120],
            ],
            'photo' => [
                'image/jpeg' => [['jpg', 'jpeg'], 5120],
                'image/png' => [['png'], 5120],
                'image/webp' => [['webp'], 5120],
            ],
        ],
    ],

    'research' => [
        'user_agent' => 'AIBuildsMyWebsiteBot/1.0',
        'timeout' => 12,
        'max_bytes' => 2 * 1024 * 1024,
        'max_redirects' => 3,
    ],
];
