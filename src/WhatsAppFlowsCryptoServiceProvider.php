<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\Response;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;
use KeruStudio\WhatsAppFlowsCrypto\Exceptions\EndpointException;
use KeruStudio\WhatsAppFlowsCrypto\Exceptions\FlowTokenExpired;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Commands\GenerateKeysCommand;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Commands\ShowPublicKeyCommand;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\AppSecretResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\PrivateKeyResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\FlowResponse;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\Middleware\HandleFlowRequest;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Resolvers\ConfigAppSecretResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Resolvers\ConfigPrivateKeyResolver;

final class WhatsAppFlowsCryptoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/whatsapp-flows-crypto.php', 'whatsapp-flows-crypto');

        $this->app->singleton(ConfigPrivateKeyResolver::class);
        $this->app->singletonIf(PrivateKeyResolver::class, ConfigPrivateKeyResolver::class);
        $this->app->singletonIf(AppSecretResolver::class, ConfigAppSecretResolver::class);
        $this->app->singleton(FlowsCryptoManager::class);

        $this->app->bind(DecryptedRequest::class, static fn (Application $app): DecryptedRequest => $app->make(FlowsCryptoManager::class)->current($app->make('request')));
    }

    public function boot(): void
    {
        $this->callAfterResolving(Router::class, static function (Router $router): void {
            $router->aliasMiddleware(HandleFlowRequest::ALIAS, HandleFlowRequest::class);
        });

        $this->callAfterResolving(ExceptionHandler::class, static function (ExceptionHandler $handler): void {
            if (! $handler instanceof Handler) {
                return;
            }

            $handler->renderable(static fn (EndpointException $exception): Response => $exception instanceof FlowTokenExpired
                ? FlowResponse::encrypted($exception->responseBody(), $exception->statusCode())
                : new Response('', $exception->statusCode()));
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/whatsapp-flows-crypto.php' => $this->app->configPath('whatsapp-flows-crypto.php'),
            ], 'whatsapp-flows-crypto-config');

            $this->commands([GenerateKeysCommand::class, ShowPublicKeyCommand::class]);
        }
    }
}
