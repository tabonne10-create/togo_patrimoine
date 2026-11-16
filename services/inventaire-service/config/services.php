<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Services externes (microservices TogoPatrim)
    |--------------------------------------------------------------------------
    */

    'auth' => [
        'url' => env('AUTH_SERVICE_URL', 'http://127.0.0.1:8001'),
    ],

    'patrimoine' => [
        'url' => env('PATRIMOINE_SERVICE_URL', 'http://127.0.0.1:8002'),
    ],

];
