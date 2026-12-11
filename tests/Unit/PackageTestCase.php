<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Application\WebApp\InitDataValidator;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Laravel\TelegramServiceProvider;
use EugeneErg\TelegramBotApiClient\Laravel\Tests\App\Listener;
use EugeneErg\TelegramBotApiClient\Laravel\Tests\App\MemoryLogger;
use EugeneErg\TelegramBotApiClient\Telegram;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase;
use Psr\Log\LoggerInterface;

/**
 * An application with the package, talking to FakeTelegram instead of Telegram.
 */
abstract class PackageTestCase extends TestCase
{
    /**
     * @param Application $app
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }

    /**
     * @param Application $app
     */
    protected function defineEnvironment($app): void
    {
        $config = $app->make(Repository::class);
        $config->set('telegram-bot-api-client.token', '123456:TEST-token');
        $config->set('telegram-bot-api-client.http_client', FakeTelegram::class);

        $app->singleton(FakeTelegram::class);
        $app->singleton(Listener::class);
        $app->instance(LoggerInterface::class, new MemoryLogger());
        $app->make(Dispatcher::class)->listen(MessageReceived::class, Listener::class);
    }

    /**
     * @param array<string, mixed> $values under telegram-bot-api-client
     */
    protected function configure(array $values): void
    {
        $config = $this->app?->make(Repository::class);
        self::assertInstanceOf(Repository::class, $config);

        foreach ($values as $key => $value) {
            $config->set('telegram-bot-api-client.' . $key, $value);
        }

        // the services read the configuration once; let them read it again
        foreach ([Telegram::class, Bot::class, InitDataValidator::class, WebhookRequestParser::class, LongPolling::class] as $service) {
            $this->app?->forgetInstance($service);
        }
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    protected function service(string $class): object
    {
        $service = $this->app?->make($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    protected function fake(): FakeTelegram
    {
        return $this->service(FakeTelegram::class);
    }

    protected function listener(): Listener
    {
        return $this->service(Listener::class);
    }

    protected function logger(): MemoryLogger
    {
        $logger = $this->app?->make(LoggerInterface::class);
        self::assertInstanceOf(MemoryLogger::class, $logger);

        return $logger;
    }
}
