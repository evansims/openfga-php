<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support;

use function ini_parse_quantity;

/**
 * Picks the memory limit the test suite runs under.
 *
 * PHP's default limit of 128M is too small for the whole unit suite, while CI and
 * coverage runs set a higher one on purpose. The suite needs a floor that raises
 * a low limit without ever lowering a higher or unlimited one.
 */
final class MemoryLimit
{
    /**
     * Return the current limit, or the floor when the current limit is lower.
     *
     * Both values use PHP's shorthand, so '128M', '524288K', '2G' and a plain byte
     * count all compare by size. A limit of -1 means no limit and is always kept.
     *
     * @param  string $current The memory_limit in effect, for example '128M', '2G' or '-1'
     * @param  string $floor   The lowest limit the suite should run under, for example '512M'
     * @return string The memory_limit to set: the current one when it is unlimited or high enough
     */
    public static function atLeast(string $current, string $floor): string
    {
        $bytes = ini_parse_quantity($current);

        if (0 > $bytes || $bytes >= ini_parse_quantity($floor)) {
            return $current;
        }

        return $floor;
    }
}
