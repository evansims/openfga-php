<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Network;

use OpenFGA\Network\RetryStrategyInterface;
use Throwable;

/**
 * Retry strategy for tests that records the configuration and exceptions it receives.
 *
 * It runs each operation exactly once, so a test can see what the SDK hands to
 * an application-supplied strategy without any retry taking place. An operation
 * that throws is passed to isRetryable() and then rethrown.
 */
final class RecordingRetryStrategy implements RetryStrategyInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $configs = [];

    /**
     * @var list<Throwable>
     */
    public array $exceptions = [];

    public function execute(callable $operation, array $config = []): mixed
    {
        $this->configs[] = $config;

        try {
            return $operation();
        } catch (Throwable $throwable) {
            $this->isRetryable($throwable);

            throw $throwable;
        }
    }

    public function getRetryDelay(int $attempt, array $config = []): int
    {
        return 0;
    }

    public function isRetryable(Throwable $exception): bool
    {
        $this->exceptions[] = $exception;

        return false;
    }
}
