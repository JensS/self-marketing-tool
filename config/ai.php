<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Provider Configuration
    |--------------------------------------------------------------------------
    |
    | Configure which AI provider to use for generating insights and todos.
    | Supported: 'openai', 'anthropic'
    |
    */

    'provider' => env('AI_PROVIDER', 'openai'),

    /*
    |--------------------------------------------------------------------------
    | OpenAI Configuration
    |--------------------------------------------------------------------------
    */

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4-turbo'),
        'max_tokens' => 2000,
        'temperature' => 0.7,
    ],

    /*
    |--------------------------------------------------------------------------
    | Anthropic Claude Configuration
    |--------------------------------------------------------------------------
    */

    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-3-5-sonnet-20241022'),
        'max_tokens' => 2000,
        'temperature' => 0.7,
    ],

    /*
    |--------------------------------------------------------------------------
    | System Prompt for Business Insights
    |--------------------------------------------------------------------------
    |
    | This system prompt ensures AI focuses on business outcomes, not vanity metrics.
    |
    */

    'system_prompt' => 'You are a marketing advisor for freelance advertising directors. Focus ONLY on insights that drive business outcomes: lead generation, client acquisition, revenue growth, and positioning. Ignore vanity metrics like followers or likes unless they directly correlate with business results. Be direct and actionable. Always provide specific, concrete recommendations.',

    /*
    |--------------------------------------------------------------------------
    | Insight Generation Settings
    |--------------------------------------------------------------------------
    */

    'insights' => [
        'weekly_generation_enabled' => true,
        'daily_generation_enabled' => false,
        'min_priority_threshold' => 'medium', // low, medium, high
        'max_insights_per_generation' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Todo Generation Settings
    |--------------------------------------------------------------------------
    */

    'todos' => [
        'daily_generation_enabled' => true,
        'weekly_generation_enabled' => true,
        'max_todos_per_generation' => 10,
        'auto_prioritize' => true,
    ],
];
