<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Application\WebApp\InitDataValidator;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageEvent;
use EugeneErg\TelegramBotApiClient\Exception\TelegramExceptionInterface;
use EugeneErg\TelegramBotApiClient\Laravel\Command\DeleteWebhookCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Command\PollCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Command\SetWebhookCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Command\WebhookInfoCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Http\WebhookRoute;
use EugeneErg\TelegramBotApiClient\Laravel\Support\LaravelEventDispatcher;
use EugeneErg\TelegramBotApiClient\Laravel\Support\PackageConfig;
use EugeneErg\TelegramBotApiClient\Laravel\Support\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Laravel\TelegramServiceProvider;
use EugeneErg\TelegramBotApiClient\Laravel\Tests\App\MemoryLogger;
use EugeneErg\TelegramBotApiClient\Laravel\Tests\App\RecordingClient;
use EugeneErg\TelegramBotApiClient\Telegram;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Events\Dispatcher;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use stdClass;

#[CoversClass(TelegramServiceProvider::class)]
#[CoversClass(TelegramFactory::class)]
#[CoversClass(LaravelEventDispatcher::class)]
#[UsesClass(PackageConfig::class)]
#[UsesClass(WebhookRoute::class)]
#[UsesClass(PollCommand::class)]
#[UsesClass(SetWebhookCommand::class)]
#[UsesClass(DeleteWebhookCommand::class)]
#[UsesClass(WebhookInfoCommand::class)]
final class ServicesTest extends PackageTestCase
{
    public function testTheClientAndItsPartsAreSingletons(): void
    {
        foreach ([Telegram::class, Bot::class, InitDataValidator::class, UpdateDispatcher::class, WebhookRequestParser::class, LongPolling::class] as $class) {
            self::assertSame($this->service($class), $this->service($class));
        }

        self::assertSame($this->service(Telegram::class)->bot(), $this->service(Bot::class));
    }

    public function testTheBotTalksThroughTheConfiguredClient(): void
    {
        $this->service(Bot::class)->me();

        self::assertCount(1, $this->fake()->calls('getMe'));
    }

    public function testTheTokenIsNeededOnlyWhenTheClientIs(): void
    {
        $this->configure(['token' => null]);
        $this->service(PackageConfig::class);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No bot token: set TELEGRAM_BOT_TOKEN or telegram-bot-api-client.token.');

        $this->service(Bot::class);
    }

    public function testTheHttpClientMustBePsr18(): void
    {
        $this->configure(['http_client' => stdClass::class]);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('telegram-bot-api-client.http_client: stdClass is not a PSR-18 client.');

        $this->service(Bot::class);
    }

    public function testWithoutAClientTheDefaultOneIsUsed(): void
    {
        $this->configure(['http_client' => null]);

        $this->service(Bot::class);
        self::assertSame([], $this->fake()->calls());
    }

    public function testRequestsAreNotRepeatedByDefault(): void
    {
        $this->fake()->willFail('getMe', 500, 'Internal Server Error');

        try {
            $this->service(Bot::class)->me();
            self::fail('The failure was repeated away.');
        } catch (TelegramExceptionInterface) {
            self::assertCount(1, $this->fake()->calls('getMe'));
        }
    }

    public function testTheConfiguredAttemptsAreMade(): void
    {
        $this->configure(['max_attempts' => 2]);
        $this->fake()->willFail('getMe', 500, 'Internal Server Error')->willReturn('getMe', ['id' => 1]);

        $this->service(Bot::class)->me();

        self::assertCount(2, $this->fake()->calls('getMe'));
    }

    public function testTheFactoryPassesTheOptionsOn(): void
    {
        $client = new RecordingClient();
        $config = PackageConfig::of(['token' => '123456:TEST-token', 'base_url' => 'https://bots.example.com', 'test_environment' => true]);

        try {
            TelegramFactory::create($config, $client, new MemoryLogger())->bot()->me();
        } catch (TelegramExceptionInterface) {
            // the recorder answers nothing useful; only the request matters
        }

        self::assertSame('https://bots.example.com/bot123456:TEST-token/test/getMe', (string) $client->lastRequest?->getUri());
    }

    public function testTheFactoryUsesTheOfficialServerByDefault(): void
    {
        $client = new RecordingClient();

        try {
            TelegramFactory::create(PackageConfig::of(['token' => '123456:TEST-token']), $client, new MemoryLogger())->bot()->me();
        } catch (TelegramExceptionInterface) {
            // the recorder answers nothing useful; only the request matters
        }

        self::assertSame('https://api.telegram.org/bot123456:TEST-token/getMe', (string) $client->lastRequest?->getUri());
    }

    public function testTheFactoryLogsToTheGivenLogger(): void
    {
        foreach ([[], ['base_url' => 'https://bots.example.com']] as $options) {
            $logger = new MemoryLogger();

            try {
                TelegramFactory::create(PackageConfig::of(['token' => '123456:TEST-token'] + $options), new RecordingClient(), $logger)->bot()->me();
            } catch (TelegramExceptionInterface) {
                // the failure is what gets logged
            }

            self::assertNotSame([], $logger->records);
        }
    }

    public function testListenersOfAnInterfaceHearTheUpdateToo(): void
    {
        $heard = [];
        $this->service(Dispatcher::class)->listen(MessageEvent::class, static function (MessageEvent $event) use (&$heard): void {
            $heard[] = $event::class;
        });

        $this->service(UpdateDispatcher::class)->dispatch($this->fake()->textMessage('hi'));

        self::assertCount(1, $heard);
        self::assertSame(['hi'], $this->listener()->heard);
    }

    public function testTheDispatcherReturnsTheEvent(): void
    {
        $event = new stdClass();

        self::assertSame($event, (new LaravelEventDispatcher($this->service(Dispatcher::class)))->dispatch($event));
    }

    public function testThePackageDefaultsAreMergedIntoTheConfiguration(): void
    {
        $config = $this->service(PackageConfig::class);

        self::assertSame('telegram/webhook', $config->webhookRoute);
        self::assertSame(30, $config->pollingTimeout);
        self::assertSame('123456:TEST-token', $config->token);
    }

    public function testTheCommandsAreRegistered(): void
    {
        $commands = $this->service(Kernel::class)->all();

        self::assertInstanceOf(PollCommand::class, $commands['telegram:poll'] ?? null);
        self::assertInstanceOf(SetWebhookCommand::class, $commands['telegram:webhook:set'] ?? null);
        self::assertInstanceOf(DeleteWebhookCommand::class, $commands['telegram:webhook:delete'] ?? null);
        self::assertInstanceOf(WebhookInfoCommand::class, $commands['telegram:webhook:info'] ?? null);
    }

    public function testTheConfigurationCanBePublished(): void
    {
        $published = TelegramServiceProvider::pathsToPublish(TelegramServiceProvider::class, 'telegram-bot-api-client-config');

        self::assertCount(1, $published);
        self::assertFileEquals(\dirname(__DIR__, 2) . '/config/telegram-bot-api-client.php', (string) array_key_first($published));
        self::assertSame($this->app?->configPath('telegram-bot-api-client.php'), reset($published));
    }
}
