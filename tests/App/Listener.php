<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\App;

use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;
use RuntimeException;

/**
 * Remembers the messages it hears and fails on the text "fail".
 */
final class Listener
{
    /** @var list<string> */
    public array $heard = [];

    public function __invoke(MessageReceived $event): void
    {
        $text = $event->message->text()->value ?? '';

        if ($text === 'fail') {
            throw new RuntimeException('The listener failed.');
        }

        $this->heard[] = $text;
    }
}
