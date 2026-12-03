<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Testing;

use Closure;
use Illuminate\Testing\TestResponse;
use KeruStudio\WhatsAppFlowsCrypto\SignatureVerifier;
use KeruStudio\WhatsAppFlowsCrypto\Testing\FlowClient;
use KeruStudio\WhatsAppFlowsCrypto\Testing\SimulatedRequest;
use Symfony\Component\HttpFoundation\Response;

final class PendingFlowRequest
{
    private ?SimulatedRequest $request = null;

    /**
     * @internal
     *
     * @param  Closure(string, array<string, string>, string): TestResponse<Response>  $post
     */
    public function __construct(private readonly Closure $post, private readonly FlowClient $client) {}

    public function ping(): self
    {
        return $this->with($this->client->ping());
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function init(?string $flowToken = null, array $data = []): self
    {
        return $this->with($this->client->init($flowToken, $data));
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function back(?string $screen = null, ?string $flowToken = null, array $data = []): self
    {
        return $this->with($this->client->back($screen, $flowToken, $data));
    }

    /**
     * @param  array<array-key, mixed>  $data
     */
    public function dataExchange(string $screen, array $data = [], ?string $flowToken = null): self
    {
        return $this->with($this->client->dataExchange($screen, $data, $flowToken));
    }

    public function errorNotification(string $screen, string $error, string $message, ?string $flowToken = null): self
    {
        return $this->with($this->client->errorNotification($screen, $error, $message, $flowToken));
    }

    /**
     * @param  array<array-key, mixed>  $payload
     */
    public function send(array $payload): self
    {
        return $this->with($this->client->send($payload));
    }

    public function post(string $uri): FlowTestResponse
    {
        $request = $this->request ?? $this->client->ping();
        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => '*/*'];

        if ($request->signature !== null) {
            $server['HTTP_'.strtoupper(str_replace('-', '_', SignatureVerifier::HEADER))] = $request->signature;
        }

        return new FlowTestResponse(($this->post)($uri, $server, $request->body), $request);
    }

    private function with(SimulatedRequest $request): self
    {
        $this->request = $request;

        return $this;
    }
}
