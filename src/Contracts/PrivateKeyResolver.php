<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts;

use Illuminate\Http\Request;
use KeruStudio\WhatsAppFlowsCrypto\PrivateKey;

/**
 * Bind your own implementation to serve a different key per tenant, flow or route.
 */
interface PrivateKeyResolver
{
    public function resolve(Request $request): PrivateKey;
}
