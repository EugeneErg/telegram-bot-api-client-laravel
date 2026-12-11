<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Support;

use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use InvalidArgumentException;
use ValueError;

/**
 * The configuration of the package, checked and typed; a wrong value fails with the key that holds it.
 *
 * @internal
 */
final readonly class PackageConfig
{
    /**
     * @param int<1, max> $maxAttempts
     * @param list<string> $webhookMiddleware
     * @param int<0, max> $pollingTimeout
     * @param list<UpdateType> $allowedUpdates
     */
    private function __construct(
        public ?string $token,
        public ?string $httpClient,
        public ?string $baseUrl,
        public bool $testEnvironment,
        public bool $allowLocalFiles,
        public int $maxAttempts,
        public ?string $webhookSecret,
        public ?string $webhookRoute,
        public array $webhookMiddleware,
        public int $pollingTimeout,
        public array $allowedUpdates,
    ) {}

    public static function of(mixed $config): self
    {
        $config = \is_array($config) ? $config : throw new InvalidArgumentException('The telegram-bot-api-client configuration must be an array.');
        $webhook = self::section($config['webhook'] ?? [], 'webhook');
        $polling = self::section($config['long_polling'] ?? [], 'long_polling');

        return new self(
            self::string($config, 'token'),
            self::string($config, 'http_client'),
            self::string($config, 'base_url'),
            self::bool($config, 'test_environment'),
            self::bool($config, 'allow_local_files'),
            self::int($config, 'max_attempts', 1, 1),
            self::string($webhook, 'secret', 'webhook.'),
            self::string($webhook, 'route', 'webhook.'),
            self::strings($webhook['middleware'] ?? [], 'webhook.middleware'),
            self::int($polling, 'timeout', 30, 0, 'long_polling.'),
            array_map(
                static fn(string $type): UpdateType => self::updateType($type),
                self::strings($polling['allowed_updates'] ?? [], 'long_polling.allowed_updates'),
            ),
        );
    }

    /**
     * @return list<string>
     */
    public function allowedUpdateNames(): array
    {
        return array_map(static fn(UpdateType $type): string => $type->value, $this->allowedUpdates);
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function section(mixed $value, string $key): array
    {
        return \is_array($value) ? $value : throw self::invalid($key, 'an array');
    }

    /**
     * @param array<array-key, mixed> $config
     */
    private static function string(array $config, string $key, string $prefix = ''): ?string
    {
        $value = $config[$key] ?? null;

        return match (true) {
            $value === null, $value === '' => null,
            \is_string($value) => $value,
            default => throw self::invalid($prefix . $key, 'a string'),
        };
    }

    /**
     * @param array<array-key, mixed> $config
     */
    private static function bool(array $config, string $key): bool
    {
        $value = $config[$key] ?? false;

        return \is_bool($value) ? $value : throw self::invalid($key, 'true or false');
    }

    /**
     * Also a numeric string, as env() gives it.
     *
     * @param array<array-key, mixed> $config
     * @param 0|1 $min
     *
     * @return ($min is 1 ? int<1, max> : int<0, max>)
     */
    private static function int(array $config, string $key, int $default, int $min, string $prefix = ''): int
    {
        $value = filter_var($config[$key] ?? $default, \FILTER_VALIDATE_INT);

        return \is_int($value) && $value >= $min ? $value : throw self::invalid($prefix . $key, sprintf('a whole number from %d', $min));
    }

    /**
     * A list, or a comma-separated string as env() gives it.
     *
     * @return list<string>
     */
    private static function strings(mixed $value, string $key): array
    {
        if (\is_string($value)) {
            $value = array_filter(array_map(trim(...), explode(',', $value)), static fn(string $item): bool => $item !== '');
        }

        if (!\is_array($value)) {
            throw self::invalid($key, 'a list of strings');
        }

        $strings = [];

        foreach ($value as $item) {
            $strings[] = \is_string($item) ? $item : throw self::invalid($key, 'a list of strings');
        }

        return $strings;
    }

    private static function updateType(string $type): UpdateType
    {
        try {
            return UpdateType::from($type);
        } catch (ValueError) {
            throw self::invalid('long_polling.allowed_updates', sprintf('update kinds; "%s" is not one', $type));
        }
    }

    private static function invalid(string $key, string $expected): InvalidArgumentException
    {
        return new InvalidArgumentException(sprintf('telegram-bot-api-client.%s must be %s.', $key, $expected));
    }
}
