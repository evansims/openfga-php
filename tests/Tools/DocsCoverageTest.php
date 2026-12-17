<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use function array_values;
use function dirname;

describe('docs-coverage.php', function (): void {
    it('refuses an option that needs a value but has none', function (string $message, string ...$arguments): void {
        $result = ToolProcess::run(
            [PHP_BINARY, dirname(__DIR__, 2) . '/tools/docs-coverage.php', ...array_values($arguments)],
            dirname(__DIR__, 2),
        );

        expect($result['exitCode'])->toBe(2)
            ->and($result['output'])->toContain($message);
    })->with([
        'a value after a space' => ['--format needs a value, as in --format=json', '--format', 'json'],
        'no value at all' => ['--output needs a value, as in --output=coverage.json', '--output'],
    ]);
});
