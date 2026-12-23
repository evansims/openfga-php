<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tests\Tools\ToolProcess;
use PHPUnit\Framework\{Exception, ExpectationFailedException};

use function array_values;

/**
 * Runs tools/release.php with every error displayed and a PATH that reaches no program.
 *
 * @param string ...$arguments The arguments passed to the tool, such as 'tag'
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the process cannot start
 *
 * @return array{exitCode: int, output: string} The exit code and the combined output
 */
function runReleaseEntry(string ...$arguments): array
{
    return ToolProcess::run(
        [
            PHP_BINARY,
            '-d',
            'display_errors=1',
            '-d',
            'error_reporting=E_ALL',
            __DIR__ . '/../../../tools/release.php',
            ...array_values($arguments),
        ],
        __DIR__,
        ['PATH' => '/nonexistent'],
    );
}

describe('release entry', function (): void {
    it('prints the usage of both commands without a version', function (): void {
        $result = runReleaseEntry();

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('composer release <version>')
            ->toContain('composer release:tag <version>');
        expect($result['output'])->not->toContain('Deprecated:');
    });

    it('prints the usage with --help, and succeeds', function (): void {
        $result = runReleaseEntry('--help');

        expect($result['exitCode'])->toBe(0)
            ->and($result['output'])->toStartWith('Usage:');
    });

    it('refuses an invalid version before running any command', function (): void {
        $result = runReleaseEntry('v1.2.3');

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('not a valid version');
        expect($result['output'])->not->toContain('Deprecated:');
    });

    it('prints the usage for tag without a version', function (): void {
        $result = runReleaseEntry('tag');

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('composer release:tag <version>');
        expect($result['output'])->not->toContain('Deprecated:');
    });

    it('refuses an invalid version for tag before running any command', function (): void {
        $result = runReleaseEntry('tag', 'v1.2.3');

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('not a valid version');
        expect($result['output'])->not->toContain('Deprecated:');
    });

    it('accepts --yes with tag, before or after the version', function (string ...$arguments): void {
        $result = runReleaseEntry(...$arguments);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('not a valid version');
        expect($result['output'])->not->toContain('Usage:');
        expect($result['output'])->not->toContain('Deprecated:');
    })->with([
        'after the version' => ['tag', 'v1.2.3', '--yes'],
        'before the version' => ['tag', '--yes', 'v1.2.3'],
        'given twice' => ['tag', '--yes', 'v1.2.3', '--yes'],
    ]);

    it('prints the usage when --yes is given anywhere else', function (string ...$arguments): void {
        $result = runReleaseEntry(...$arguments);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('composer release:tag <version> -- --yes');
        expect($result['output'])->not->toContain('not a valid version');
        expect($result['output'])->not->toContain('Deprecated:');
    })->with([
        'with the prepare command' => ['v1.2.3', '--yes'],
        'alone' => ['--yes'],
        'with tag and no version' => ['tag', '--yes'],
        'with an extra argument' => ['tag', '--yes', 'v1.2.3', 'extra'],
    ]);
});
