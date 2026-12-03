<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Resolvers;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use KeruStudio\WhatsAppFlowsCrypto\Exceptions\MissingAppSecret;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\AppSecretResolver;
use KeruStudio\WhatsAppFlowsCrypto\SignatureVerifier;

final readonly class ConfigAppSecretResolver implements AppSecretResolver
{
    public function __construct(private Repository $config) {}

    public function resolve(Request $request): SignatureVerifier
    {
        $secret = $this->config->get('whatsapp-flows-crypto.app_secret');
        $previous = $this->config->get('whatsapp-flows-crypto.previous_app_secrets', []);

        if (! is_string($secret) || $secret === '') {
            throw MissingAppSecret::make();
        }

        return new SignatureVerifier($secret, ...array_values(array_filter(
            is_array($previous) ? $previous : [],
            static fn (mixed $value): bool => is_string($value) && $value !== '',
        )));
    }
}
