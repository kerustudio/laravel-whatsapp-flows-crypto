<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Tests;

use Illuminate\Routing\Router;
use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;
use KeruStudio\WhatsAppFlowsCrypto\Exceptions\FlowTokenExpired;
use KeruStudio\WhatsAppFlowsCrypto\KeyPair;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Facades\FlowsCrypto;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\FlowResponse;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\WhatsAppFlowsCryptoServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    public const APP_SECRET = 'test-app-secret';

    private static ?KeyPair $keyPair = null;

    public static function keyPair(): KeyPair
    {
        return self::$keyPair ??= KeyPair::generate();
    }

    protected function getPackageProviders($app): array
    {
        return [WhatsAppFlowsCryptoServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['FlowsCrypto' => FlowsCrypto::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('whatsapp-flows-crypto.private_key', self::keyPair()->privateKeyPem);
        $app['config']->set('whatsapp-flows-crypto.app_secret', self::APP_SECRET);
    }

    /**
     * @param  Router  $router
     */
    protected function defineRoutes($router): void
    {
        $echo = static fn (DecryptedRequest $flow): FlowResponse => FlowResponse::screen('NEXT', [
            'action' => $flow->action->value,
            'screen' => $flow->screen,
            'flow_token' => $flow->flowToken,
            'received' => $flow->data,
        ]);

        $router->post('/flows', $echo)->middleware('whatsapp-flows');
        $router->post('/flows/unsigned', $echo)->middleware('whatsapp-flows:without-signature');
        $router->post('/flows/expired', static fn (DecryptedRequest $flow): never => throw new FlowTokenExpired($flow, 'Link expired.'))->middleware('whatsapp-flows');
        $router->post('/flows/close', static fn (): FlowResponse => FlowResponse::close(['booking' => 'B-1']))->middleware('whatsapp-flows');
        $router->post('/flows/empty', static fn (): FlowResponse => FlowResponse::screen('EMPTY'))->middleware('whatsapp-flows');
        $router->get('/not-a-flow', static fn (DecryptedRequest $flow): string => 'unreachable');
    }
}
