<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Http;

use EugeneErg\TelegramBotApiClient\Laravel\Support\PackageConfig;
use Illuminate\Contracts\Routing\Registrar;

/**
 * The webhook route, named telegram.webhook, unless telegram-bot-api-client.webhook.route is null.
 *
 * @internal
 */
final class WebhookRoute
{
    public const NAME = 'telegram.webhook';

    public static function register(Registrar $routes, PackageConfig $config): void
    {
        if ($config->webhookRoute !== null) {
            $routes->post($config->webhookRoute, WebhookController::class)
                ->middleware($config->webhookMiddleware)
                ->name(self::NAME);
        }
    }
}
