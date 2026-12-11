<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Laravel\Command\DeleteWebhookCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Command\SetWebhookCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Command\WebhookInfoCommand;
use EugeneErg\TelegramBotApiClient\Laravel\Http\WebhookRoute;
use EugeneErg\TelegramBotApiClient\Laravel\Support\LaravelEventDispatcher;
use EugeneErg\TelegramBotApiClient\Laravel\Support\PackageConfig;
use EugeneErg\TelegramBotApiClient\Laravel\Support\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Laravel\TelegramServiceProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(SetWebhookCommand::class)]
#[CoversClass(DeleteWebhookCommand::class)]
#[CoversClass(WebhookInfoCommand::class)]
#[CoversClass(TelegramServiceProvider::class)]
#[UsesClass(PackageConfig::class)]
#[UsesClass(WebhookRoute::class)]
#[UsesClass(TelegramFactory::class)]
#[UsesClass(LaravelEventDispatcher::class)]
final class WebhookCommandsTest extends PackageTestCase
{
    public function testTheWebhookIsSetWithTheConfiguredSecretAndKinds(): void
    {
        $tester = $this->command(SetWebhookCommand::class, ['webhook' => ['secret' => 'the-secret'], 'long_polling' => ['allowed_updates' => ['message']]]);

        self::assertSame(Command::SUCCESS, $tester->execute(['url' => 'https://example.com/telegram/webhook', '--drop-pending-updates' => true]));

        $call = $this->fake()->lastCall('setWebhook');
        self::assertSame('https://example.com/telegram/webhook', $call->parameter('url'));
        self::assertSame('the-secret', $call->parameter('secret_token'));
        self::assertSame(['message'], $call->parameter('allowed_updates'));
        self::assertTrue($call->parameter('drop_pending_updates'));
        self::assertSame("Telegram now sends updates to https://example.com/telegram/webhook with the secret token.\n", $tester->getDisplay());
    }

    public function testTheWebhookIsSetWithoutASecret(): void
    {
        $tester = $this->command(SetWebhookCommand::class);

        $tester->execute(['url' => 'https://example.com/hook']);

        $call = $this->fake()->lastCall('setWebhook');
        self::assertFalse($call->has('secret_token'));
        self::assertFalse($call->has('drop_pending_updates'));
        self::assertSame("Telegram now sends updates to https://example.com/hook.\n", $tester->getDisplay());
    }

    public function testTheWebhookIsDeleted(): void
    {
        $tester = $this->command(DeleteWebhookCommand::class);

        self::assertSame(Command::SUCCESS, $tester->execute(['--drop-pending-updates' => true]));

        self::assertTrue($this->fake()->lastCall('deleteWebhook')->parameter('drop_pending_updates'));
        self::assertSame("The webhook is removed.\n", $tester->getDisplay());
    }

    public function testPendingUpdatesAreKeptByDefault(): void
    {
        $tester = $this->command(DeleteWebhookCommand::class);

        $tester->execute([]);

        self::assertNotTrue($this->fake()->lastCall('deleteWebhook')->parameters['drop_pending_updates'] ?? null);
    }

    public function testTheWebhookStatusIsShown(): void
    {
        $tester = $this->command(WebhookInfoCommand::class);
        $this->fake()->willReturn('getWebhookInfo', [
            'url' => 'https://example.com/hook',
            'pending_update_count' => 3,
            'allowed_updates' => ['message', 'callback_query'],
            'last_error_date' => 1700000000,
            'last_error_message' => 'Wrong response from the webhook: 500',
        ]);

        self::assertSame(Command::SUCCESS, $tester->execute([]));

        self::assertSame(
            "URL: https://example.com/hook\nPending updates: 3\nAllowed updates: message, callback_query\n"
            . "Last error: Wrong response from the webhook: 500 at 2023-11-14T22:13:20+00:00\n",
            $tester->getDisplay(),
        );
    }

    public function testNoWebhookMeansLongPolling(): void
    {
        $tester = $this->command(WebhookInfoCommand::class);
        $this->fake()->willReturn('getWebhookInfo', ['url' => '', 'pending_update_count' => 0]);

        $tester->execute([]);

        self::assertSame("No webhook is set: updates are received by long polling.\nPending updates: 0\n", $tester->getDisplay());
    }

    /**
     * @param class-string<Command> $name
     * @param array<string, mixed> $config under telegram-bot-api-client
     */
    private function command(string $name, array $config = []): CommandTester
    {
        $this->configure($config);
        return new CommandTester($this->service($name));
    }
}
