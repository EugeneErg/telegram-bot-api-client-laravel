<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Application\WebApp\InitDataValidator;
use EugeneErg\TelegramBotApiClient\Domain\Shared\Duration;
use EugeneErg\TelegramBotApiClient\Domain\Update\Webhook\WebhookSecret;
use EugeneErg\TelegramBotApiClient\Laravel\Command\DeleteWebhookCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Command\PollCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Command\SetWebhookCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Command\WebhookInfoCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Support\LaravelEventDispatcher;
use EugeneErg\TelegramBotApiClient\Laravel\Support\PackageConfig;
use EugeneErg\TelegramBotApiClient\Laravel\Support\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Telegram;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\ServiceProvider;
use LogicException;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * The client and its parts as singletons, updates as Laravel events, the webhook route and the commands.
 */
final class TelegramServiceProvider extends ServiceProvider
{
    public const CONFIG = 'telegram-bot-api-client';

    public function register(): void
    {
        $this->mergeConfigFrom(\dirname(__DIR__) . '/config/' . self::CONFIG . '.php', self::CONFIG);

        // read anew each time, so that a change made after boot (in a test, say) counts until the client is built
        $this->app->bind(
            PackageConfig::class,
            static fn(Container $app): PackageConfig => PackageConfig::of($app->make(Repository::class)->get(self::CONFIG)),
        );
        $this->app->singleton(Telegram::class, static function (Container $app): Telegram {
            $config = $app->make(PackageConfig::class);
            $client = $config->httpClient === null ? null : $app->make($config->httpClient);

            return TelegramFactory::create(
                $config,
                $client instanceof ClientInterface || $client === null ? $client : throw new LogicException(sprintf('telegram-bot-api-client.http_client: %s is not a PSR-18 client.', $config->httpClient)),
                $app->make(LoggerInterface::class),
            );
        });
        $this->app->singleton(Bot::class, static fn(Container $app): Bot => $app->make(Telegram::class)->bot());
        $this->app->singleton(InitDataValidator::class, static fn(Container $app): InitDataValidator => $app->make(Telegram::class)->initDataValidator());
        $this->app->singleton(
            UpdateDispatcher::class,
            static fn(Container $app): UpdateDispatcher => new UpdateDispatcher(new LaravelEventDispatcher($app->make(Dispatcher::class))),
        );
        $this->app->singleton(WebhookRequestParser::class, static function (Container $app): WebhookRequestParser {
            $secret = $app->make(PackageConfig::class)->webhookSecret;

            return $app->make(Telegram::class)->webhookParser($secret === null ? null : new WebhookSecret($secret));
        });
        $this->app->singleton(LongPolling::class, static function (Container $app): LongPolling {
            $config = $app->make(PackageConfig::class);

            return $app->make(Telegram::class)->longPolling(Duration::seconds($config->pollingTimeout), $config->allowedUpdates);
        });
    }

    public function boot(): void
    {
        $this->publishes([\dirname(__DIR__) . '/config/' . self::CONFIG . '.php' => $this->app->configPath(self::CONFIG . '.php')], self::CONFIG . '-config');

        if ($this->app->runningInConsole()) {
            $this->commands([PollCommand::class, SetWebhookCommand::class, DeleteWebhookCommand::class, WebhookInfoCommand::class]);
        }

        $this->loadRoutesFrom(\dirname(__DIR__) . '/routes/webhook.php');
    }
}
