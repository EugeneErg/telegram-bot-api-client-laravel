<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\App;

use Psr\Log\AbstractLogger;
use Stringable;

/**
 * Keeps the messages at warning level and above, with their placeholders filled in.
 */
final class MemoryLogger extends AbstractLogger
{
    /** @var list<string> */
    public array $records = [];

    public function log(mixed $level, string|Stringable $message, array $context = []): void
    {
        if (!\in_array($level, ['emergency', 'alert', 'critical', 'error', 'warning'], true)) {
            return;
        }

        $replace = [];

        foreach ($context as $key => $value) {
            if (\is_scalar($value)) {
                $replace['{' . $key . '}'] = (string) $value;
            }
        }

        $this->records[] = $level . ': ' . strtr((string) $message, $replace);
    }
}
