<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use OpenFGA\Events\{EventDispatcherInterface, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use OpenFGA\Observability\TelemetryInterface;
use Override;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use Throwable;

/**
 * Event-aware telemetry service that emits domain events.
 *
 * This service extends the base TelemetryService functionality by emitting
 * domain events for operation lifecycle, enabling decoupled observability.
 * What the telemetry provider or an operation event listener throws while an
 * operation starts or ends is dropped, and the other steps still run, so every
 * started operation records its end and dispatches its OperationCompletedEvent.
 */
final readonly class EventAwareTelemetryService implements TelemetryServiceInterface
{
    /**
     * Create a new event-aware telemetry service instance.
     *
     * @param TelemetryInterface|null       $telemetry       The underlying telemetry provider
     * @param EventDispatcherInterface|null $eventDispatcher Optional event dispatcher for domain events
     */
    public function __construct(
        private ?TelemetryInterface $telemetry,
        private ?EventDispatcherInterface $eventDispatcher = null,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function recordAuthenticationEvent(
        string $event,
        bool $success,
        float $duration,
        array $attributes = [],
    ): void {
        $this->telemetry?->recordAuthenticationEvent($event, $success, $duration, $attributes);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function recordFailure(
        TelemetryContext $context,
        Throwable $exception,
        mixed $result = null,
    ): void {
        $duration = $context->getDuration();

        $this->isolate(fn () => $this->telemetry?->endOperation(
            $context->span,
            false,
            $exception,
            array_merge($context->attributes, [
                'result_type' => null !== $result ? get_debug_type($result) : null,
                'error_class' => $exception::class,
                'error_message' => $exception->getMessage(),
            ]),
        ));

        $this->isolate(fn () => $this->recordOperationMetrics(
            $context->operation,
            $duration,
            $context->store,
            $context->model,
            array_merge($context->attributes, [
                'error' => true,
                'error_type' => $exception::class,
            ]),
        ));

        $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationCompletedEvent(
            operation: $context->operation,
            success: false,
            exception: $exception,
            storeId: $this->extractStoreId($context->store),
            modelId: $this->extractModelId($context->model),
            context: $context->attributes,
            result: $result,
        )));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function recordHttpRequest(
        RequestInterface $request,
        ?ResponseInterface $response = null,
        ?Throwable $exception = null,
        ?float $duration = null,
    ): void {
        // For standalone HTTP request tracking, create a minimal span
        $span = $this->telemetry?->startHttpRequest($request);

        // End the span immediately with the provided data
        $this->telemetry?->endHttpRequest($span, $response, $exception);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function recordOperationMetrics(
        string $operation,
        float $duration,
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model = null,
        array $attributes = [],
    ): void {
        $this->telemetry?->recordOperationMetrics($operation, $duration, $store, $model, $attributes);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function recordSuccess(
        TelemetryContext $context,
        mixed $result = null,
    ): void {
        $duration = $context->getDuration();

        $this->isolate(fn () => $this->telemetry?->endOperation(
            $context->span,
            true,
            null,
            array_merge($context->attributes, [
                'result_type' => null !== $result ? get_debug_type($result) : null,
            ]),
        ));

        $this->isolate(fn () => $this->recordOperationMetrics(
            $context->operation,
            $duration,
            $context->store,
            $context->model,
            $context->attributes,
        ));

        $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationCompletedEvent(
            operation: $context->operation,
            success: true,
            storeId: $this->extractStoreId($context->store),
            modelId: $this->extractModelId($context->model),
            context: $context->attributes,
            result: $result,
        )));
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function startOperation(
        string $operation,
        StoreInterface | string $store,
        AuthorizationModelInterface | string | null $model = null,
        array $attributes = [],
    ): TelemetryContext {
        $startTime = microtime(true);

        $this->isolate(fn () => $this->eventDispatcher?->dispatch(new OperationStartedEvent(
            operation: $operation,
            storeId: $this->extractStoreId($store),
            modelId: $this->extractModelId($model),
            context: $attributes,
        )));

        try {
            $span = $this->telemetry?->startOperation($operation, $store, $model, $attributes);
        } catch (Throwable) {
            $span = null;
        }

        return new TelemetryContext(
            operation: $operation,
            store: $store,
            model: $model,
            startTime: $startTime,
            span: $span,
            attributes: $attributes,
        );
    }

    /**
     * Extract the model ID for an operation event, treating an empty one as absent.
     *
     * @param  AuthorizationModelInterface|string|null $model The operation's model (for example 'model-1'), if any
     * @return string|null                             The model ID, or null when there is none or it is empty
     */
    private function extractModelId(AuthorizationModelInterface | string | null $model): ?string
    {
        $modelId = $model instanceof AuthorizationModelInterface ? $model->getId() : $model;

        return '' === $modelId ? null : $modelId;
    }

    /**
     * Extract the store ID for an operation event, treating an empty one as absent.
     *
     * @param  StoreInterface|string $store The operation's store (for example 'store-1'), or '' for none
     * @return string|null           The store ID, or null when it is empty
     */
    private function extractStoreId(StoreInterface | string $store): ?string
    {
        $storeId = $store instanceof StoreInterface ? $store->getId() : $store;

        return '' === $storeId ? null : $storeId;
    }

    /**
     * Run one step of recording an operation, and drop anything it throws.
     *
     * Each step runs on its own, so a provider or an operation event listener that throws
     * in one step cannot skip the others: an operation that started always records its
     * end and metrics, and dispatches its OperationCompletedEvent.
     *
     * @param callable(): mixed $step The step to run (for example ending the operation span)
     */
    private function isolate(callable $step): void
    {
        try {
            $step();
        } catch (Throwable) {
        }
    }
}
