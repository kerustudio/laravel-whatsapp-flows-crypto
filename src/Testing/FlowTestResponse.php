<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Testing;

use Illuminate\Support\Arr;
use Illuminate\Testing\TestResponse;
use KeruStudio\WhatsAppFlowsCrypto\Testing\SimulatedRequest;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\Response;

final readonly class FlowTestResponse
{
    /**
     * @param  TestResponse<Response>  $response
     */
    public function __construct(public TestResponse $response, private SimulatedRequest $request) {}

    /**
     * The decrypted response body, as the WhatsApp client would read it.
     *
     * @return array<array-key, mixed>
     */
    public function json(): array
    {
        $body = (string) $this->response->baseResponse->getContent();

        return $body === '' ? [] : $this->request->decryptResponse($body);
    }

    public function assertFlowStatus(int $status): self
    {
        $this->response->assertStatus($status);

        return $this;
    }

    public function assertFlowScreen(string $screen): self
    {
        $this->response->assertOk();

        Assert::assertSame($screen, $this->json()['screen'] ?? null, 'The flow did not navigate to the expected screen.');

        return $this;
    }

    public function assertFlowData(string $key, mixed $value): self
    {
        $json = $this->json();
        $actual = Arr::get(array_key_exists('data', $json) && is_array($json['data']) ? $json['data'] : $json, $key);

        Assert::assertSame($value, $actual, "The flow data [{$key}] does not match.");

        return $this;
    }

    /**
     * @param  array<array-key, mixed>  $expected
     */
    public function assertFlowJson(array $expected): self
    {
        Assert::assertSame($expected, $this->json());

        return $this;
    }
}
