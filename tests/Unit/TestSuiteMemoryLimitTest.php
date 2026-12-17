<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Tests\Support\MemoryLimit;

use function get_cfg_var;
use function ini_get;
use function is_string;

describe('Test suite memory limit', function (): void {
    test('raises a lower limit to the floor and keeps one that is unlimited or already high enough', function (
        string $current,
        string $expected,
    ): void {
        expect(MemoryLimit::atLeast($current, '512M'))->toBe($expected);
    })->with([
        'the PHP default' => ['128M', '512M'],
        'a lowercase suffix' => ['256m', '512M'],
        'a plain byte count' => ['134217728', '512M'],
        'one byte short of the floor' => ['536870911', '512M'],
        'the floor in kilobytes' => ['524288K', '524288K'],
        'the floor itself' => ['512M', '512M'],
        'a CI limit in gigabytes' => ['2G', '2G'],
        'a lowercase gigabyte suffix' => ['1g', '1g'],
        'no limit' => ['-1', '-1'],
    ]);

    test('the suite runs under the limit it started with, raised to 512M and never lowered', function (): void {
        $started = get_cfg_var('memory_limit');

        expect(ini_get('memory_limit'))->toBe(MemoryLimit::atLeast(is_string($started) ? $started : '128M', '512M'));
    });
});
