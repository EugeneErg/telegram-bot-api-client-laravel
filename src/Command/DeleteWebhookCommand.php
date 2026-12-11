<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Command;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Removes the webhook, e.g. to receive updates by long polling again.
 */
#[AsCommand('telegram:webhook:delete', 'Remove the webhook, e.g. to switch to long polling')]
final class DeleteWebhookCommand extends Command
{
    public function __construct(private readonly Bot $bot)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('drop-pending-updates', null, InputOption::VALUE_NONE, 'Drop the updates that are waiting to be delivered');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->bot->deleteWebhook($input->getOption('drop-pending-updates') === true);
        $output->writeln('The webhook is removed.');

        return Command::SUCCESS;
    }
}
