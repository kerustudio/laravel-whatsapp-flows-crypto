<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\FlowsCryptoManager;

/**
 * @method static void verify(\Illuminate\Http\Request $request)
 * @method static \KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest decrypt(\Illuminate\Http\Request $request)
 * @method static \KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest current(\Illuminate\Http\Request $request)
 * @method static \KeruStudio\WhatsAppFlowsCrypto\KeyPair generateKeyPair(?string $passphrase = null)
 * @method static \KeruStudio\WhatsAppFlowsCrypto\Testing\FlowClient client(?\Illuminate\Http\Request $request = null)
 *
 * @see FlowsCryptoManager
 */
final class FlowsCrypto extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return FlowsCryptoManager::class;
    }
}
