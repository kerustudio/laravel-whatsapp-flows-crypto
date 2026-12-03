<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;
use KeruStudio\WhatsAppFlowsCrypto\FlowCipher;
use KeruStudio\WhatsAppFlowsCrypto\KeyPair;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\AppSecretResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\PrivateKeyResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Exceptions\NotAFlowRequest;
use KeruStudio\WhatsAppFlowsCrypto\SignatureVerifier;
use KeruStudio\WhatsAppFlowsCrypto\Testing\FlowClient;
use SensitiveParameter;

final readonly class FlowsCryptoManager
{
    public function __construct(
        private PrivateKeyResolver $privateKeys,
        private AppSecretResolver $appSecrets,
        private Repository $config,
    ) {}

    public function verify(Request $request): void
    {
        $this->appSecrets->resolve($request)->verify(
            $request->getContent(),
            $request->headers->get(SignatureVerifier::HEADER),
        );
    }

    public function decrypt(Request $request): DecryptedRequest
    {
        return (new FlowCipher($this->privateKeys->resolve($request)))->decrypt($request->getContent());
    }

    /**
     * The request decrypted by the whatsapp-flows middleware.
     */
    public function current(Request $request): DecryptedRequest
    {
        $flow = $request->attributes->get(DecryptedRequest::class);

        if (! $flow instanceof DecryptedRequest) {
            throw NotAFlowRequest::make();
        }

        return $flow;
    }

    public function generateKeyPair(#[SensitiveParameter] ?string $passphrase = null): KeyPair
    {
        return KeyPair::generate($passphrase);
    }

    /**
     * A client that encrypts and signs requests like WhatsApp, using the key and app secret for the request.
     */
    public function client(?Request $request = null): FlowClient
    {
        $request ??= new Request;
        $appSecret = $this->config->get('whatsapp-flows-crypto.app_secret');

        return new FlowClient(
            $this->privateKeys->resolve($request)->publicKey(),
            is_string($appSecret) ? $appSecret : null,
        );
    }
}
