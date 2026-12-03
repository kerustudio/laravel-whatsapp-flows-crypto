<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use KeruStudio\WhatsAppFlowsCrypto\Exceptions\MissingAppSecret;
use KeruStudio\WhatsAppFlowsCrypto\KeyPair;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Events\ErrorNotificationReceived;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Exceptions\NotAFlowRequest;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Tests\TestCase;

it('hands a verified, decrypted request to the controller', function (): void {
    $response = $this->flow()->dataExchange('WELCOME', ['branch' => '3'], 'token-1')->post('/flows')
        ->assertFlowScreen('NEXT')
        ->assertFlowData('action', 'data_exchange')
        ->assertFlowData('screen', 'WELCOME')
        ->assertFlowData('flow_token', 'token-1')
        ->assertFlowData('received.branch', '3');

    expect($response->response->headers->get('Content-Type'))->toStartWith('text/plain');
});

it('rejects an unsigned request with 432', function (): void {
    $response = $this->withFlowKeys(TestCase::keyPair())->flow()->init()->post('/flows')->assertFlowStatus(432);

    expect($response->json())->toBe([]);
});

it('rejects a request signed with another app secret with 432', function (): void {
    $this->withFlowKeys(TestCase::keyPair(), 'another-secret')->flow()->init()->post('/flows')->assertFlowStatus(432);
});

it('skips signature verification only when the route opts out', function (): void {
    $this->withFlowKeys(TestCase::keyPair())->flow()->init()->post('/flows/unsigned')->assertFlowScreen('NEXT');
});

it('fails loudly instead of skipping verification when no app secret is configured', function (): void {
    config(['whatsapp-flows-crypto.app_secret' => null]);

    $this->withoutExceptionHandling();

    expect(fn () => $this->flow()->init()->post('/flows'))->toThrow(MissingAppSecret::class);
});

it('answers 421 when the request was encrypted for another key', function (): void {
    $this->withFlowKeys(KeyPair::generate(), TestCase::APP_SECRET)->flow()->init()->post('/flows')->assertFlowStatus(421);
});

it('answers 400 to a body that is not an encrypted flow request', function (): void {
    $this->call('POST', '/flows/unsigned', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{"hello":"world"}')
        ->assertStatus(400);
});

it('answers health checks without reaching the controller', function (): void {
    $this->flow()->ping()->post('/flows')->assertFlowJson(['data' => ['status' => 'active']]);
});

it('acknowledges error notifications and dispatches an event', function (): void {
    Event::fake([ErrorNotificationReceived::class]);

    $this->flow()->errorNotification('SERVICE', 'INVALID_SCREEN', 'Unknown screen', 'token-1')->post('/flows')
        ->assertFlowJson(['data' => ['acknowledged' => true]]);

    Event::assertDispatched(ErrorNotificationReceived::class, fn (ErrorNotificationReceived $event): bool => $event->error() === 'INVALID_SCREEN'
        && $event->message() === 'Unknown screen'
        && $event->flow->flowToken === 'token-1');
});

it('renders an expired flow token as an encrypted 427', function (): void {
    $response = $this->flow()->init('stale-token')->post('/flows/expired')
        ->assertFlowStatus(427)
        ->assertFlowJson(['error_msg' => 'Link expired.']);

    expect($response->response->headers->get('Content-Type'))->toStartWith('text/plain');
});

it('refuses to resolve a decrypted request outside the middleware', function (): void {
    $this->withoutExceptionHandling();

    expect(fn () => $this->get('/not-a-flow'))->toThrow(NotAFlowRequest::class);
});
