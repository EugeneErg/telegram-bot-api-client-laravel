<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Http;

use EugeneErg\TelegramBotApiClient\Laravel\Support\PackageConfig;
use Illuminate\Contracts\Routing\Registrar;

// Loaded through loadRoutesFrom(), so that route:cache keeps the route.
WebhookRoute::register(\app(Registrar::class), \app(PackageConfig::class));
