<?php

declare(strict_types=1);

use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;
use KeruStudio\WhatsAppFlowsCrypto\FlowCipher;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\FlowResponse;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Tests\TestCase;
use KeruStudio\WhatsAppFlowsCrypto\Testing\FlowClient;

function decryptedRequest(?string $flowToken = 'token-1'): DecryptedRequest
{
    return (new FlowCipher(TestCase::keyPair()->privateKey()))
        ->decrypt(FlowClient::for(TestCase::keyPair())->init($flowToken)->body);
}

it('sends empty screen data as a JSON object', function (): void {
    $payload = FlowResponse::screen('EMPTY')->toPayload(decryptedRequest());

    expect($payload['data'])->toBeInstanceOf(stdClass::class)
        ->and(json_encode($payload))->toBe('{"screen":"EMPTY","data":{}}');
});

it('closes the flow with the flow token and params', function (): void {
    $this->flow()->init('token-9')->post('/flows/close')
        ->assertFlowScreen('SUCCESS')
        ->assertFlowData('extension_message_response.params', ['flow_token' => 'token-9', 'booking' => 'B-1']);
});

it('sends an arbitrary payload', function (): void {
    expect(FlowResponse::make(['data' => ['x' => 1]])->toPayload(decryptedRequest()))->toBe(['data' => ['x' => 1]]);
});

it('encrypts screen responses for the WhatsApp client', function (): void {
    $this->flow()->init()->post('/flows/empty')->assertFlowJson(['screen' => 'EMPTY', 'data' => []]);
});
