<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use EugeneErg\TelegramBotApiClient\Laravel\Http\WebhookRoute;
use EugeneErg\TelegramBotApiClient\Laravel\Support\LaravelEventDispatcher;
use EugeneErg\TelegramBotApiClient\Laravel\Support\PackageConfig;
use EugeneErg\TelegramBotApiClient\Laravel\Support\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Laravel\TelegramServiceProvider;
use EugeneErg\TelegramBotApiClient\Laravel\Tests\App\Greeter;
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

/**
 * What the readme promises, in a plain application: only the token comes from outside.
 */
#[CoversClass(TelegramServiceProvider::class)]
#[UsesClass(PackageConfig::class)]
#[UsesClass(TelegramFactory::class)]
#[UsesClass(LaravelEventDispatcher::class)]
#[UsesClass(WebhookRoute::class)]
final class ReadmeTest extends TestCase
{
    public function testTheTestingExampleWorks(): void
    {
        $app = $this->app;
        self::assertInstanceOf(Application::class, $app);
        $app->make(Dispatcher::class)->listen(MessageReceived::class, Greeter::class);
        $app->make(Repository::class)->set('telegram-bot-api-client.token', '123456:TEST-token');

        // the setUp() of the readme
        $app->singleton(FakeTelegram::class);
        $app->make(Repository::class)->set('telegram-bot-api-client.http_client', FakeTelegram::class);

        $fake = $app->make(FakeTelegram::class);
        $app->make(Dispatcher::class)->dispatch($fake->textMessage('hi')->event);

        self::assertSame('Hello!', $fake->lastCall('sendMessage')->parameter('text'));
    }

    #[DefineEnvironment('noToken')]
    public function testTheApplicationBootsWithoutAToken(): void
    {
        self::assertNull($this->app?->make(PackageConfig::class)->token);
        $this->post('/telegram/webhook', [])->assertStatus(500);
    }

    /**
     * @param Application $app
     */
    protected function noToken($app): void
    {
        $app->make(Repository::class)->set('telegram-bot-api-client.token', null);
    }

    /**
     * @param Application $app
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [TelegramServiceProvider::class];
    }
}
