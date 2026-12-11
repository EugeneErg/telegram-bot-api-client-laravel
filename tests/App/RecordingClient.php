<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\App;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Remembers the last request and answers it with an empty error.
 */
final class RecordingClient implements ClientInterface
{
    public ?RequestInterface $lastRequest = null;

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->lastRequest = $request;

        return new Response(500, [], '{"ok":false,"error_code":500,"description":"Recorded"}');
    }
}
