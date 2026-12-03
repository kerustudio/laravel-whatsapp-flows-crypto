<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Exceptions;

use InvalidArgumentException;
use KeruStudio\WhatsAppFlowsCrypto\Exceptions\FlowCryptoException;

final class MissingPrivateKey extends InvalidArgumentException implements FlowCryptoException
{
    public static function notConfigured(): self
    {
        return new self('No WhatsApp Flows private key is configured. Set WHATSAPP_FLOWS_PRIVATE_KEY or WHATSAPP_FLOWS_PRIVATE_KEY_PATH.');
    }
}
