<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;
use KeruStudio\WhatsAppFlowsCrypto\Enums\Action;
use KeruStudio\WhatsAppFlowsCrypto\KeyPair;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Facades\FlowsCrypto;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\Middleware\HandleFlowRequest;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\WhatsAppFlowsCryptoServiceProvider;

it('merges the default configuration', function (): void {
    expect(config('whatsapp-flows-crypto'))->toHaveKeys(['private_key', 'private_key_path', 'passphrase', 'app_secret', 'previous_app_secrets']);
});

it('registers the middleware alias', function (): void {
    expect(app('router')->getMiddleware())->toHaveKey('whatsapp-flows', HandleFlowRequest::class);
});

it('publishes the configuration', function (): void {
    expect(ServiceProvider::pathsToPublish(WhatsAppFlowsCryptoServiceProvider::class, 'whatsapp-flows-crypto-config'))->toHaveCount(1);
});

it('verifies and decrypts through the facade', function (): void {
    $sent = FlowsCrypto::client()->dataExchange('WELCOME', ['branch' => '3']);
    $request = Request::create('/flows', 'POST', server: ['HTTP_X_HUB_SIGNATURE_256' => $sent->signature], content: $sent->body);

    FlowsCrypto::verify($request);

    expect(FlowsCrypto::decrypt($request)->action)->toBe(Action::DataExchange);
});

it('generates key pairs through the facade', function (): void {
    expect(FlowsCrypto::generateKeyPair())->toBeInstanceOf(KeyPair::class);
});
