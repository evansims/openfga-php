<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use PHPUnit\Framework\{Exception, ExpectationFailedException};

use function array_values;
use function dirname;
use function file_exists;
use function file_get_contents;
use function getenv;
use function preg_match;
use function scandir;
use function strpos;
use function substr;

/**
 * Runs tools/sync-wiki.sh with its temporary files and working directory inside the given directory.
 *
 * @param string $temporary    The directory the script works in, such as one from TemporaryDirectories::create()
 * @param string ...$arguments The arguments passed to the script, such as '--dry-run'
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the process cannot start
 *
 * @return array{exitCode: int, output: string} The exit code and the combined output
 */
function runSyncWiki(string $temporary, string ...$arguments): array
{
    return ToolProcess::run(
        ['bash', dirname(__DIR__, 2) . '/tools/sync-wiki.sh', ...array_values($arguments)],
        $temporary,
        ['PATH' => (string) getenv('PATH'), 'TMPDIR' => $temporary, 'PHP' => PHP_BINARY],
    );
}

describe('sync-wiki.sh --dry-run', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('builds the real docs with no broken link and leaves nothing behind', function (): void {
        $temporary = TemporaryDirectories::create();
        $hadWikiContent = file_exists(dirname(__DIR__, 2) . '/wiki-content');

        $result = runSyncWiki($temporary, '--dry-run');

        expect($result['output'])->toContain(': 0 broken.')->toContain('Dry run: nothing was pushed.');
        expect($result['exitCode'])->toBe(0);
        expect(preg_match('/^Built \d+ pages in (.+)\.$/m', $result['output'], $built))->toBe(1);
        expect($built[1] ?? '')->toStartWith($temporary . '/');
        expect(file_exists($built[1] ?? ''))->toBeFalse();
        expect(file_exists(dirname($built[1] ?? '')))->toBeFalse();
        expect(scandir($temporary))->toBe(['.', '..']);
        expect(file_exists(dirname(__DIR__, 2) . '/wiki-content'))->toBe($hadWikiContent);
    });

    it('keeps the build in the directory it is given', function (): void {
        $temporary = TemporaryDirectories::create();

        $result = runSyncWiki($temporary, '--dry-run', 'build');

        expect($result['exitCode'])->toBe(0);
        expect($result['output'])->toContain('Dry run: the build is in build. Nothing was pushed.');
        expect(file_exists($temporary . '/build/Home.md'))->toBeTrue();
        expect(file_exists($temporary . '/build/_Sidebar.md'))->toBeTrue();
        expect(file_exists($temporary . '/build/API-Models-Store.md'))->toBeTrue();
    });

    it('checks the release tag exists before it builds or clones on a real run', function (): void {
        $script = (string) file_get_contents(dirname(__DIR__, 2) . '/tools/sync-wiki.sh');
        $realRun = substr($script, (int) strpos($script, 'Syncing documentation to GitHub Wiki'));
        $tagCheck = strpos($realRun, 'git ls-remote --exit-code --tags origin "refs/tags/v$VERSION"');

        expect($tagCheck)->toBeInt();
        expect($tagCheck)->toBeLessThan((int) strpos($realRun, 'tools/wiki.php build wiki-content'));
        expect($tagCheck)->toBeLessThan((int) strpos($realRun, 'git clone'));
        expect($realRun)->toContain('composer release:tag');
    });

    it('refuses an argument it does not know without building or pushing', function (): void {
        $temporary = TemporaryDirectories::create();

        $result = runSyncWiki($temporary, '--push-now');

        expect($result['exitCode'])->toBe(2);
        expect($result['output'])->toContain('Usage:');
        expect(scandir($temporary))->toBe(['.', '..']);
    });
});
