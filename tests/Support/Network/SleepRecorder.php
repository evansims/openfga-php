<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Network;

use function array_sum;
use function usleep;

/**
 * Stands in for the request manager's sleep, so tests can add up long waits without waiting.
 *
 * usleep.php defines OpenFGA\Network\usleep(), which the request manager calls in place of
 * PHP's own. Between start() and stop() each wait is recorded and returns at once. Outside
 * them it sleeps as usual, so other tests are unaffected.
 */
final class SleepRecorder
{
    /**
     * The waits recorded since start(), in milliseconds, or null while not recording.
     *
     * @var list<int>|null
     */
    private static ?array $waits = null;

    /**
     * Record a wait, or make it when not recording.
     *
     * @param int $microseconds The wait the request manager asked for (for example 30000000)
     */
    public static function sleep(int $microseconds): void
    {
        if (null === self::$waits) {
            usleep($microseconds);

            return;
        }

        self::$waits[] = intdiv($microseconds, 1000);
    }

    /**
     * Start recording with no waits.
     */
    public static function start(): void
    {
        self::$waits = [];
    }

    /**
     * Stop recording and sleep as usual again.
     */
    public static function stop(): void
    {
        self::$waits = null;
    }

    /**
     * Add up the waits recorded since start().
     *
     * @return int The total in milliseconds (for example 90000)
     */
    public static function total(): int
    {
        return (int) array_sum(self::$waits ?? []);
    }
}
