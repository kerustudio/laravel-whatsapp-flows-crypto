<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Exceptions;

use KeruStudio\WhatsAppFlowsCrypto\Exceptions\FlowCryptoException;
use LogicException;

final class NotAFlowRequest extends LogicException implements FlowCryptoException
{
    public static function make(): self
    {
        return new self('There is no decrypted WhatsApp Flows request. Add the [whatsapp-flows] middleware to the route.');
    }
}
