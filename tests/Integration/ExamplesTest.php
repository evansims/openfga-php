<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use function basename;
use function dirname;
use function fclose;
use function feof;
use function file_get_contents;
use function getenv;
use function glob;
use function hrtime;
use function preg_match_all;
use function proc_close;
use function proc_open;
use function proc_terminate;
use function stream_get_contents;
use function stream_select;
use function stream_set_blocking;

describe('Examples', function (): void {
    $examples = [];

    foreach (glob(dirname(__DIR__, 2) . '/examples/*/example.php') ?: [] as $path) {
        $examples[basename(dirname($path))] = $path;
    }

    test('are found', function () use ($examples): void {
        expect($examples)->not->toBeEmpty();
    });

    test('read their configuration with getenv()', function (string $example): void {
        expect(file_get_contents($example))->not->toContain('$_ENV');
    })->with($examples);

    test('runs cleanly', function (string $example): void {
        $process = proc_open(
            [
                PHP_BINARY,
                '-d',
                'variables_order=GPCS',
                '-d',
                'display_errors=1',
                '-d',
                'error_reporting=E_ALL',
                $example,
            ],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes,
            dirname($example),
            ['FGA_API_URL' => getOpenFgaUrl()] + getenv(),
        );

        expect($process)->toBeResource();

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);

        $output = '';
        $deadline = hrtime(true) + 60_000_000_000;

        while (! feof($pipes[1]) && hrtime(true) < $deadline) {
            $read = [$pipes[1]];
            $write = null;
            $except = null;

            if (0 < stream_select($read, $write, $except, 1)) {
                $output .= stream_get_contents($pipes[1]);
            }
        }

        if (! feof($pipes[1])) {
            proc_terminate($process, 9);
            $output .= "\nThe example did not finish within 60 seconds.";
        }

        fclose($pipes[1]);
        $exitCode = proc_close($process);

        preg_match_all('/❌|Failure|Fatal error|Uncaught|Warning:|Deprecated:|Notice:/u', $output, $errors);

        expect($exitCode)->toBe(0, $output)
            ->and($errors[0])->toBe([], $output);
    })->with($examples);
});
