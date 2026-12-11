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

    'tipsoi' => [
        'base_url'  => env('TIPSOI_BASE_URL', 'https://api-inovace360.com/api/v1'),
        'api_token' => env('TIPSOI_API_TOKEN', ''),
    ],

    'biometric' => [
        'ws_port'       => (int) env('BIOMETRIC_WS_PORT', 7788),
        'ws_host'       => env('BIOMETRIC_WS_HOST', '0.0.0.0'),
        'ws_public_url' => env('BIOMETRIC_WS_PUBLIC_URL', ''),
        'ws_secret'     => env('BIOMETRIC_WS_SECRET', ''),
        'laravel_url'   => env('BIOMETRIC_LARAVEL_URL', ''),
    ],

];
