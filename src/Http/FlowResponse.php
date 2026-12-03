<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Http;

use Closure;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\FlowsCryptoManager;
use stdClass;

final readonly class FlowResponse implements Responsable
{
    /**
     * @param  Closure(DecryptedRequest): array<array-key, mixed>  $payload
     */
    private function __construct(private Closure $payload) {}

    /**
     * Navigates to a screen. Empty data is sent as a JSON object, as WhatsApp requires.
     *
     * @param  array<array-key, mixed>  $data
     */
    public static function screen(string $screen, array $data = []): self
    {
        return new self(static fn (): array => [
            'screen' => $screen,
            'data' => $data === [] ? new stdClass : $data,
        ]);
    }

    /**
     * Completes the flow, passing the flow token and params back to your WhatsApp webhook.
     *
     * @param  array<string, mixed>  $params
     */
    public static function close(array $params = []): self
    {
        return new self(static fn (DecryptedRequest $flow): array => [
            'screen' => 'SUCCESS',
            'data' => [
                'extension_message_response' => [
                    'params' => ['flow_token' => $flow->flowToken, ...$params],
                ],
            ],
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    public static function make(array $payload): self
    {
        return new self(static fn (): array => $payload);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toPayload(DecryptedRequest $flow): array
    {
        return ($this->payload)($flow);
    }

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $flow = app(FlowsCryptoManager::class)->current($request);

        return self::encrypted($flow->encrypt($this->toPayload($flow)));
    }

    /**
     * @internal
     */
    public static function encrypted(string $body, int $status = 200): Response
    {
        return new Response($body, $status, ['Content-Type' => 'text/plain']);
    }
}
