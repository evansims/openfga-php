<?php

declare(strict_types=1);

namespace OpenFGA\Observability;

use InvalidArgumentException;
use OpenFGA\Events\{HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Network\RequestRedactor;
use Override;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Event listener that forwards domain events to the telemetry provider.
 *
 * This decouples business logic from telemetry by using events to communicate
 * what happened without the business logic needing to know about telemetry.
 */
final readonly class TelemetryEventListener implements TelemetryEventListenerInterface
{
    /**
     * Create a listener that records a client's HTTP events.
     *
     * @param TelemetryInterface|null $telemetry The provider that receives a span for each event, or null to record nothing
     */
    public function __construct(
        private ?TelemetryInterface $telemetry,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects an emptied URI part
     */
    #[Override]
    public function onHttpRequestSent(HttpRequestSentEvent $event): void
    {
        $request = $event->getRequest();
        $this->telemetry?->recordSpan('http.request.sent', [
            'http.method' => $request->getMethod(),
            'http.url' => RequestRedactor::url($request->getUri()),
            'http.request.body.size' => $request->getBody()->getSize(),
            'openfga.operation' => $event->getOperation(),
            'openfga.store_id' => $event->getStoreId(),
            'openfga.model_id' => $event->getModelId(),
        ]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function onHttpResponseReceived(HttpResponseReceivedEvent $event): void
    {
        $response = $event->getResponse();
        $attributes = [
            'openfga.operation' => $event->getOperation(),
            'openfga.store_id' => $event->getStoreId(),
            'openfga.model_id' => $event->getModelId(),
        ];

        if ($response instanceof ResponseInterface) {
            $attributes['http.status_code'] = $response->getStatusCode();
            $attributes['http.response.body.size'] = $response->getBody()->getSize();
        }

        if ($event->getException() instanceof Throwable) {
            $attributes['exception.type'] = $event->getException()::class;
            $attributes['exception.message'] = $event->getException()->getMessage();
        }

        $this->telemetry?->recordSpan('http.response.received', $attributes);
    }

    /**
     * Record nothing for the end of an operation.
     *
     * The `openfga.{operation}` span that TelemetryInterface::startOperation() starts, and
     * TelemetryInterface::endOperation() ends, covers the operation, so the SDK's listener
     * records no span of its own for this event.
     *
     * @param OperationCompletedEvent $event The operation completed event
     */
    #[Override]
    public function onOperationCompleted(OperationCompletedEvent $event): void
    {
    }

    /**
     * Record nothing for the start of an operation.
     *
     * The `openfga.{operation}` span that TelemetryInterface::startOperation() starts covers
     * the operation, so the SDK's listener records no span of its own for this event.
     *
     * @param OperationStartedEvent $event The operation started event
     */
    #[Override]
    public function onOperationStarted(OperationStartedEvent $event): void
    {
    }
}
