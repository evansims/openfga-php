<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tests\Tools\{TemporaryDirectories, ToolProcess};
use PHPUnit\Framework\{Exception, ExpectationFailedException};

use function array_values;

/**
 * Runs tools/wiki.php with errors displayed.
 *
 * @param string ...$arguments The arguments passed to the tool, such as 'check'
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the process cannot start
 *
 * @return array{exitCode: int, output: string} The exit code and the combined output
 */
function runWikiEntry(string ...$arguments): array
{
    return ToolProcess::run(
        [PHP_BINARY, '-d', 'display_errors=1', __DIR__ . '/../../../tools/wiki.php', ...array_values($arguments)],
    );
}

describe('wiki entry', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('prints the usage without a command', function (): void {
        $result = runWikiEntry();

        expect($result['exitCode'])->toBe(2);
        expect($result['output'])
            ->toContain('php tools/wiki.php build <directory>')
            ->toContain('php tools/wiki.php check <directory>');
    });

    it('prints the usage with --help, and succeeds', function (): void {
        $result = runWikiEntry('--help');

        expect($result['exitCode'])->toBe(0)
            ->and($result['output'])->toStartWith('Usage:');
    });

    it('passes built pages whose links all resolve', function (): void {
        $directory = TemporaryDirectories::withFiles([
            'Home.md' => "[Intro](Introduction)\n",
            'Introduction.md' => "[Home](Home)\n",
        ]);

        $result = runWikiEntry('check', $directory);

        expect($result['exitCode'])->toBe(0);
        expect($result['output'])->toContain('Checked 2 links in 2 pages: 0 broken.');
    });

    it('lists the broken links and fails', function (): void {
        $directory = TemporaryDirectories::withFiles(['Home.md' => "[Gone](Gone)\n"]);

        $result = runWikiEntry('check', $directory);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('Home.md: Gone does not name a page')
            ->toContain('Checked 1 links in 1 pages: 1 broken.');
    });

    it('fails the check when a page has a line too long to read for links', function (): void {
        $directory = TemporaryDirectories::withFiles([
            'Home.md' => '[Long](' . str_repeat('(', 100000) . str_repeat(')', 100000) . ')' . "\n",
        ]);

        $result = runWikiEntry('check', $directory);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain("The wiki links were not checked:\nHome.md: Could not read the links of a line (");
    });
});
