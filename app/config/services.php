<?php

return [

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Serviço de escalas (Java + Timefold, pasta solver/). Rede privada + HMAC.
    'solver' => [
        'url' => env('SOLVER_URL', 'http://127.0.0.1:8095'),
        'secret' => env('SOLVER_SECRET'),
        'callback_url' => env('SOLVER_CALLBACK_URL'),
        'timeout_seconds' => 5,
    ],

];
