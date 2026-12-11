<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use EugeneErg\TelegramBotApiClient\Laravel\Support\PackageConfig;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(PackageConfig::class)]
final class PackageConfigTest extends TestCase
{
    public function testEveryOptionIsRead(): void
    {
        $config = PackageConfig::of([
            'token' => '123456:TEST-token',
            'http_client' => 'psr18.client',
            'base_url' => 'https://bots.example.com',
            'test_environment' => true,
            'allow_local_files' => true,
            'max_attempts' => 3,
            'webhook' => ['secret' => 'the-secret', 'route' => 'bot/hook', 'middleware' => ['api', 'signed']],
            'long_polling' => ['timeout' => 0, 'allowed_updates' => [2 => 'message', 5 => 'callback_query']],
        ]);

        self::assertSame('123456:TEST-token', $config->token);
        self::assertSame('psr18.client', $config->httpClient);
        self::assertSame('https://bots.example.com', $config->baseUrl);
        self::assertTrue($config->testEnvironment);
        self::assertTrue($config->allowLocalFiles);
        self::assertSame(3, $config->maxAttempts);
        self::assertSame('the-secret', $config->webhookSecret);
        self::assertSame('bot/hook', $config->webhookRoute);
        self::assertSame(['api', 'signed'], $config->webhookMiddleware);
        self::assertSame(0, $config->pollingTimeout);
        self::assertSame([UpdateType::Message, UpdateType::CallbackQuery], $config->allowedUpdates);
        self::assertSame(['message', 'callback_query'], $config->allowedUpdateNames());
    }

    public function testNothingIsRequiredUntilUsed(): void
    {
        $config = PackageConfig::of([]);

        self::assertNull($config->token);
        self::assertNull($config->httpClient);
        self::assertNull($config->baseUrl);
        self::assertFalse($config->testEnvironment);
        self::assertFalse($config->allowLocalFiles);
        self::assertSame(1, $config->maxAttempts);
        self::assertNull($config->webhookSecret);
        self::assertNull($config->webhookRoute);
        self::assertSame([], $config->webhookMiddleware);
        self::assertSame(30, $config->pollingTimeout);
        self::assertSame([], $config->allowedUpdates);
    }

    public function testValuesComeAsEnvGivesThem(): void
    {
        $config = PackageConfig::of([
            'base_url' => '',
            'max_attempts' => '2',
            'webhook' => ['middleware' => 'api, signed'],
            'long_polling' => ['timeout' => '10', 'allowed_updates' => ' message,, callback_query '],
        ]);

        self::assertNull($config->baseUrl);
        self::assertSame(2, $config->maxAttempts);
        self::assertSame(['api', 'signed'], $config->webhookMiddleware);
        self::assertSame(10, $config->pollingTimeout);
        self::assertSame(['message', 'callback_query'], $config->allowedUpdateNames());
    }

    /**
     * @return iterable<string, array{mixed, string}>
     */
    public static function invalid(): iterable
    {
        yield 'not an array' => [null, 'The telegram-bot-api-client configuration must be an array.'];
        yield 'token not a string' => [['token' => 123], 'telegram-bot-api-client.token must be a string.'];
        yield 'secret not a string' => [['webhook' => ['secret' => 1]], 'telegram-bot-api-client.webhook.secret must be a string.'];
        yield 'flag not a bool' => [['test_environment' => 'yes'], 'telegram-bot-api-client.test_environment must be true or false.'];
        yield 'no attempts' => [['max_attempts' => 0], 'telegram-bot-api-client.max_attempts must be a whole number from 1.'];
        yield 'attempts not a number' => [['max_attempts' => 'two'], 'telegram-bot-api-client.max_attempts must be a whole number from 1.'];
        yield 'negative timeout' => [['long_polling' => ['timeout' => -1]], 'telegram-bot-api-client.long_polling.timeout must be a whole number from 0.'];
        yield 'webhook not a section' => [['webhook' => 'hook'], 'telegram-bot-api-client.webhook must be an array.'];
        yield 'polling not a section' => [['long_polling' => 30], 'telegram-bot-api-client.long_polling must be an array.'];
        yield 'middleware not a list' => [['webhook' => ['middleware' => 1]], 'telegram-bot-api-client.webhook.middleware must be a list of strings.'];
        yield 'middleware not strings' => [['webhook' => ['middleware' => [1]]], 'telegram-bot-api-client.webhook.middleware must be a list of strings.'];
        yield 'unknown kind' => [['long_polling' => ['allowed_updates' => ['telepathy']]], 'telegram-bot-api-client.long_polling.allowed_updates must be update kinds; "telepathy" is not one.'];
    }

    #[DataProvider('invalid')]
    public function testAWrongValueNamesItsKey(mixed $config, string $message): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        PackageConfig::of($config);
    }
}
