<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use OpenFGA\Tests\Tools\Wiki\WikiFixture;

use function dirname;
use function fclose;
use function proc_close;
use function proc_open;
use function stream_get_contents;

describe('link-checker.php', function (): void {
    beforeEach(function (): void {
        $this->runChecker = function (array $files, array $arguments = ['docs/']): array {
            $directory = WikiFixture::repository($files);
            $process = proc_open(
                [PHP_BINARY, dirname(__DIR__, 2) . '/tools/link-checker.php', ...$arguments],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
                $pipes,
                $directory,
            );

            expect($process)->toBeResource();

            fclose($pipes[0]);
            $output = (string) stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $exitCode = proc_close($process);
            WikiFixture::remove($directory);

            return ['exitCode' => $exitCode, 'output' => $output];
        };
    });

    it('reports a link destination with an unencoded space as broken', function (): void {
        $result = ($this->runChecker)([
            'docs/README.md' => "- [Introduction](Getting Started/Introduction.md)\n"
                . "- [Retries](Getting Started/Introduction.md#retries)\n",
            'docs/Getting Started/Introduction.md' => "# Introduction\n\n## Retries\n",
        ]);

        expect($result['exitCode'])->toBe(1);
        $problem = '(Unencoded space in the link destination; write it as %20)';

        expect($result['output'])
            ->toContain("Getting Started/Introduction.md in docs/README.md {$problem}")
            ->toContain("Getting Started/Introduction.md#retries in docs/README.md {$problem}");
    });

    it('reads a link title as a title, not as part of the destination', function (): void {
        $result = ($this->runChecker)([
            'docs/README.md' => "- [Store](Store.md \"Store\")\n- [Again](Store.md 'Store')\n"
                . "- [Gone](Gone.md \"Gone\")\n",
            'docs/Store.md' => "# Store\n",
        ]);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Broken: 1')
            ->toContain('Gone.md in docs/README.md (File not found)')
            ->not->toContain('Unencoded space');
    });

    it('reads a destination or a title that holds parentheses whole', function (): void {
        $result = ($this->runChecker)([
            'docs/README.md' => "- [Store](Store.md \"Store (old)\")\n- [Again](Store.md 'Store (old)')\n"
                . "- [Titled](Store.md (Store))\n- [Draft](Notes_(draft).md)\n"
                . "- [Section](Store.md#store \"See (store)\")\n- [Gone](Gone_(old).md \"Gone (old)\")\n",
            'docs/Store.md' => "# Store\n",
            'docs/Notes_(draft).md' => "# Notes\n",
        ]);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Total: 6')
            ->toContain('Broken: 1')
            ->toContain('Gone_(old).md in docs/README.md (File not found)')
            ->not->toContain('Unencoded space');
    });

    it('accepts the same destination with the space encoded or in angle brackets', function (): void {
        $result = ($this->runChecker)([
            'docs/README.md' => "- [Introduction](Getting%20Started/Introduction.md)\n"
                . "- [Retries](Getting%20Started/Introduction.md#retries)\n"
                . "- [Again](<Getting Started/Introduction.md>)\n",
            'docs/Getting Started/Introduction.md' => "# Introduction\n\n## Retries\n",
        ]);

        expect($result['output'])->toContain('Broken: 0');
        expect($result['exitCode'])->toBe(0);
    });

    it('refuses an option that needs a value but has none', function (array $arguments, string $message): void {
        $result = ($this->runChecker)(['docs/README.md' => "# Docs\n"], $arguments);

        expect($result['exitCode'])->toBe(2)
            ->and($result['output'])->toContain($message);
    })->with([
        'a value after a space' => [['--format', 'json', 'docs/'], '--format needs a value, as in --format=json'],
        'no value at all' => [['--output', 'docs/'], '--output needs a value, as in --output=report.json'],
    ]);
});
