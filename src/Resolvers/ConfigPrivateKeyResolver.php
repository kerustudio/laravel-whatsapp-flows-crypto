<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Resolvers;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Request;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\PrivateKeyResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Exceptions\MissingPrivateKey;
use KeruStudio\WhatsAppFlowsCrypto\PrivateKey;

final class ConfigPrivateKeyResolver implements PrivateKeyResolver
{
    private ?PrivateKey $privateKey = null;

    public function __construct(private readonly Repository $config) {}

    public function resolve(Request $request): PrivateKey
    {
        return $this->privateKey();
    }

    public function privateKey(): PrivateKey
    {
        return $this->privateKey ??= $this->load();
    }

    private function load(): PrivateKey
    {
        $pem = $this->string('whatsapp-flows-crypto.private_key');
        $path = $this->string('whatsapp-flows-crypto.private_key_path');
        $passphrase = $this->string('whatsapp-flows-crypto.passphrase');

        return match (true) {
            $pem !== null => PrivateKey::fromPem(str_replace('\n', "\n", $pem), $passphrase),
            $path !== null => PrivateKey::fromFile($path, $passphrase),
            default => throw MissingPrivateKey::notConfigured(),
        };
    }

    private function string(string $key): ?string
    {
        $value = $this->config->get($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
