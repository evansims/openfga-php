<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use OpenFGA\Events\{EventDispatcher, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Services\EventAwareTelemetryService;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use RuntimeException;

describe('EventAwareTelemetryService operation events', function (): void {
    beforeEach(function (): void {
        $this->events = new EventDispatcher;
        $this->seen = [];
        $remember = fn (OperationCompletedEvent | OperationStartedEvent $event) => $this->seen[] = $event;
        $this->events->addListener(OperationStartedEvent::class, $remember);
        $this->events->addListener(OperationCompletedEvent::class, $remember);
    });

    test('gives operation events no store or model ID for empty ones', function (): void {
        $service = new EventAwareTelemetryService(new MockTelemetry, $this->events);

        $service->recordSuccess($service->startOperation('listStores', '', ''));

        expect($this->seen)->toHaveCount(2);
        expect($this->seen[0]->getStoreId())->toBeNull();
        expect($this->seen[0]->getModelId())->toBeNull();
        expect($this->seen[1]->getStoreId())->toBeNull();
        expect($this->seen[1]->getModelId())->toBeNull();
    });

    test('dispatches OperationStartedEvent before the provider starts its span', function (): void {
        $telemetry = new MockTelemetry;
        $operationsWhenDispatched = null;
        $this->events->addListener(
            OperationStartedEvent::class,
            static function () use ($telemetry, &$operationsWhenDispatched): void {
                $operationsWhenDispatched = $telemetry->operations;
            },
        );

        (new EventAwareTelemetryService($telemetry, $this->events))->startOperation('check', 'store-1', 'model-1');

        expect($operationsWhenDispatched)->toBe([]);
        expect($telemetry->operations)->toHaveCount(1);
    });

    test('starts the span when an OperationStartedEvent listener throws', function (): void {
        $telemetry = new MockTelemetry;
        $this->events->addListener(OperationStartedEvent::class, static function (): never {
            throw new RuntimeException('listener failed');
        });

        $context = (new EventAwareTelemetryService($telemetry, $this->events))
            ->startOperation('check', 'store-1', 'model-1');

        expect($context->span)->not->toBeNull();
        expect($telemetry->operations)->toHaveCount(1);
    });

    test('carries on with a null span when the provider throws while starting', function (): void {
        $service = new EventAwareTelemetryService(new MockTelemetry(['startOperation']), $this->events);

        $context = $service->startOperation('check', 'store-1', 'model-1');
        $service->recordSuccess($context);

        expect($context->span)->toBeNull();
        expect($this->seen)->toHaveCount(2);
        expect($this->seen[1])->toBeInstanceOf(OperationCompletedEvent::class);
    });

    test('records every step of an ending operation when one step throws', function (
        string $method,
        bool $success,
        array $metrics,
        int $ends,
    ): void {
        $telemetry = new MockTelemetry([$method]);
        $service = new EventAwareTelemetryService($telemetry, $this->events);
        $context = $service->startOperation('check', 'store-1', 'model-1');

        $success
            ? $service->recordSuccess($context)
            : $service->recordFailure($context, new RuntimeException('denied'));

        expect($telemetry->operations[0]['ends'])->toHaveCount($ends);
        expect($telemetry->metrics)->toBe($metrics);
        expect($this->seen)->toHaveCount(2);
        expect($this->seen[1]->isSuccessful())->toBe($success);
    })->with([
        'endOperation on success' => ['endOperation', true, ['check'], 0],
        'recordOperationMetrics on success' => ['recordOperationMetrics', true, [], 1],
        'endOperation on failure' => ['endOperation', false, ['check'], 0],
        'recordOperationMetrics on failure' => ['recordOperationMetrics', false, [], 1],
    ]);

    test('records the end of an operation when an OperationCompletedEvent listener throws', function (): void {
        $telemetry = new MockTelemetry;
        $this->events->addListener(OperationCompletedEvent::class, static function (): never {
            throw new RuntimeException('listener failed');
        });
        $service = new EventAwareTelemetryService($telemetry, $this->events);

        $context = $service->startOperation('check', 'store-1', 'model-1');
        $service->recordFailure($context, new RuntimeException('denied'));

        expect($telemetry->operations[0]['ends'])->toHaveCount(1);
        expect($telemetry->metrics)->toBe(['check']);
    });
});
