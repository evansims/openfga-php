<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tools\Release\Pause;
use Override;

/**
 * Pause that records how long it was asked to wait and returns at once.
 */
final class FakePause implements Pause
{
    /**
     * @var list<int>
     */
    public array $waits = [];

    /**
     * @inheritDoc
     */
    #[Override]
    public function forSeconds(int $seconds): void
    {
        $this->waits[] = $seconds;
    }
}
