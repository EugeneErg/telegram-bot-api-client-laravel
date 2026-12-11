<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Support;

use Illuminate\Contracts\Events\Dispatcher;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * PSR-14 over the Laravel event dispatcher: listeners of the event class, its parents and interfaces run.
 *
 * @internal
 */
final readonly class LaravelEventDispatcher implements EventDispatcherInterface
{
    public function __construct(private Dispatcher $events) {}

    public function dispatch(object $event): object
    {
        $this->events->dispatch($event);

        return $event;
    }
}
