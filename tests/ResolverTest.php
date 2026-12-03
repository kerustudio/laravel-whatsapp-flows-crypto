<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;
use KeruStudio\WhatsAppFlowsCrypto\KeyPair;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\AppSecretResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\PrivateKeyResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Exceptions\MissingPrivateKey;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\FlowResponse;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Resolvers\ConfigPrivateKeyResolver;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Tests\TestCase;
use KeruStudio\WhatsAppFlowsCrypto\PrivateKey;
use KeruStudio\WhatsAppFlowsCrypto\SignatureVerifier;

function configuredPublicKey(): string
{
    return app(ConfigPrivateKeyResolver::class)->privateKey()->publicKey();
}

it('reads a PEM stored on one line with escaped newlines', function (): void {
    config(['whatsapp-flows-crypto.private_key' => str_replace("\n", '\n', TestCase::keyPair()->privateKeyPem)]);

    expect(configuredPublicKey())->toBe(TestCase::keyPair()->publicKeyPem);
});

it('reads a passphrase protected key from a file', function (): void {
    $keyPair = KeyPair::generate('secret-passphrase');
    $path = tempnam(sys_get_temp_dir(), 'flows');
    file_put_contents($path, $keyPair->privateKeyPem);

    config([
        'whatsapp-flows-crypto.private_key' => null,
        'whatsapp-flows-crypto.private_key_path' => $path,
        'whatsapp-flows-crypto.passphrase' => 'secret-passphrase',
    ]);

    try {
        expect(configuredPublicKey())->toBe($keyPair->publicKeyPem);
    } finally {
        unlink($path);
    }
});

it('explains a missing private key', function (): void {
    config(['whatsapp-flows-crypto.private_key' => null, 'whatsapp-flows-crypto.private_key_path' => '']);

    configuredPublicKey();
})->throws(MissingPrivateKey::class, 'WHATSAPP_FLOWS_PRIVATE_KEY');

it('accepts previous app secrets during a rotation', function (): void {
    config(['whatsapp-flows-crypto.app_secret' => 'new-secret', 'whatsapp-flows-crypto.previous_app_secrets' => [TestCase::APP_SECRET]]);

    $this->flow()->init()->post('/flows')->assertFlowScreen('NEXT');
});

it('serves a different key per tenant through a custom resolver', function (): void {
    $tenantKeys = ['acme' => KeyPair::generate(), 'globex' => KeyPair::generate()];

    app()->instance(PrivateKeyResolver::class, new readonly class($tenantKeys) implements PrivateKeyResolver
    {
        /**
         * @param  array<string, KeyPair>  $keys
         */
        public function __construct(private array $keys) {}

        public function resolve(Request $request): PrivateKey
        {
            return $this->keys[$request->route('tenant')]->privateKey();
        }
    });

    Route::post('/tenants/{tenant}/flows', fn (DecryptedRequest $flow): FlowResponse => FlowResponse::screen('TENANT'))->middleware('whatsapp-flows');

    $this->withFlowKeys($tenantKeys['acme'], TestCase::APP_SECRET)->flow()->init()->post('/tenants/acme/flows')->assertFlowScreen('TENANT');
    $this->withFlowKeys($tenantKeys['acme'], TestCase::APP_SECRET)->flow()->init()->post('/tenants/globex/flows')->assertFlowStatus(421);
});

it('lets apps replace the app secret resolver', function (): void {
    app()->instance(AppSecretResolver::class, new readonly class implements AppSecretResolver
    {
        public function resolve(Request $request): SignatureVerifier
        {
            return new SignatureVerifier('per-app-secret');
        }
    });

    $this->withFlowKeys(TestCase::keyPair(), 'per-app-secret')->flow()->init()->post('/flows')->assertFlowScreen('NEXT');
});
