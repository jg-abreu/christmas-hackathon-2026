<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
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

    // Street suggestions on the new audit form. Public Photon server by
    // komoot, OpenStreetMap data (ODbL). No key needed.
    'photon' => [
        'url' => env('PHOTON_URL', 'https://photon.komoot.io/api/'),
        // Rio de Janeiro city: min lon, min lat, max lon, max lat.
        'bbox' => env('PHOTON_BBOX', '-43.80,-23.09,-43.09,-22.74'),
        'city' => env('PHOTON_CITY', 'Rio de Janeiro'),
        'connect_timeout' => (int) env('PHOTON_CONNECT_TIMEOUT', 2),
        'timeout' => (int) env('PHOTON_TIMEOUT', 3),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
