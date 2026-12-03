<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Testing;

use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Testing\TestResponse;
use KeruStudio\WhatsAppFlowsCrypto\KeyPair;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\FlowsCryptoManager;
use KeruStudio\WhatsAppFlowsCrypto\Testing\FlowClient;
use SensitiveParameter;

/**
 * For Laravel and Testbench test cases.
 *
 * @mixin TestCase
 */
trait InteractsWithWhatsAppFlows
{
    private ?FlowClient $flowClient = null;

    /**
     * Encrypt and sign the next flow requests for a specific key, e.g. a tenant's.
     */
    protected function withFlowKeys(KeyPair|string $publicKey, #[SensitiveParameter] ?string $appSecret = null): static
    {
        $this->flowClient = new FlowClient(
            $publicKey instanceof KeyPair ? $publicKey->publicKeyPem : $publicKey,
            $appSecret,
        );

        return $this;
    }

    protected function flow(): PendingFlowRequest
    {
        return new PendingFlowRequest(
            fn (string $uri, array $server, string $body): TestResponse => $this->call('POST', $uri, [], [], [], $server, $body),
            $this->flowClient ?? app(FlowsCryptoManager::class)->client(),
        );
    }
}
