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

    // Chatbot NLP driver (NFR-07). "rules" works offline; "anthropic" or "gemini" call an AI API
    // and fall back to rules on any error or timeout.
    'nlp' => [
        'driver' => env('NLP_DRIVER', 'rules'),
        'anthropic_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('NLP_MODEL', 'claude-haiku-5-5'),
        'gemini_key' => env('GEMINI_API_KEY'),
        'gemini_model' => env('GEMINI_MODEL', 'gemini-flash-lite-latest'),
        'timeout' => env('NLP_TIMEOUT', 8),
    ],

    // Semantic product search (chatbot fallback). "local" works offline; "voyage" uses the Voyage AI API.
    // After switching drivers run: php artisan products:embed --force
    'embeddings' => [
        'driver' => env('EMBEDDING_DRIVER', 'local'),
        'voyage_key' => env('VOYAGE_API_KEY'),
        'voyage_model' => env('VOYAGE_MODEL', 'voyage-3.5-lite'),
        'voyage_min_similarity' => env('VOYAGE_MIN_SIMILARITY', 0.35),
        'timeout' => env('EMBEDDING_TIMEOUT', 10),
    ],

];
