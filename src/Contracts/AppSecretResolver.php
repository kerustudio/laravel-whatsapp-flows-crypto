<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Contracts;

use Illuminate\Http\Request;
use KeruStudio\WhatsAppFlowsCrypto\SignatureVerifier;

/**
 * Bind your own implementation when requests come from more than one Meta app.
 */
interface AppSecretResolver
{
    public function resolve(Request $request): SignatureVerifier;
}
