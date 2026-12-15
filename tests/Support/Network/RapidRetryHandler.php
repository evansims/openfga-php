<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Network;

use ArrayObject;
use OpenFGA\Network\{AbstractRetryHandler, CircuitBreakerInterface};

/**
 * A retry handler for tests: no jitter, and it records each delay instead of sleeping.
 */
final readonly class RapidRetryHandler extends AbstractRetryHandler
{
    /**
     * @var ArrayObject<int, int>
     */
    public ArrayObject $sleeps;

    public function __construct(CircuitBreakerInterface $circuitBreaker, int $maxRetries = 3)
    {
        parent::__construct($circuitBreaker, $maxRetries);

        $this->sleeps = new ArrayObject;
    }

    protected function getJitterFactor(): float
    {
        return 0.0;
    }

    protected function sleep(int $delayMs): void
    {
        $this->sleeps->append($delayMs);
    }
}
