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
    | Services métier (appels serveur-à-serveur).
    | Les URL ne doivent jamais être exposées côté navigateur.
    */
    'internal' => [
        // Durée de vie explicite du token de session (minutes)
        'token_ttl' => env('INTERNAL_TOKEN_TTL', 480),
    ],

    'patrimoine' => [
        'url' => env('PATRIMOINE_SERVICE_URL', 'http://localhost:8002'),
        'timeout' => env('PATRIMOINE_TIMEOUT', 5),
    ],

    'mouvements' => [
        'url' => env('MOUVEMENTS_SERVICE_URL', 'http://localhost:8004'),
        'timeout' => env('MOUVEMENTS_TIMEOUT', 5),
    ],

    'inventaire' => [
        'url' => env('INVENTAIRE_SERVICE_URL', 'http://localhost:8003'),
        'timeout' => env('INVENTAIRE_TIMEOUT', 5),
    ],

    'documents' => [
        'url' => env('DOCUMENTS_SERVICE_URL', 'http://127.0.0.1:8005'),
        'timeout' => env('DOCUMENTS_TIMEOUT', 10),
    ],

];
