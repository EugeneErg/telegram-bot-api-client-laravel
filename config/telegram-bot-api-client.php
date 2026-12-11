<?php

declare(strict_types=1);

return [
    // The bot token from @BotFather.
    'token' => env('TELEGRAM_BOT_TOKEN'),

    // Container id of a PSR-18 client; by default the cURL client of the library,
    // or one found by discovery without ext-curl.
    'http_client' => env('TELEGRAM_HTTP_CLIENT'),

    // A self-hosted Bot API server, if any.
    'base_url' => env('TELEGRAM_BASE_URL'),

    // The Telegram test environment.
    'test_environment' => (bool) env('TELEGRAM_TEST_ENVIRONMENT', false),

    // Send files by absolute path (a self-hosted server started with --local).
    'allow_local_files' => (bool) env('TELEGRAM_ALLOW_LOCAL_FILES', false),

    // Attempts for requests that are safe to repeat; 1 never repeats.
    'max_attempts' => 1,

    'webhook' => [
        // Checked on every webhook request; telegram:webhook:set passes it to Telegram.
        'secret' => env('TELEGRAM_WEBHOOK_SECRET'),

        // The path of the webhook route; null registers no route.
        'route' => 'telegram/webhook',

        // Middleware of the route, e.g. ['api'] (beware of its rate limit).
        'middleware' => [],
    ],

    'long_polling' => [
        // Seconds Telegram holds a getUpdates request open; the HTTP client must wait longer.
        'timeout' => 30,

        // Update kinds to receive, e.g. ['message', 'callback_query'] or "message,callback_query";
        // empty: all but a few, as Telegram decides. Also used by telegram:webhook:set.
        'allowed_updates' => env('TELEGRAM_ALLOWED_UPDATES', []),
    ],
];
