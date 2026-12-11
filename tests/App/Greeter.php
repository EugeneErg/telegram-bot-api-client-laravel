<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\App;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;

/**
 * The listener of the readme.
 */
final class Greeter
{
    public function __construct(private readonly Bot $bot) {}

    public function handle(MessageReceived $event): void
    {
        $this->bot->reply($event->message, TextMessage::plain('Hello!'));
    }
}
