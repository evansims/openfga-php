<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Observability;

use OpenFGA\Observability\TelemetryInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;
use Throwable;

use function in_array;

/**
 * Mock telemetry implementation for testing observability functionality.
 */
final class MockTelemetry implements TelemetryInterface
{
    public array $authenticationEvents = [];

    public array $httpExceptions = [];

    public array $httpRequests = [];

    public array $recordedSpans = [];

    /**
     * @param list<string> $throwOn The TelemetryInterface methods that throw instead of recording (for example ['recordSpan'])
     */
    public function __construct(private readonly array $throwOn = [])
    {
    }

    public function endHttpRequest(object | null $span, ?ResponseInterface $response = null, ?Throwable $exception = null): void
    {
        $this->failIf(__FUNCTION__);

        if ($exception instanceof Throwable) {
            $this->httpExceptions[] = $exception;
        }
    }

    public function endOperation(object | null $span, bool $success, ?Throwable $exception = null, array $attributes = []): void
    {
        $this->failIf(__FUNCTION__);
    }

    public function recordAuthenticationEvent(string $event, bool $success, float $duration, array $attributes = []): void
    {
        $this->failIf(__FUNCTION__);

        $this->authenticationEvents[] = ['event' => $event, 'success' => $success, 'attributes' => $attributes];
    }

    public function recordCircuitBreakerState(string $endpoint, string $state, int $failures, float $failureRate): void
    {
        $this->failIf(__FUNCTION__);
    }

    public function recordOperationMetrics(string $operation, float $duration, $store, $model = null, array $attributes = []): void
    {
        $this->failIf(__FUNCTION__);
    }

    public function recordRetryAttempt(string $endpoint, int $attempt, int $delayMs, string $outcome, ?Throwable $exception = null): void
    {
        $this->failIf(__FUNCTION__);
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

        return null;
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
