<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\DocsCoverage;

/**
 * The colors a gauge can show.
 */
enum GaugeColor: string
{
    case Green = 'green';

    /**
     * Name the color, with the tag this fixture leaves out.
     */
    public function label(): string
    {
        return $this->name;
    }
}
