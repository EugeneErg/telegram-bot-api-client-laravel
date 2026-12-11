# eugeneerg/telegram-bot-api-client-laravel

Интеграция [eugeneerg/telegram-bot-api-client](https://github.com/EugeneErg/TelegramBotApiClient), полностью типизированного клиента Telegram Bot API, с [Laravel](https://laravel.com): бот как сервис, обновления как события Laravel, маршрут для вебхука и Artisan-команды.

[English version](README.md) · [Документация](https://eugeneerg.github.io/telegram-bot-api-client-docs/)

## Установка

```bash
composer require eugeneerg/telegram-bot-api-client-laravel
```

PHP 8.2+, Laravel 12 или 13. Сервис-провайдер подключается автоматически.

## Настройка

```dotenv
TELEGRAM_BOT_TOKEN=123456:...
TELEGRAM_WEBHOOK_SECRET=a-long-random-string        # проверяется в каждом запросе вебхука
TELEGRAM_ALLOWED_UPDATES=message,callback_query     # пусто — все, кроме нескольких, как решит Telegram
```

Этого достаточно. Для остальных параметров опубликуйте конфигурацию:

```bash
php artisan vendor:publish --tag=telegram-bot-api-client-config
```

| `config/telegram-bot-api-client.php` | По умолчанию | |
|---|---|---|
| `http_client` | cURL-клиент библиотеки | id клиента PSR-18 в контейнере |
| `base_url` | `https://api.telegram.org` | свой сервер Bot API |
| `test_environment` | `false` | тестовая среда Telegram |
| `allow_local_files` | `false` | отправка файлов по абсолютному пути (свой сервер, запущенный с `--local`) |
| `max_attempts` | `1` | попытки для запросов, которые безопасно повторить |
| `webhook.route` | `telegram/webhook` | путь маршрута вебхука; `null` — без маршрута |
| `webhook.middleware` | нет | middleware маршрута |
| `long_polling.timeout` | `30` | сколько секунд Telegram держит `getUpdates` открытым |

Неверное значение падает сразу и называет свой ключ. Токен нужен только при первом обращении к боту, так что приложение загружается и без него — например, для `config:cache` при сборке. Логгер — логгер приложения.

## Отправка

`Bot`, `Telegram` и `InitDataValidator` — синглтоны; внедряйте их:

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

## Получение

Каждое обновление проходит через диспетчер событий Laravel как событие своего класса, так что слушатель получает ровно те обновления, которые назвал. Слушатели в `app/Listeners` находятся по типу аргумента `handle()`:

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

Интерфейс тоже подходит: слушатель `MessageEvent` слышит новые и изменённые сообщения, посты каналов и бизнес-сообщения.

Обновления приходят одним из двух способов.

**Вебхук.** Маршрут `POST /telegram/webhook` (имя `telegram.webhook`) регистрируется сам, вне группы `web`, так что проверки CSRF нет. Сообщите Telegram его адрес:

```bash
php artisan telegram:webhook:set https://example.com/telegram/webhook
```

Он отвечает 403 на запрос без настроенного секретного токена, 400 на тело, которое не обновление, и 200, когда слушатели отработали. Упавший слушатель роняет запрос, и Telegram позже пришлёт обновление снова.

**Long polling** — без публичного адреса, например при разработке:

```bash
php artisan telegram:poll
```

Упавший слушатель пишется в лог, и опрос продолжается; с `--stop-on-error` команда останавливается, и обновление придёт снова при следующем запуске. `--limit=1000` останавливает после стольких обновлений, чтобы супервизор перезапустил воркер. SIGINT и SIGTERM останавливают её после обновления, которое обрабатывается (с расширением pcntl).

Telegram держит один способ за раз: `telegram:webhook:delete` возвращает к long polling, `telegram:webhook:info` показывает, какой используется, и последнюю ошибку доставки.

## Тесты

`FakeTelegram` из библиотеки — клиент PSR-18, который отвечает как Telegram. Направьте на него пакет до первого обращения к боту:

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

## Версии

[Семантическое версионирование](https://semver.org/lang/ru/). До 1.0 минорный релиз может переименовать параметры настройки или команды, с шагами перехода в [CHANGELOG](CHANGELOG.md); патч-релиз никогда ничего не ломает.

## Лицензия

MIT
