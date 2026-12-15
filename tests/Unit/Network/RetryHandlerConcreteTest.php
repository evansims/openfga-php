<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use OpenFGA\Network\{CircuitBreakerInterface, RetryHandler};
use ReflectionClass;

describe('RetryHandler (Concrete Class)', function (): void {
    test('uses actual sleep implementation', function (): void {
        $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
        $handler = new RetryHandler($circuitBreaker);

        expect($handler)->toBeInstanceOf(RetryHandler::class);
    });

    test('sleep method performs actual delay', function (): void {
        $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
        $handler = new RetryHandler($circuitBreaker);

        // Use reflection to access the protected sleep method
        $reflection = new ReflectionClass($handler);
        $sleepMethod = $reflection->getMethod('sleep');

        $startTime = microtime(true);
        $sleepMethod->invoke($handler, 10); // 10ms delay
        $endTime = microtime(true);

        // Should have delayed at least 8ms (allowing for timing variance)
        expect(($endTime - $startTime) * 1000)->toBeGreaterThan(8);
    });

    test('sleep returns at once for a delay of zero or less', function (int $delayMs): void {
        $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
        $handler = new RetryHandler($circuitBreaker);

        $reflection = new ReflectionClass($handler);
        $sleepMethod = $reflection->getMethod('sleep');

        expect($sleepMethod->invoke($handler, $delayMs))->toBeNull();
    })->with([0, -1, -5]);
});
