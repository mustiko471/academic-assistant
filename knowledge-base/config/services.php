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

    'microsoft-azure' => [
        'client_id' => env('AZURE_CLIENT_ID'),
        'client_secret' => env('AZURE_CLIENT_SECRET'),
        'tenant' => env('AZURE_TENANT_ID'),
        'redirect' => env('AZURE_REDIRECT_URI'),
        // 'proxy' => env('PROXY')  // optionally
    ],

    'ai_ingestion' => [
        'base_url' => env('AI_INGESTION_BASE_URL', 'http://localhost:8000'),
        'token' => env('AI_INGESTION_TOKEN', ''),
        'timeout' => env('AI_INGESTION_TIMEOUT', 20),
        'source_mode' => env('AI_INGESTION_SOURCE_MODE', 'path'),
    ],

    'ai_assistant' => [
        'base_url' => env('AI_ASSISTANT_BASE_URL', 'http://localhost:8000'),
        'admin_token' => env('AI_ASSISTANT_ADMIN_TOKEN', ''),
        'timeout' => env('AI_ASSISTANT_TIMEOUT', 20),
    ],

];
