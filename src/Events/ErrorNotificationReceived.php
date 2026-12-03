<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Events;

use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;

/**
 * WhatsApp reported that a previous response from your endpoint was invalid.
 */
final readonly class ErrorNotificationReceived
{
    public function __construct(public DecryptedRequest $flow) {}

    public function error(): ?string
    {
        $error = $this->flow->data['error'] ?? null;

        return is_string($error) ? $error : null;
    }

    public function message(): ?string
    {
        $message = $this->flow->data['error_message'] ?? null;

        return is_string($message) ? $message : null;
    }
}
