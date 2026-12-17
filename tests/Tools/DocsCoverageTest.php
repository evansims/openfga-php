<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use function dirname;
use function fclose;
use function proc_close;
use function proc_open;
use function stream_get_contents;

describe('docs-coverage.php', function (): void {
    it('refuses an option that needs a value but has none', function (array $arguments, string $message): void {
        $process = proc_open(
            [PHP_BINARY, dirname(__DIR__, 2) . '/tools/docs-coverage.php', ...$arguments],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes,
            dirname(__DIR__, 2),
        );

        expect($process)->toBeResource();

        fclose($pipes[0]);
        $output = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        expect(proc_close($process))->toBe(2)
            ->and($output)->toContain($message);
    })->with([
        'a value after a space' => [['--format', 'json'], '--format needs a value, as in --format=json'],
        'no value at all' => [['--output'], '--output needs a value, as in --output=coverage.json'],
    ]);
});
