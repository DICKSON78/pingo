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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'textify' => [
        'base_url' => env('TEXTIFY_BASE_URL', 'https://portal.textify.africa/api/v1'),
        'api_key' => env('TEXTIFY_API_KEY'),
        'sender_name' => env('TEXTIFY_SENDER_NAME', 'PINGO'),
        'webhook_secret' => env('TEXTIFY_WEBHOOK_SECRET'),
        // Messages per send request. The provider accepts "thousands in a single request".
        'batch_size' => (int) env('TEXTIFY_BATCH_SIZE', 500),
        // Send requests per minute across all workers, to stay inside the provider's rate limits.
        'requests_per_minute' => (int) env('TEXTIFY_REQUESTS_PER_MINUTE', 60),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

];
