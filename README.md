# eugeneerg/telegram-bot-api-client-laravel

[Laravel](https://laravel.com) integration for [eugeneerg/telegram-bot-api-client](https://github.com/EugeneErg/TelegramBotApiClient), the fully typed Telegram Bot API client: the bot as a service, updates as Laravel events, a webhook route and Artisan commands.

[Русская версия](README.ru.md) · [Documentation](https://eugeneerg.github.io/telegram-bot-api-client-docs/)

## Installation

```bash
composer require eugeneerg/telegram-bot-api-client-laravel
```

PHP 8.2+, Laravel 12 or 13. The service provider is discovered automatically.

## Configuration

```dotenv
TELEGRAM_BOT_TOKEN=123456:...
TELEGRAM_WEBHOOK_SECRET=a-long-random-string        # checked on every webhook request
TELEGRAM_ALLOWED_UPDATES=message,callback_query     # empty: all but a few, as Telegram decides
```

That is enough. For the other options, publish the configuration:

```bash
php artisan vendor:publish --tag=telegram-bot-api-client-config
```

| `config/telegram-bot-api-client.php` | Default | |
|---|---|---|
| `http_client` | the cURL client of the library | a container id of a PSR-18 client |
| `base_url` | `https://api.telegram.org` | a self-hosted Bot API server |
| `test_environment` | `false` | the Telegram test environment |
| `allow_local_files` | `false` | send files by absolute path (a self-hosted server started with `--local`) |
| `max_attempts` | `1` | attempts for requests that are safe to repeat |
| `webhook.route` | `telegram/webhook` | the path of the webhook route; `null` registers none |
| `webhook.middleware` | none | middleware of the route |
| `long_polling.timeout` | `30` | seconds Telegram holds `getUpdates` open |

A wrong value fails at once and names its key. The token is needed only when the bot is first used, so the application boots without it, e.g. for `config:cache` in a build. The logger is the application's.

## Sending

`Bot`, `Telegram` and `InitDataValidator` are singletons; inject them:

```php
use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;

final class Notifier
{
    public function __construct(private readonly Bot $bot) {}

    public function notify(int $chatId, string $text): void
    {
        $this->bot->send(TextMessage::plain($text), to: $chatId);
    }
}
```

## Receiving

Each update is dispatched through the Laravel event dispatcher as an event of its own class, so a listener takes exactly the updates it names. Listeners in `app/Listeners` are discovered by the type of their `handle()` argument:

```php
namespace App\Listeners;

use EugeneErg\TelegramBotApiClient\Application\Bot;
use EugeneErg\TelegramBotApiClient\Domain\Message\Outgoing\TextMessage;
use EugeneErg\TelegramBotApiClient\Domain\Update\MessageReceived;

final class Greeter
{
    public function __construct(private readonly Bot $bot) {}

    public function handle(MessageReceived $event): void
    {
        $this->bot->reply($event->message, TextMessage::plain('Hello!'));
    }
}
```

An interface works too: a listener of `MessageEvent` hears new and edited messages, channel posts and business messages alike.

The updates come in one of two ways.

**Webhook.** The route `POST /telegram/webhook` (named `telegram.webhook`) is registered for you, outside the `web` group, so there is no CSRF check. Tell Telegram its URL:

```bash
php artisan telegram:webhook:set https://example.com/telegram/webhook
```

It answers 403 to a request without the configured secret token, 400 to a body that is not an update, and 200 once the listeners are done. A failing listener fails the request, and Telegram sends the update again later.

**Long polling**, without a public URL, e.g. in development:

```bash
php artisan telegram:poll
```

A failing listener is logged and polling goes on; `--stop-on-error` stops instead, and the update comes again on the next start. `--limit=1000` stops after that many updates, for a supervisor to restart the worker. SIGINT and SIGTERM stop it after the update being handled (with the pcntl extension).

Telegram keeps one way at a time: `telegram:webhook:delete` goes back to long polling, `telegram:webhook:info` shows which is in use and the last delivery error.

## Testing

`FakeTelegram` from the library is a PSR-18 client that answers as Telegram would. Point the package at it before the bot is first used:

```php
use EugeneErg\TelegramBotApiClient\Testing\FakeTelegram;

protected function setUp(): void
{
    parent::setUp();

    $this->app->singleton(FakeTelegram::class);
    config(['telegram-bot-api-client.http_client' => FakeTelegram::class]);
}

public function test_it_greets(): void
{
    $fake = app(FakeTelegram::class);
    event($fake->textMessage('hi')->event);

    $this->assertSame('Hello!', $fake->lastCall('sendMessage')->parameter('text'));
}
```

## Versioning

[Semantic Versioning](https://semver.org/). Before 1.0 a minor release may rename configuration keys or commands, with the steps in the [changelog](CHANGELOG.md); a patch release never breaks anything.

## License

MIT
