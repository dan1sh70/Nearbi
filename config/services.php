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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'openfoodfacts' => [
        'base_url' => env('OFF_BASE_URL', 'https://world.openfoodfacts.org'),
        'user_agent' => env('OFF_USER_AGENT', 'Nearbi/1.0 (' . env('MAIL_FROM_ADDRESS', 'noreply@nearbi.com') . ')'),
        'timeout' => (int) env('OFF_TIMEOUT', 5),
        'retries' => (int) env('OFF_RETRIES', 2),
        'cache_ttl' => (int) env('OFF_CACHE_TTL', 604800),
        'fallback_sources' => [
            'https://world.openbeautyfacts.org',
            'https://world.openproductsfacts.org',
        ],
    ],

    'upcitemdb' => [
        'trial_url' => env('UPCITEMDB_TRIAL_URL', 'https://api.upcitemdb.com/prod/trial/lookup'),
        'v1_url' => env('UPCITEMDB_V1_URL', 'https://api.upcitemdb.com/prod/v1/lookup'),
        'key' => env('UPCITEMDB_KEY'),
        'timeout' => (int) env('UPCITEMDB_TIMEOUT', 5),
    ],

    'web_search' => [
        'enabled' => filter_var(env('WEB_SEARCH_FALLBACK', false), FILTER_VALIDATE_BOOLEAN),
        'brave_url' => env('BRAVE_SEARCH_URL', 'https://api.search.brave.com/res/v1/web/search'),
        'brave_key' => env('BRAVE_API_KEY'),
        'timeout' => (int) env('BRAVE_TIMEOUT', 5),
    ],

];
