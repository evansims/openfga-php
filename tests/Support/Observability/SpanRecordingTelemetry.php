<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Observability;

use ArrayObject;
use OpenFGA\Observability\TelemetryInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;
use stdClass;
use Throwable;

use function count;
use function in_array;

/**
 * Telemetry spy for tests that numbers each HTTP span and records how it ended.
 *
 * startHttpRequest() returns a span holding its 1-based number and logs 'start N';
 * endHttpRequest() logs 'end N' and records the response or exception the span ended
 * with. Entries listed in $throwOn, such as 'start 2' or 'end 3', make that call throw
 * a RuntimeException instead of logging it. Pass an ArrayObject shared with
 * AsyncHttpClient to interleave span and transport entries in one log.
 */
final class SpanRecordingTelemetry implements TelemetryInterface
{
    /**
     * @var ArrayObject<int, string>
     */
    public readonly ArrayObject $log;

    /**
     * @var array<int, array{response: ?ResponseInterface, exception: ?Throwable}>
     */
    public array $ended = [];

    /**
     * @var list<RequestInterface>
     */
    public array $started = [];

    /**
     * @param list<string>                  $throwOn Log entries whose call throws instead (for example 'start 2')
     * @param ArrayObject<int, string>|null $log     The log to append to, or null for a new one
     */
    public function __construct(private readonly array $throwOn = [], ?ArrayObject $log = null)
    {
        $this->log = $log ?? new ArrayObject;
    }

    public function endHttpRequest(
        object | null $span,
        ?ResponseInterface $response = null,
        ?Throwable $exception = null,
    ): void {
        $number = $span instanceof stdClass && isset($span->number) ? (int) $span->number : 0;
        $this->record('end ' . $number);
        $this->ended[$number] = ['response' => $response, 'exception' => $exception];
    }

    public function endOperation(
        object | null $span,
        bool $success,
        ?Throwable $exception = null,
        array $attributes = [],
    ): void {
    }

    public function recordAuthenticationEvent(
        string $event,
        bool $success,
        float $duration,
        array $attributes = [],
    ): void {
    }

    public function recordCircuitBreakerState(string $endpoint, string $state, int $failures, float $failureRate): void
    {
    }

    public function recordOperationMetrics(
        string $operation,
        float $duration,
        $store,
        $model = null,
        array $attributes = [],
    ): void {
    }

    public function recordRetryAttempt(
        string $endpoint,
        int $attempt,
        int $delayMs,
        string $outcome,
        ?Throwable $exception = null,
    ): void {
    }

    public function recordSpan(string $name, array $attributes = []): void
    {
    }

    public function startHttpRequest(RequestInterface $request): object
    {
        $this->started[] = $request;
        $span = new stdClass;
        $span->number = count($this->started);
        $this->record('start ' . $span->number);

        return $span;
    }

    public function startOperation(string $operation, $store, $model = null, array $attributes = []): object | null
    {
        return null;
    }

    /**
     * Log an entry, or throw when the entry is listed in $throwOn.
     *
     * @param string $entry The log entry (for example 'start 1')
     */
    private function record(string $entry): void
    {
        if (in_array($entry, $this->throwOn, true)) {
            throw new RuntimeException('telemetry failed at ' . $entry);
        }

        $this->log[] = $entry;
    }
}
