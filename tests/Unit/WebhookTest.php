<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Laravel\Tests\Unit;

use EugeneErg\TelegramBotApiClient\Laravel\Http\WebhookController;
use EugeneErg\TelegramBotApiClient\Laravel\Http\WebhookRoute;
use EugeneErg\TelegramBotApiClient\Laravel\Support\LaravelEventDispatcher;
use EugeneErg\TelegramBotApiClient\Laravel\Support\PackageConfig;
use EugeneErg\TelegramBotApiClient\Laravel\Support\TelegramFactory;
use EugeneErg\TelegramBotApiClient\Laravel\TelegramServiceProvider;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Testing\TestResponse;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use RuntimeException;

#[CoversClass(WebhookController::class)]
#[CoversClass(WebhookRoute::class)]
#[CoversClass(TelegramServiceProvider::class)]
#[UsesClass(PackageConfig::class)]
#[UsesClass(TelegramFactory::class)]
#[UsesClass(LaravelEventDispatcher::class)]
final class WebhookTest extends PackageTestCase
{
    private const UPDATE = '{"update_id":7,"message":{"message_id":1,"date":1700000000,"chat":{"id":5,"type":"private"},"text":"%s"}}';

    public function testAnUpdateIsDispatchedAsAnEvent(): void
    {
        $response = $this->postUpdate(sprintf(self::UPDATE, 'hi'));

        $response->assertOk();
        self::assertSame('', $response->baseResponse->getContent());
        self::assertSame(['hi'], $this->listener()->heard);
    }

    #[DefineEnvironment('withSecret')]
    public function testTheSecretTokenIsChecked(): void
    {
        $this->postUpdate(sprintf(self::UPDATE, 'hi'), 'wrong')->assertForbidden();

        self::assertSame([], $this->listener()->heard);
    }

    #[DefineEnvironment('withSecret')]
    public function testTheRightSecretTokenPasses(): void
    {
        $this->postUpdate(sprintf(self::UPDATE, 'hi'), 'the-secret')->assertOk();

        self::assertSame(['hi'], $this->listener()->heard);
    }

    public function testABodyThatIsNotAnUpdateIsABadRequest(): void
    {
        $this->postUpdate('{"no":"update"}')->assertBadRequest();
    }

    public function testAFailingListenerFailsTheRequestSoTelegramRetries(): void
    {
        $this->withoutExceptionHandling();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('The listener failed.');

        $this->postUpdate(sprintf(self::UPDATE, 'fail'));
    }

    public function testTheRouteIsNamedAndTakesOnlyPost(): void
    {
        $route = $this->service(Router::class)->getRoutes()->getByName('telegram.webhook');

        self::assertNotNull($route);
        self::assertSame('telegram/webhook', $route->uri());
        self::assertSame(['POST'], $route->methods());
        self::assertSame([], $route->gatherMiddleware());
    }

    #[DefineEnvironment('elsewhere')]
    public function testThePathAndMiddlewareAreConfigured(): void
    {
        $route = $this->service(Router::class)->getRoutes()->getByName('telegram.webhook');

        self::assertSame('bot/updates', $route?->uri());
        self::assertSame(['api'], $route->gatherMiddleware());
    }

    #[DefineEnvironment('withoutRoute')]
    public function testTheRouteCanBeLeftOut(): void
    {
        self::assertNull($this->service(Router::class)->getRoutes()->getByName('telegram.webhook'));
        $this->postUpdate(sprintf(self::UPDATE, 'hi'))->assertNotFound();
    }

    /**
     * @param Application $app
     */
    protected function withSecret($app): void
    {
        $app->make(Repository::class)->set('telegram-bot-api-client.webhook.secret', 'the-secret');
    }

    /**
     * @param Application $app
     */
    protected function elsewhere($app): void
    {
        $app->make(Repository::class)->set('telegram-bot-api-client.webhook.route', 'bot/updates');
        $app->make(Repository::class)->set('telegram-bot-api-client.webhook.middleware', ['api']);
    }

    /**
     * @param Application $app
     */
    protected function withoutRoute($app): void
    {
        $app->make(Repository::class)->set('telegram-bot-api-client.webhook.route', null);
    }

    /**
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function postUpdate(string $body, ?string $secret = null): TestResponse
    {
        return $this->call('POST', '/telegram/webhook', server: $secret === null ? [] : ['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => $secret], content: $body);
    }
}
