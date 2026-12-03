<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\Middleware;

use Closure;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use KeruStudio\WhatsAppFlowsCrypto\DecryptedRequest;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Events\ErrorNotificationReceived;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\FlowsCryptoManager;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Http\FlowResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Verifies, decrypts and answers protocol requests so controllers only see screen navigation.
 */
final readonly class HandleFlowRequest
{
    public const ALIAS = 'whatsapp-flows';

    public const WITHOUT_SIGNATURE = 'without-signature';

    public function __construct(
        private FlowsCryptoManager $flows,
        private Dispatcher $events,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$options): Response
    {
        if (! in_array(self::WITHOUT_SIGNATURE, $options, true)) {
            $this->flows->verify($request);
        }

        $flow = $this->flows->decrypt($request);

        if ($flow->isHealthCheck()) {
            return FlowResponse::encrypted($flow->healthCheckResponse());
        }

        if ($flow->isErrorNotification()) {
            $this->events->dispatch(new ErrorNotificationReceived($flow));

            return FlowResponse::encrypted($flow->acknowledgedResponse());
        }

        $request->attributes->set(DecryptedRequest::class, $flow);

        return $next($request);
    }
}
