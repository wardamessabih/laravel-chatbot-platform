<?php

return [
    'defaults' => [
        'guard' => 'sanctum',
        'passwords' => 'users',
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'session' => [
        'driver' => 'database',
        'lifetime' => 120,
        'expire_on_close' => false,
    ],

    'bot' => [
        'default_language' => 'ar',
        'default_timezone' => 'Asia/Riyadh',
        'max_context_ttl' => 30,
        'fallback_response' => 'أعتذر، لم أفهم رسالتك. هل يمكنك إعادة صياغتها؟',
    ],
];