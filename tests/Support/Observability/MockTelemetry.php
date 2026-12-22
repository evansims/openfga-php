<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Observability;

use OpenFGA\Models\{AuthorizationModelInterface, StoreInterface};
use OpenFGA\Observability\TelemetryInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;
use stdClass;
use Throwable;

use function array_key_last;
use function in_array;

/**
 * Mock telemetry implementation for testing observability functionality.
 */
final class MockTelemetry implements TelemetryInterface
{
    public array $authenticationEvents = [];

    public array $httpExceptions = [];

    public array $httpRequests = [];

    /**
     * @var list<string> The operations whose metrics were recorded, in order
     */
    public array $metrics = [];

    /**
     * @var list<array<string, mixed>> The attributes each operation ended with, in order
     */
    public array $operationAttributes = [];

    /**
     * @var list<array{
     *     operation: string,
     *     store: StoreInterface|string,
     *     model: AuthorizationModelInterface|string|null,
     *     ends: list<array{success: bool, exception: ?Throwable}>,
     * }>
     */
    public array $operations = [];

    public array $recordedSpans = [];

    /**
     * @var list<array{endpoint: string, attempt: int, delayMs: int, outcome: string, exception: ?Throwable}>
     */
    public array $retries = [];

    /**
     * @param list<string> $throwOn The TelemetryInterface methods that throw instead of recording
     *                              (for example ['recordSpan'])
     */
    public function __construct(private readonly array $throwOn = [])
    {
    }

    public function endHttpRequest(
        object | null $span,
        ?ResponseInterface $response = null,
        ?Throwable $exception = null,
    ): void {
        $this->failIf(__FUNCTION__);

        if ($exception instanceof Throwable) {
            $this->httpExceptions[] = $exception;
        }
    }

    public function endOperation(
        object | null $span,
        bool $success,
        ?Throwable $exception = null,
        array $attributes = [],
    ): void {
        $this->failIf(__FUNCTION__);

        $this->operationAttributes[] = $attributes;

        if ($span instanceof stdClass && isset($span->index, $this->operations[$span->index])) {
            $this->operations[$span->index]['ends'][] = ['success' => $success, 'exception' => $exception];
        }
    }

    public function recordAuthenticationEvent(
        string $event,
        bool $success,
        float $duration,
        array $attributes = [],
    ): void {
        $this->failIf(__FUNCTION__);

        $this->authenticationEvents[] = ['event' => $event, 'success' => $success, 'attributes' => $attributes];
    }

    public function recordCircuitBreakerState(string $endpoint, string $state, int $failures, float $failureRate): void
    {
        $this->failIf(__FUNCTION__);
    }

    public function recordOperationMetrics(
        string $operation,
        float $duration,
        $store,
        $model = null,
        array $attributes = [],
    ): void {
        $this->failIf(__FUNCTION__);

        $this->metrics[] = $operation;
    }

    public function recordRetryAttempt(
        string $endpoint,
        int $attempt,
        int $delayMs,
        string $outcome,
        ?Throwable $exception = null,
    ): void {
        $this->failIf(__FUNCTION__);

        $this->retries[] = [
            'endpoint' => $endpoint,
            'attempt' => $attempt,
            'delayMs' => $delayMs,
            'outcome' => $outcome,
            'exception' => $exception,
        ];
    }

    public function recordSpan(string $name, array $attributes = []): void
    {
        $this->failIf(__FUNCTION__);

        $this->recordedSpans[] = ['name' => $name, 'attributes' => $attributes];
    }

    public function startHttpRequest(RequestInterface $request): object | null
    {
        $this->failIf(__FUNCTION__);

        $this->httpRequests[] = $request;

        return null;
    }

    public function startOperation(string $operation, $store, $model = null, array $attributes = []): object | null
    {
        $this->failIf(__FUNCTION__);

        $this->operations[] = ['operation' => $operation, 'store' => $store, 'model' => $model, 'ends' => []];

        $span = new stdClass;
        $span->index = array_key_last($this->operations);

        return $span;
    }

    /**
     * Throw when the method is one this mock was told to fail in.
     *
     * @param string $method The TelemetryInterface method being called
     *
     * @throws RuntimeException If the method is listed in throwOn
     */
    private function failIf(string $method): void
    {
        if (in_array($method, $this->throwOn, true)) {
            throw new RuntimeException('telemetry failed in ' . $method);
        }
    }
}
