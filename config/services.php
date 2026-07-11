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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    /*
    | DigiCash mobile-money collections. Sandbox-gated: nothing can initiate a
    | live payment unless `enabled` is true AND both credentials are present.
    | No secrets live here — only env() reads.
    */
    'digicash' => [
        'enabled' => env('DIGICASH_ENABLED', false),
        'client_id' => env('DIGICASH_CLIENT_ID'),
        'client_secret' => env('DIGICASH_CLIENT_SECRET'),
        'base_url' => env('DIGICASH_BASE_URL', 'https://api-sandbox.digicash.co.tz'),
        'webhook_url' => env('DIGICASH_WEBHOOK_URL'),
        'service_ids' => [
            'mpesa' => env('DIGICASH_SERVICE_ID_MPESA'),
            'tigo' => env('DIGICASH_SERVICE_ID_TIGO'),
            'airtel' => env('DIGICASH_SERVICE_ID_AIRTEL'),
            'halopesa' => env('DIGICASH_SERVICE_ID_HALOPESA'),
        ],
        'token_cache_buffer' => env('DIGICASH_TOKEN_CACHE_BUFFER', 60),
    ],

];
