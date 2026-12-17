<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use OpenFGA\Tests\Tools\Wiki\WikiFixture;

use function dirname;
use function fclose;
use function file_exists;
use function file_get_contents;
use function getenv;
use function preg_match;
use function proc_close;
use function proc_open;
use function scandir;
use function stream_get_contents;
use function strpos;
use function substr;

describe('sync-wiki.sh --dry-run', function (): void {
    beforeEach(function (): void {
        $this->temporary = WikiFixture::directory();
        $this->runSync = function (string ...$arguments): array {
            $process = proc_open(
                ['bash', dirname(__DIR__, 2) . '/tools/sync-wiki.sh', ...$arguments],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]],
                $pipes,
                $this->temporary,
                ['PATH' => (string) getenv('PATH'), 'TMPDIR' => $this->temporary, 'PHP' => PHP_BINARY],
            );

            expect($process)->toBeResource();

            fclose($pipes[0]);
            $output = (string) stream_get_contents($pipes[1]);
            fclose($pipes[1]);

            return ['exitCode' => proc_close($process), 'output' => $output];
        };
    });

    afterEach(function (): void {
        WikiFixture::remove($this->temporary);
    });

    it('builds the real docs with no broken link and leaves nothing behind', function (): void {
        $hadWikiContent = file_exists(dirname(__DIR__, 2) . '/wiki-content');

        $result = ($this->runSync)('--dry-run');

        expect($result['output'])->toContain(': 0 broken.')->toContain('Dry run: nothing was pushed.');
        expect($result['exitCode'])->toBe(0);
        expect(preg_match('/^Built \d+ pages in (.+)\.$/m', $result['output'], $built))->toBe(1);
        expect($built[1])->toStartWith($this->temporary . '/');
        expect(file_exists($built[1]))->toBeFalse();
        expect(file_exists(dirname($built[1])))->toBeFalse();
        expect(scandir($this->temporary))->toBe(['.', '..']);
        expect(file_exists(dirname(__DIR__, 2) . '/wiki-content'))->toBe($hadWikiContent);
    });

    it('keeps the build in the directory it is given', function (): void {
        $result = ($this->runSync)('--dry-run', 'build');

        expect($result['exitCode'])->toBe(0);
        expect($result['output'])->toContain('Dry run: the build is in build. Nothing was pushed.');
        expect(file_exists($this->temporary . '/build/Home.md'))->toBeTrue();
        expect(file_exists($this->temporary . '/build/_Sidebar.md'))->toBeTrue();
        expect(file_exists($this->temporary . '/build/API-Models-Store.md'))->toBeTrue();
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
        $result = ($this->runSync)('--push-now');

        expect($result['exitCode'])->toBe(2);
        expect($result['output'])->toContain('Usage:');
        expect(scandir($this->temporary))->toBe(['.', '..']);
    });
});
