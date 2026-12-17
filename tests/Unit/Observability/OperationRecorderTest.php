<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Observability;

use OpenFGA\Events\{EventDispatcher, OperationCompletedEvent, OperationStartedEvent};
use OpenFGA\Observability\OperationRecorder;
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Services\EventAwareTelemetryService;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use RuntimeException;
use Throwable;

use function iterator_to_array;

describe('OperationRecorder', function (): void {
    beforeEach(function (): void {
        $this->telemetry = new MockTelemetry;
        $this->events = new EventDispatcher;
        $service = new EventAwareTelemetryService($this->telemetry, $this->events);
        $this->record = static fn (callable $call): FailureInterface | SuccessInterface => OperationRecorder::record(
            $service,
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
        $service = new EventAwareTelemetryService(new MockTelemetry([$method]), new EventDispatcher);
        $call = static fn (): Failure | Success => $result;

        expect(OperationRecorder::record($service, 'check', 'store-1', 'model-1', $call))->toBe($result);
    })->with(['startOperation', 'endOperation', 'recordOperationMetrics'])->with([
        'a Success' => fn (): Success => new Success('ok'),
        'a Failure' => fn (): Failure => new Failure(new RuntimeException('denied')),
    ]);

    test('starts no span when an OperationStartedEvent listener throws', function (): void {
        $this->events->addListener(OperationStartedEvent::class, static function (): never {
            throw new RuntimeException('listener failed');
        });
        $result = new Success('ok');

        expect(($this->record)(static fn (): Success => $result))->toBe($result);
        expect($this->telemetry->operations)->toBe([]);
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
        $service = new EventAwareTelemetryService($telemetry, new EventDispatcher);
        $result = OperationRecorder::record(
            $service,
            'streamedListObjects',
            'store-1',
            'model-1',
            static fn (): Success => new Success((static fn () => yield from ['a', 'b'])()),
        );

        expect(iterator_to_array($result->val(), false))->toBe(['a', 'b']);

        unset($result);

        expect($telemetry->operations)->toHaveCount(1);
        expect($telemetry->operations[0]['ends'])->toBe([]);
    });
});
