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

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'paystack' => [
        'publicKey' => env('PAYSTACK_PUBLIC_KEY'),
        'secretKey' => env('PAYSTACK_SECRET_KEY'),
        'paymentUrl' => env('PAYSTACK_PAYMENT_URL'),
        'callbackUrl' => env('PAYSTACK_CALLBACK_URL', env('APP_URL') . '/user/deposit/payment-callback'),
    ],

    'ebills' => [
        'base_url' => env('EBILLS_BASE_URL'),
        'auth_url' => env('EBILLS_AUTH_URL'), // 👈 This is what you're missing
        'username' => env('EBILLS_USERNAME'),
        'password' => env('EBILLS_PASSWORD'),
    ],

];
