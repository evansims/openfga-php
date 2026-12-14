<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Network;

use OpenFGA\Network\RetryStrategyInterface;
use Throwable;

/**
 * Retry strategy for tests that records the configuration it receives.
 *
 * It runs each operation exactly once, so a test can see what the SDK hands to
 * an application-supplied strategy without any retry taking place.
 */
final class RecordingRetryStrategy implements RetryStrategyInterface
{
    /**
     * @var list<array<string, mixed>>
     */
    public array $configs = [];

    public function execute(callable $operation, array $config = []): mixed
    {
        $this->configs[] = $config;

        return $operation();
    }

    public function getRetryDelay(int $attempt, array $config = []): int
    {
        return 0;
    }

    public function isRetryable(Throwable $exception): bool
    {
        return false;
    }
}
