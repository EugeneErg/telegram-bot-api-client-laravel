# Changelog

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [0.1.0] - 2026-12-11

First release. Before 1.0 a minor release may rename configuration keys or commands; each such change is listed here with what to do.

### Added

- `TelegramServiceProvider`, discovered automatically: `Telegram`, `Bot`, `InitDataValidator`, `UpdateDispatcher`, `WebhookRequestParser` and `LongPolling` as singletons, configured by `config/telegram-bot-api-client.php` (token, PSR-18 client, self-hosted server, test environment, local files, attempts, webhook secret, route and middleware, long polling timeout and update kinds). A wrong value fails with its key.
- Updates dispatched through the Laravel event dispatcher, one event class per kind of update; listeners of an interface hear every update that implements it.
- The webhook route `POST /telegram/webhook` named `telegram.webhook`: 403 without the secret token, 400 for a body that is not an update, 200 once the listeners are done.
- Commands `telegram:poll` (`--limit`, `--stop-on-error`, stops on SIGINT and SIGTERM), `telegram:webhook:set`, `telegram:webhook:delete` and `telegram:webhook:info`.

[Unreleased]: https://github.com/EugeneErg/telegram-bot-api-client-laravel/compare/0.1.0...HEAD
[0.1.0]: https://github.com/EugeneErg/telegram-bot-api-client-laravel/releases/tag/0.1.0
