<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Release;

use Override;

use function sleep;

/**
 * Waits between two attempts at something GitHub may not show yet.
 */
interface Pause
{
    /**
     * Wait before the next attempt.
     *
     * @param int<0, max> $seconds How long to wait
     */
    public function forSeconds(int $seconds): void;
}

/**
 * Pauses the process for real.
 */
final class SleepingPause implements Pause
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function forSeconds(int $seconds): void
    {
        sleep($seconds);
    }
}
