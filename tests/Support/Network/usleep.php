<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use OpenFGA\Tests\Support\Network\SleepRecorder;

/**
 * Take the place of PHP's usleep() in the request manager, so SleepRecorder can record its waits.
 *
 * @param int $microseconds The time to sleep (for example 30000000)
 */
function usleep(int $microseconds): void
{
    SleepRecorder::sleep($microseconds);
}
