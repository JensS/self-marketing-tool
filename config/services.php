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
    |--------------------------------------------------------------------------
    | YouTube Data API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for YouTube Data API v3 integration.
    | Get your API key from: https://console.cloud.google.com/
    |
    | Free quota: 10,000 units per day
    | - channels.list: 1 unit
    | - videos.list: 1 unit
    | - search.list: 100 units
    |
    */

    /*
    |--------------------------------------------------------------------------
    | NOTE: Platform Credentials (YouTube, Instagram, etc.)
    |--------------------------------------------------------------------------
    |
    | Platform credentials are now managed through the web UI at /platforms
    | and stored encrypted in the database. No need to configure them here.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | AI Services Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for AI-powered insights and analysis.
    | Supports OpenAI (GPT-4) and Anthropic (Claude).
    |
    */

    'ai' => [
        'provider' => env('AI_PROVIDER', 'openai'), // 'openai' or 'anthropic'

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4-turbo-preview'),
        ],

        'anthropic' => [
            'api_key' => env('ANTHROPIC_API_KEY'),
            'model' => env('ANTHROPIC_MODEL', 'claude-3-sonnet-20240229'),
        ],
    ],

];
