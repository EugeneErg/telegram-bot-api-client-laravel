<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Command;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Update\UpdateType;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Shows where Telegram sends updates and the last delivery error.
 */
#[AsCommand('telegram:webhook:info', 'Show where Telegram sends updates and the last delivery error')]
final class WebhookInfoCommand extends Command
{
    public function __construct(private readonly Bot $bot)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $status = $this->bot->webhookStatus();

        $output->writeln($status->url === null
            ? 'No webhook is set: updates are received by long polling.'
            : sprintf('URL: %s', $status->url->value));

        $output->writeln(sprintf('Pending updates: %d', $status->pendingUpdateCount));

        if ($status->allowedUpdates !== []) {
            $output->writeln(sprintf('Allowed updates: %s', implode(', ', array_map(static fn(UpdateType $type): string => $type->value, $status->allowedUpdates))));
        }

        if ($status->lastErrorAt !== null) {
            $output->writeln(sprintf('Last error: %s at %s', $status->lastErrorMessage, $status->lastErrorAt->format(\DATE_ATOM)));
        }

        return Command::SUCCESS;
    }
}
