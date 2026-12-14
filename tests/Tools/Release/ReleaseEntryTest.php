<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use function fclose;
use function proc_close;
use function proc_open;
use function stream_get_contents;

describe('release entry', function (): void {
    beforeEach(function (): void {
        $this->runEntry = function (string ...$arguments): array {
            $process = proc_open(
                [PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=E_ALL', __DIR__ . '/../../../tools/release.php', ...$arguments],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
                $pipes,
                __DIR__,
                ['PATH' => __DIR__ . '/../Fixtures:/usr/bin:/bin'],
            );

            expect($process)->toBeResource();

            fclose($pipes[0]);
            $output = (string) stream_get_contents($pipes[1]);
            fclose($pipes[1]);

            return ['exitCode' => proc_close($process), 'output' => $output];
        };
    });

    it('prints the usage of both commands without a version', function (): void {
        $result = ($this->runEntry)();

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('composer release <version>')
            ->toContain('composer release:tag <version>')
            ->not->toContain('Deprecated:');
    });

    it('refuses an invalid version before running any command', function (): void {
        $result = ($this->runEntry)('v1.2.3');

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('not a valid version')->not->toContain('Deprecated:');
    });

    it('prints the usage for tag without a version', function (): void {
        $result = ($this->runEntry)('tag');

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('composer release:tag <version>')->not->toContain('Deprecated:');
    });

    it('refuses an invalid version for tag before running any command', function (): void {
        $result = ($this->runEntry)('tag', 'v1.2.3');

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('not a valid version')->not->toContain('Deprecated:');
    });
});
