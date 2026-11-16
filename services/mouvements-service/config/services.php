<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Services tiers TogoPatrim
    |--------------------------------------------------------------------------
    */

    'auth' => [
        // URL de l'auth-service (vérification des tokens Sanctum)
        'url' => env('AUTH_SERVICE_URL', 'http://localhost:8001'),
        'timeout' => env('AUTH_SERVICE_TIMEOUT', 5),
    ],

    'patrimoine' => [
        // URL du patrimoine-service (vérification des biens)
        'url' => env('PATRIMOINE_SERVICE_URL', 'http://localhost:8002'),
        'timeout' => env('PATRIMOINE_SERVICE_TIMEOUT', 5),
    ],

];
