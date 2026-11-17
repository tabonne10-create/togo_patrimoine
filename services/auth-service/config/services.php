<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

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

    /*
    | Service métier patrimoine (appels serveur-à-serveur).
    | L'URL ne doit jamais être exposée côté navigateur.
    */
    'patrimoine' => [
        'url' => env('PATRIMOINE_SERVICE_URL', 'http://localhost:8002'),
        'timeout' => env('PATRIMOINE_TIMEOUT', 5),
        // Durée de vie explicite du token de session (minutes)
        'token_ttl' => env('PATRIMOINE_TOKEN_TTL', 480),
    ],

];
