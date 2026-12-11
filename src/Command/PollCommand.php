<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Command;

use EugeneErg\TelegramBotApiClient\Application\Update\LongPolling;
use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\SignalableCommandInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * Receives updates by long polling and dispatches each as a Laravel event, until stopped.
 */
#[AsCommand('telegram:poll', 'Receive updates by long polling and dispatch them as Laravel events')]
final class PollCommand extends Command implements SignalableCommandInterface
{
    private readonly LoggerInterface $logger;
    private bool $stopping = false;

    public function __construct(
        private readonly LongPolling $polling,
        private readonly UpdateDispatcher $dispatcher,
        ?LoggerInterface $logger = null,
    ) {
        parent::__construct();
        $this->logger = $logger ?? new NullLogger();
    }

    protected function configure(): void
    {
        $this
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Stop after this many updates, e.g. to let a supervisor restart the worker')
            ->addOption('stop-on-error', null, InputOption::VALUE_NONE, 'Stop at the first failing listener; the update then comes again on the next start')
            ->setHelp(<<<'HELP'
                A failing listener is logged and the update counts as handled, so one broken update cannot stop the bot.
                With --stop-on-error the command stops instead and the update stays unconfirmed.

                SIGINT and SIGTERM stop the command after the update being handled; while Telegram holds the request
                open, that is after the long polling timeout at the latest.
                HELP);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $limit = self::limit($input->getOption('limit'));
        $stopOnError = $input->getOption('stop-on-error') === true;
        $handled = 0;

        foreach ($this->polling->listen() as $update) {
            try {
                $this->dispatcher->dispatch($update);
            } catch (Throwable $exception) {
                if ($stopOnError) {
                    throw $exception;
                }

                $this->logger->error('A listener failed on update {update}: {message}', [
                    'update' => $update->id->value,
                    'message' => $exception->getMessage(),
                    'exception' => $exception,
                ]);
                $output->writeln(sprintf('<error>Update %d: %s</error>', $update->id->value, $exception->getMessage()));
            }

            if ($this->stopping || ++$handled === $limit) {
                break;
            }
        }

        return Command::SUCCESS;
    }

    /**
     * @return list<int>
     */
    public function getSubscribedSignals(): array
    {
        // the signal constants come with the pcntl extension, without which nothing can be caught
        return \defined('SIGTERM') ? [\SIGINT, \SIGTERM] : [];
    }

    /**
     * Lets the update being handled finish, then stops; false lets the command go on until then.
     *
     * @infection-ignore-all the only mutants are of the default exit code, which the interface fixes and nothing reads
     */
    public function handleSignal(int $signal, int|false $previousExitCode = 0): int|false
    {
        $this->stopping = true;

        return false;
    }

    private static function limit(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $limit = filter_var($value, \FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return \is_int($limit) ? $limit : throw new InvalidArgumentException('The limit must be a positive number.');
    }
}
