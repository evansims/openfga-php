<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocsCoverage;

use LogicException;

/**
 * Measures a level. The word class Gauge in this sentence declares nothing.
 */
final class Gauge
{
    /**
     * Create a gauge.
     *
     * @param int $level The level to start from
     */
    public function __construct(private int $level)
    {
    }

    /**
     * Drop the level.
     */
    public function __destruct()
    {
        $this->reset();
    }

    /**
     * Read the level, with the tag this fixture leaves out.
     */
    public function read(): int
    {
        return $this->level;
    }

    /**
     * Set the level back to zero.
     */
    public function reset(): void
    {
        $this->level = 0;
    }

    /**
     * Refuse to go on, with the tag this fixture leaves out.
     */
    public function stop(): never
    {
        throw new LogicException('The gauge has stopped.');
    }

    /**
     * Name the unit.
     *
     * @return string The unit
     */
    public function unit(): string
    {
        return 'litre';
    }
}
