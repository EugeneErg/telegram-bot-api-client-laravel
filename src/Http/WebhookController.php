<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Http;

use EugeneErg\TelegramBotApiClient\Application\Update\UpdateDispatcher;
use EugeneErg\TelegramBotApiClient\Application\Update\WebhookRequestParser;
use EugeneErg\TelegramBotApiClient\Exception\InvalidWebhookRequestException;
use EugeneErg\TelegramBotApiClient\Exception\TelegramExceptionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives an update from Telegram and dispatches it as a Laravel event.
 *
 * A failing listener fails the request (500), and Telegram sends the update again later.
 */
final readonly class WebhookController
{
    public function __construct(
        private WebhookRequestParser $parser,
        private UpdateDispatcher $dispatcher,
    ) {}

    public function __invoke(Request $request): Response
    {
        try {
            $update = $this->parser->parse($request->getContent(), $request->headers->get('X-Telegram-Bot-Api-Secret-Token'));
        } catch (InvalidWebhookRequestException) {
            return new Response('', Response::HTTP_FORBIDDEN);
        } catch (TelegramExceptionInterface) {
            return new Response('', Response::HTTP_BAD_REQUEST);
        }

        $this->dispatcher->dispatch($update);

        return new Response();
    }
}
