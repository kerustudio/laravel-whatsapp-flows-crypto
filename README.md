# WhatsApp Flows Crypto for Laravel

[![Tests](https://github.com/kerustudio/laravel-whatsapp-flows-crypto/actions/workflows/tests.yml/badge.svg)](https://github.com/kerustudio/laravel-whatsapp-flows-crypto/actions/workflows/tests.yml)
[![Latest Version](https://img.shields.io/packagist/v/kerustudio/laravel-whatsapp-flows-crypto.svg)](https://packagist.org/packages/kerustudio/laravel-whatsapp-flows-crypto)
[![License](https://img.shields.io/packagist/l/kerustudio/laravel-whatsapp-flows-crypto.svg)](LICENSE)

Laravel integration for [`kerustudio/whatsapp-flows-crypto-php`](https://github.com/kerustudio/whatsapp-flows-crypto-php). One middleware verifies, decrypts and answers the protocol side of a [WhatsApp Flows data endpoint](https://developers.facebook.com/docs/whatsapp/flows/guides/implementingyourflowendpoint), so your controllers only decide which screen comes next.

- verifies the `X-Hub-Signature-256` header by default,
- decrypts requests and injects them into your controllers,
- answers health checks and error notifications for you,
- encrypts your responses,
- turns every protocol failure into the status code WhatsApp expects,
- generates keys with an Artisan command,
- lets you test your flows end to end with encrypted, signed requests.

> An open-source community package by [Keru Studios](https://github.com/kerustudio), built for Meta's official WhatsApp Flows.

It does not build, publish or send flows.

## Installation

```bash
composer require kerustudio/laravel-whatsapp-flows-crypto
```

Requires PHP 8.2+ and Laravel 12 or 13.

## Configuration

Generate a key pair and upload the printed public key to WhatsApp:

```bash
php artisan whatsapp-flows:generate-keys --passphrase="your-passphrase"
```

The private key is written to `storage/app/private/whatsapp-flows/private.pem`, readable by its owner only. Then set:

```dotenv
WHATSAPP_FLOWS_PRIVATE_KEY_PATH=/path/to/storage/app/private/whatsapp-flows/private.pem
WHATSAPP_FLOWS_PASSPHRASE=your-passphrase
WHATSAPP_FLOWS_APP_SECRET=your-meta-app-secret
```

`WHATSAPP_FLOWS_PRIVATE_KEY` accepts the PEM contents instead of a path, including on one line with `\n` escapes. Run `php artisan whatsapp-flows:public-key` whenever WhatsApp asks you to upload the public key again.

To publish the configuration file:

```bash
php artisan vendor:publish --tag=whatsapp-flows-crypto-config
```

## Handling requests

```php
use App\Http\Controllers\BookingFlowController;

Route::post('/whatsapp/flows', BookingFlowController::class)->middleware('whatsapp-flows');
```

```php
use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;
use KeruStudio\WhatsAppFlowsCrypto\Enums\Action;
use KeruStudio\WhatsAppFlowsCrypto\Exceptions\FlowTokenExpired;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\FlowResponse;

final class BookingFlowController
{
    public function __invoke(DecryptedRequest $flow): FlowResponse
    {
        if (! Booking::tokenIsActive($flow->flowToken)) {
            throw new FlowTokenExpired($flow, 'This booking link has expired.');
        }

        return match ($flow->action) {
            Action::Init, Action::Back => FlowResponse::screen('WELCOME', ['branches' => Branch::options()]),
            Action::DataExchange => FlowResponse::screen('SERVICE', ['services' => Service::optionsFor($flow->data['branch'])]),
        };
    }
}
```

`DecryptedRequest` exposes `action`, `version`, `screen`, `data`, `flowToken` and the full `payload`. Health checks and error notifications never reach your controller.

### Responses

```php
FlowResponse::screen('SERVICE', ['services' => $services]); // navigate; empty data is sent as {}
FlowResponse::close(['booking_id' => $booking->id]);         // finish the flow; the flow token is added for you
FlowResponse::make(['screen' => 'X', 'data' => [...]]);      // any payload
```

### Errors

| Situation | Status |
|---|---|
| Missing or invalid `X-Hub-Signature-256` | 432 |
| Request encrypted for another key, or tampered with | 421 |
| Body is not an encrypted flow request | 400 |
| You throw `FlowTokenExpired` | 427, with your message encrypted for the user |

The service provider registers a renderer for these exceptions only. Configuration mistakes, such as a missing private key or app secret, surface as normal 500 errors so you notice them.

### Signature verification

Signatures are verified on every route using the middleware. A missing app secret is a configuration error, never a reason to let a request through. To opt out on a route explicitly:

```php
Route::post('/whatsapp/flows', BookingFlowController::class)->middleware('whatsapp-flows:without-signature');
```

While rotating the app secret, keep the old one valid:

```dotenv
WHATSAPP_FLOWS_APP_SECRET=new-secret
WHATSAPP_FLOWS_PREVIOUS_APP_SECRETS=old-secret
```

### Error notifications

When WhatsApp reports that one of your responses was invalid, the middleware acknowledges it and dispatches `KeruStudio\WhatsAppFlowsCrypto\Laravel\Events\ErrorNotificationReceived`:

```php
Event::listen(function (ErrorNotificationReceived $event) {
    Log::warning('WhatsApp flow error', ['error' => $event->error(), 'message' => $event->message()]);
});
```

## Multiple keys or apps

Bind your own resolvers to serve a key per tenant, or verify requests from several Meta apps:

```php
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts\PrivateKeyResolver;
use KeruStudio\WhatsAppFlowsCrypto\PrivateKey;

final class BusinessFlowKeyResolver implements PrivateKeyResolver
{
    public function resolve(Request $request): PrivateKey
    {
        $flow = $request->route('businessFlow');

        return PrivateKey::fromPem($flow->private_key, $flow->passphrase);
    }
}

// AppServiceProvider::register()
$this->app->singleton(PrivateKeyResolver::class, BusinessFlowKeyResolver::class);
```

`AppSecretResolver` works the same way and returns a `SignatureVerifier`.

## Testing

Use the `InteractsWithWhatsAppFlows` trait to send encrypted, signed requests exactly like WhatsApp and read the decrypted responses:

```php
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Testing\InteractsWithWhatsAppFlows;

uses(InteractsWithWhatsAppFlows::class);

it('shows services after picking a branch', function () {
    $this->flow()->dataExchange('WELCOME', ['branch' => '3'], flowToken: 'token-1')
        ->post('/whatsapp/flows')
        ->assertFlowScreen('SERVICE')
        ->assertFlowData('branch', '3');
});

it('rejects stale tokens', function () {
    $this->flow()->init('expired-token')
        ->post('/whatsapp/flows')
        ->assertFlowStatus(427)
        ->assertFlowData('error_msg', 'This booking link has expired.');
});
```

Requests use your configured key and app secret. For a tenant's key, call `$this->withFlowKeys($publicKeyPem, $appSecret)` first. `json()` returns the decrypted body and `response` the underlying `TestResponse`.

## Facade

```php
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Facades\FlowsCrypto;

FlowsCrypto::verify($request);
FlowsCrypto::decrypt($request);
FlowsCrypto::generateKeyPair('passphrase');
FlowsCrypto::client(); // the WhatsApp client simulator, configured with your keys
```

## Security

Please report vulnerabilities privately through [GitHub security advisories](https://github.com/kerustudio/laravel-whatsapp-flows-crypto/security/advisories/new) rather than public issues. Cryptographic code lives in [`kerustudio/whatsapp-flows-crypto-php`](https://github.com/kerustudio/whatsapp-flows-crypto-php); this package contains none.

## Testing the package

```bash
composer test
```

## Credits

Maintained by [Keru Studios](https://github.com/kerustudio).

## License

The MIT License (MIT). See [LICENSE](LICENSE).

## Disclaimer

This is a community package, maintained by Keru Studios. It is not affiliated with, endorsed by or sponsored by Meta Platforms, Inc. WhatsApp and Meta are trademarks of Meta Platforms, Inc.
