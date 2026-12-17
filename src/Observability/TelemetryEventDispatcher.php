<?php

declare(strict_types=1);

namespace OpenFGA\Observability;

use OpenFGA\Events\{EventDispatcherInterface, EventInterface, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent, OperationStartedEvent};
use Override;
use Throwable;

/**
 * Event dispatcher that hands a client's own events to its telemetry listener.
 *
 * The client dispatches every HTTP and operation event through this wrapper, so its
 * telemetry listener hears that client's events and no other's, without anything
 * being registered on the dispatcher you pass to the client. Every event then goes
 * on to the wrapped dispatcher, whose listeners behave exactly as they would without
 * the wrapper.
 *
 * @internal
 */
final readonly class TelemetryEventDispatcher implements EventDispatcherInterface
{
    /**
     * @param EventDispatcherInterface        $dispatcher The dispatcher your own listeners are registered on
     * @param TelemetryEventListenerInterface $listener   The client's telemetry listener
     */
    public function __construct(
        private EventDispatcherInterface $dispatcher,
        private TelemetryEventListenerInterface $listener,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function addListener(string $eventType, callable $listener): void
    {
        $this->dispatcher->addListener($eventType, $listener);
    }

    /**
     * Hand the event to the telemetry listener, then dispatch it to the wrapped dispatcher.
     *
     * The telemetry listener hears the event before any of your listeners can stop its
     * propagation, and anything it throws is dropped. What your listeners throw reaches
     * the caller as it would without the wrapper.
     *
     * @param EventInterface $event The event to dispatch (for example an HttpRequestSentEvent)
     */
    #[Override]
    public function dispatch(EventInterface $event): void
    {
        try {
            $this->notifyListener($event);
        } catch (Throwable) {
        }

        $this->dispatcher->dispatch($event);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getListeners(string $eventType): array
    {
        return $this->dispatcher->getListeners($eventType);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function hasListeners(string $eventType): bool
    {
        return $this->dispatcher->hasListeners($eventType);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function removeListeners(string $eventType): void
    {
        $this->dispatcher->removeListeners($eventType);
    }

    /**
     * Hand an HTTP or operation event to the telemetry listener method for its type.
     *
     * Any other event is not one the telemetry listener handles, so it is left alone.
     *
     * @param EventInterface $event The event being dispatched
     *
     * @throws Throwable If the telemetry listener throws
     */
    private function notifyListener(EventInterface $event): void
    {
        if ($event instanceof HttpRequestSentEvent) {
            $this->listener->onHttpRequestSent($event);

            return;
        }

        if ($event instanceof HttpResponseReceivedEvent) {
            $this->listener->onHttpResponseReceived($event);

            return;
        }

        if ($event instanceof OperationStartedEvent) {
            $this->listener->onOperationStarted($event);

            return;
        }

        if ($event instanceof OperationCompletedEvent) {
            $this->listener->onOperationCompleted($event);
        }
    }
}
