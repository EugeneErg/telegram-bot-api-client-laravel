<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Support;

use EugeneErg\TelegramBotApiClient\Telegram;
use LogicException;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Builds the client from the configuration of the package.
 *
 * @internal
 */
final class TelegramFactory
{
    public static function create(PackageConfig $config, ?ClientInterface $httpClient, LoggerInterface $logger): Telegram
    {
        $token = $config->token ?? throw new LogicException('No bot token: set TELEGRAM_BOT_TOKEN or telegram-bot-api-client.token.');

        return $config->baseUrl === null
            ? Telegram::create($token, $httpClient, logger: $logger, testEnvironment: $config->testEnvironment, allowLocalFiles: $config->allowLocalFiles, maxAttempts: $config->maxAttempts)
            : Telegram::create($token, $httpClient, logger: $logger, baseUrl: $config->baseUrl, testEnvironment: $config->testEnvironment, allowLocalFiles: $config->allowLocalFiles, maxAttempts: $config->maxAttempts);
    }
}
