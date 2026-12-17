<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Observability;

use ErrorException;
use LogicException;
use OpenFGA\Events\{EventDispatcher, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Observability\{OpenTelemetryProvider, OperationRecorder};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Services\{EventAwareTelemetryService, TelemetryServiceInterface};
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use OpenTelemetry\Context\Context;
use OpenTelemetry\SDK\Metrics\MeterProviderBuilder;
use OpenTelemetry\SDK\Trace\SpanExporter\InMemoryExporter;
use OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor;
use OpenTelemetry\SDK\Trace\TracerProvider;
use RuntimeException;
use Throwable;

use function iterator_to_array;

describe('OperationRecorder', function (): void {
    beforeEach(function (): void {
        $this->telemetry = new MockTelemetry;
        $this->events = new EventDispatcher;
        $this->completed = [];
        $this->events->addListener(
            OperationCompletedEvent::class,
            fn (OperationCompletedEvent $event) => $this->completed[] = $event->isSuccessful(),
        );
        $service = new EventAwareTelemetryService($this->telemetry, $this->events);
        $this->record = fn (callable $call): FailureInterface | SuccessInterface => OperationRecorder::record(
            static fn (): TelemetryServiceInterface => $service,
            $this->telemetry,
            'check',
            'store-1',
            'model-1',
            $call,
        );
    });

    test('records a Success and returns it unchanged', function (): void {
        $result = new Success('ok');

        expect(($this->record)(static fn (): Success => $result))->toBe($result);
        expect($this->telemetry->operations)->toBe([[
            'operation' => 'check',
            'store' => 'store-1',
            'model' => 'model-1',
            'ends' => [['success' => true, 'exception' => null]],
        ]]);
    });

    test('records a Failure with its error and returns it unchanged', function (): void {
        $result = new Failure(new RuntimeException('denied'));

        expect(($this->record)(static fn (): Failure => $result))->toBe($result);
        expect($this->telemetry->operations)->toHaveCount(1);
        expect($this->telemetry->operations[0]['ends'])->toHaveCount(1);
        expect($this->telemetry->operations[0]['ends'][0]['success'])->toBeFalse();
        expect($this->telemetry->operations[0]['ends'][0]['exception'])->toBe($result->err());
    });

    test('records a throw as a failure and rethrows it', function (): void {
        $exception = new RuntimeException('connection reset');
        $caught = null;

        try {
            ($this->record)(static fn (): never => throw $exception);
        } catch (Throwable $throwable) {
            $caught = $throwable;
        }

        expect($caught)->toBe($exception);
        expect($this->telemetry->operations[0]['ends'])->toBe([['success' => false, 'exception' => $exception]]);
    });

    test('returns the result unchanged when telemetry throws', function (
        string $method,
        Failure | Success $result,
    ): void {
        $telemetry = new MockTelemetry([$method]);
        $service = new EventAwareTelemetryService($telemetry, new EventDispatcher);
        $call = static fn (): Failure | Success => $result;

        expect(OperationRecorder::record(
            static fn (): TelemetryServiceInterface => $service,
            $telemetry,
            'check',
            'store-1',
            'model-1',
            $call,
        ))->toBe($result);
    })->with(['startOperation', 'endOperation', 'recordOperationMetrics'])->with([
        'a Success' => fn (): Success => new Success('ok'),
        'a Failure' => fn (): Failure => new Failure(new RuntimeException('denied')),
    ]);

    test('completes the operation when telemetry throws', function (string $method, array $metrics): void {
        $telemetry = new MockTelemetry([$method]);
        $service = new EventAwareTelemetryService($telemetry, $this->events);

        OperationRecorder::record(
            static fn (): TelemetryServiceInterface => $service,
            $telemetry,
            'check',
            'store-1',
            'model-1',
            static fn (): Success => new Success('ok'),
        );

        expect($this->completed)->toBe([true]);
        expect($telemetry->metrics)->toBe($metrics);
    })->with([
        'while starting' => ['startOperation', ['check']],
        'while ending the span' => ['endOperation', ['check']],
        'while recording metrics' => ['recordOperationMetrics', []],
    ]);

    test('runs the call unrecorded when the telemetry service cannot be built', function (): void {
        $result = new Success('ok');

        expect(OperationRecorder::record(
            static fn (): never => throw new LogicException('no telemetry service'),
            $this->telemetry,
            'check',
            'store-1',
            'model-1',
            static fn (): Success => $result,
        ))->toBe($result);
        expect($this->telemetry->operations)->toBe([]);
    });

    test('records and completes the operation when an OperationStartedEvent listener throws', function (): void {
        $this->events->addListener(OperationStartedEvent::class, static function (): never {
            throw new RuntimeException('listener failed');
        });
        $result = new Success('ok');

        expect(($this->record)(static fn (): Success => $result))->toBe($result);
        expect($this->telemetry->operations[0]['ends'])->toBe([['success' => true, 'exception' => null]]);
        expect($this->completed)->toBe([true]);
    });

    test('returns the result unchanged when an OperationCompletedEvent listener throws', function (): void {
        $this->events->addListener(OperationCompletedEvent::class, static function (): never {
            throw new RuntimeException('listener failed');
        });
        $result = new Success('ok');

        expect(($this->record)(static fn (): Success => $result))->toBe($result);
        expect($this->telemetry->operations[0]['ends'][0]['success'])->toBeTrue();
    });

    test('ends a streamed operation when the stream is read to its end', function (): void {
        $result = ($this->record)(static fn (): Success => new Success((static fn () => yield from ['a', 'b'])()));

        expect($this->telemetry->operations[0]['ends'])->toBe([]);
        expect(iterator_to_array($result->val(), false))->toBe(['a', 'b']);
        expect($this->telemetry->operations[0]['ends'])->toBe([['success' => true, 'exception' => null]]);
    });

    test('returns what the stream returns', function (): void {
        $result = ($this->record)(static fn (): Success => new Success((static function () {
            yield 'a';

            return 'done';
        })()));
        $stream = $result->val();

        iterator_to_array($stream, false);

        expect($stream->getReturn())->toBe('done');
    });

    test('ends a streamed operation as failed when reading it throws', function (): void {
        $exception = new RuntimeException('stalled');
        $stream = (static function () use ($exception) {
            yield 'a';

            throw $exception;
        })();
        $result = ($this->record)(static fn (): Success => new Success($stream));
        unset($stream);
        $caught = null;

        try {
            iterator_to_array($result->val(), false);
        } catch (Throwable $throwable) {
            $caught = $throwable;
        }

        expect($caught)->toBe($exception);
        expect($this->telemetry->operations[0]['ends'])->toBe([['success' => false, 'exception' => $exception]]);
    });

    test('ends a streamed operation once when the stream is abandoned', function (int $itemsRead): void {
        $result = ($this->record)(static fn (): Success => new Success((static fn () => yield from ['a', 'b'])()));

        if (0 < $itemsRead) {
            foreach ($result->val() as $item) {
                break;
            }
        }

        unset($result);

        expect($this->telemetry->operations[0]['ends'])->toBe([['success' => true, 'exception' => null]]);
    })->with([
        'never iterated' => [0],
        'left after the first item' => [1],
    ]);

    test('ends a streamed operation once when telemetry throws while ending it', function (): void {
        $telemetry = new MockTelemetry(['endOperation']);
        $service = new EventAwareTelemetryService($telemetry, $this->events);
        $result = OperationRecorder::record(
            static fn (): TelemetryServiceInterface => $service,
            $telemetry,
            'streamedListObjects',
            'store-1',
            'model-1',
            static fn (): Success => new Success((static fn () => yield from ['a', 'b'])()),
        );

        expect(iterator_to_array($result->val(), false))->toBe(['a', 'b']);

        unset($result);

        expect($telemetry->operations)->toHaveCount(1);
        expect($telemetry->operations[0]['ends'])->toBe([]);
        expect($this->completed)->toBe([true]);
    });

    describe('with the OpenTelemetry SDK', function (): void {
        afterEach(function (): void {
            $scope = Context::storage()->scope();
            $scope?->detach();

            expect($scope)->toBeNull();
        });

        test('leaves no scope attached by interleaved streams, and ends each once', function (): void {
            $spans = new InMemoryExporter;
            $tracer = (new TracerProvider(new SimpleSpanProcessor($spans)))->getTracer('test');
            $provider = new OpenTelemetryProvider($tracer, (new MeterProviderBuilder)->build()->getMeter('test'));
            $service = new EventAwareTelemetryService($provider, $this->events);
            $open = static fn (string $user): mixed => OperationRecorder::record(
                static fn (): TelemetryServiceInterface => $service,
                $provider,
                'streamedListObjects',
                'store-1',
                'model-1',
                static fn (): Success => new Success((static fn () => yield from [$user . ':a', $user . ':b'])()),
            )->val();

            set_error_handler(static function (int $level, string $message): never {
                throw new ErrorException($message, 0, $level);
            });

            try {
                $first = $open('anne');
                $scopeAfterFirst = Context::storage()->scope();
                $second = $open('beth');
                $scopeAfterSecond = Context::storage()->scope();
                $read = [...iterator_to_array($first, false), ...iterator_to_array($second, false)];
            } finally {
                restore_error_handler();
            }

            $streamSpans = array_values(array_filter(
                $spans->getSpans(),
                static fn ($span): bool => 'openfga.streamedListObjects' === $span->getName(),
            ));

            expect($scopeAfterFirst)->toBeNull();
            expect($scopeAfterSecond)->toBeNull();
            expect($read)->toBe(['anne:a', 'anne:b', 'beth:a', 'beth:b']);
            expect($streamSpans)->toHaveCount(2);
            expect($streamSpans[0]->getSpanId())->not->toBe($streamSpans[1]->getSpanId());
            expect($streamSpans[0]->getParentContext()->isValid())->toBeFalse();
            expect($streamSpans[1]->getParentContext()->isValid())->toBeFalse();
            expect($this->completed)->toBe([true, true]);
        });
    });
});
