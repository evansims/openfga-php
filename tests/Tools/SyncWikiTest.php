<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use const FILE_APPEND;

use PHPUnit\Framework\{Assert, Exception, ExpectationFailedException};

use function array_values;
use function basename;
use function copy;
use function dirname;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function getenv;
use function glob;
use function mkdir;
use function preg_match;
use function scandir;
use function strpos;
use function substr;
use function unlink;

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

/**
 * Runs Git in a directory and requires it to succeed.
 *
 * @param string $directory    The directory Git runs in
 * @param string ...$arguments The arguments passed to Git, such as 'init'
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When Git cannot start or fails
 *
 * @return string What Git printed
 */
function gitForWiki(string $directory, string ...$arguments): string
{
    $result = ToolProcess::run(
        ['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', ...array_values($arguments)],
        $directory,
        ['PATH' => (string) getenv('PATH')],
    );
    Assert::assertSame(0, $result['exitCode'], $result['output']);

    return $result['output'];
}

/**
 * Creates a committed repository that holds sync-wiki.sh, the wiki builder and one docs page.
 *
 * Its origin is a path that does not exist, so a real run that passes both guards stops at the release tag check
 * and never reaches GitHub.
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When Git fails
 *
 * @return string The repository's absolute path
 */
function wikiSourceRepository(): string
{
    $source = dirname(__DIR__, 2);
    $repository = TemporaryDirectories::withFiles([
        '.gitignore' => "/wiki-content/\n/wiki-repo/\n*.tmp.md\n",
        'docs/README.md' => "# Home\n\nWelcome.\n",
        'examples/snippets/check.php' => "<?php\n",
        'src/Client.php' => "<?php\n\nfinal class Client\n{\n    public const string VERSION = '1.0.0';\n}\n",
        'src/Store.php' => "<?php\n",
        'tools/wiki/navigation/_Footer.md' => "Footer\n",
    ]);
    mkdir($repository . '/tools/release');

    foreach (['tools/sync-wiki.sh', 'tools/wiki.php', 'tools/release/ReleaseFiles.php'] as $file) {
        copy($source . '/' . $file, $repository . '/' . $file);
    }

    $builder = glob($source . '/tools/wiki/*.php');

    foreach (false === $builder ? [] : $builder as $file) {
        copy($file, $repository . '/tools/wiki/' . basename($file));
    }

    gitForWiki($repository, 'init', '--quiet');
    gitForWiki($repository, 'remote', 'add', 'origin', $repository . '/missing.git');
    gitForWiki($repository, 'add', '.');
    gitForWiki($repository, 'commit', '--quiet', '-m', 'Initial commit');

    return $repository;
}

/**
 * Runs the copy of sync-wiki.sh in a repository from wikiSourceRepository().
 *
 * @param string $repository   The repository's absolute path
 * @param string ...$arguments The arguments passed to the script, such as '--dry-run'
 *
 * @throws Exception                  When PHPUnit cannot run the assertion
 * @throws ExpectationFailedException When the process cannot start
 *
 * @return array{exitCode: int, output: string} The exit code and the combined output
 */
function runSyncWikiIn(string $repository, string ...$arguments): array
{
    return ToolProcess::run(
        ['bash', $repository . '/tools/sync-wiki.sh', ...array_values($arguments)],
        $repository,
        ['PATH' => (string) getenv('PATH'), 'TMPDIR' => TemporaryDirectories::create(), 'PHP' => PHP_BINARY],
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

    it('prints the usage with --help without building or pushing', function (): void {
        $temporary = TemporaryDirectories::create();

        $result = runSyncWiki($temporary, '--help');

        expect($result['exitCode'])->toBe(0);
        expect($result['output'])->toStartWith('Usage:');
        expect(scandir($temporary))->toBe(['.', '..']);
    });

    it('refuses an argument it does not know without building or pushing', function (): void {
        $temporary = TemporaryDirectories::create();

        $result = runSyncWiki($temporary, '--push-now');

        expect($result['exitCode'])->toBe(2);
        expect($result['output'])->toContain('Usage:');
        expect(scandir($temporary))->toBe(['.', '..']);
    });
});

describe('sync-wiki.sh guards', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('refuses a wiki-repo without its own .git and keeps uncommitted work', function (): void {
        $repository = wikiSourceRepository();
        mkdir($repository . '/wiki-repo');
        file_put_contents($repository . '/wiki-repo/Home.md', "Old page\n");
        file_put_contents($repository . '/src/Store.php', "<?php\n\necho 'unsaved';\n");

        $result = runSyncWikiIn($repository);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('wiki-repo is not a Git repository of its own')
            ->toContain('Move wiki-repo out of the way');
        expect(file_get_contents($repository . '/src/Store.php'))->toContain('unsaved');
        expect(file_get_contents($repository . '/wiki-repo/Home.md'))->toBe("Old page\n");
        expect(file_exists($repository . '/wiki-content'))->toBeFalse();
    });

    it('refuses a wiki-repo whose origin is not the wiki', function (?string $origin, string $reported): void {
        $repository = wikiSourceRepository();
        mkdir($repository . '/wiki-repo');
        file_put_contents($repository . '/wiki-repo/Home.md', "Old page\n");
        gitForWiki($repository . '/wiki-repo', 'init', '--quiet');

        if (null !== $origin) {
            gitForWiki($repository . '/wiki-repo', 'remote', 'add', 'origin', $origin);
        }

        $result = runSyncWikiIn($repository);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain("The origin of wiki-repo is {$reported}, not https://github.com/evansims/openfga-php.wiki.git.");
        expect(file_get_contents($repository . '/wiki-repo/Home.md'))->toBe("Old page\n");
        expect(file_exists($repository . '/wiki-content'))->toBeFalse();
    })->with([
        'another repository' => ['https://example.com/other.git', 'https://example.com/other.git'],
        'no origin' => [null, 'not set'],
    ]);

    it('refuses to publish input that is not committed', function (string $path): void {
        $repository = wikiSourceRepository();
        file_put_contents($repository . '/' . $path, "\n", FILE_APPEND);

        $result = runSyncWikiIn($repository);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])
            ->toContain('uncommitted changes or are untracked or ignored')
            ->toContain("\n   {$path}\n");
        expect(file_exists($repository . '/wiki-content'))->toBeFalse();
    })->with([
        'a changed page' => ['docs/README.md'],
        'an untracked page' => ['docs/Draft.md'],
        'an ignored page' => ['docs/Draft.tmp.md'],
        'a changed snippet' => ['examples/snippets/check.php'],
        'a changed version' => ['src/Client.php'],
        'a changed navigation page' => ['tools/wiki/navigation/_Footer.md'],
        'a changed builder class' => ['tools/wiki/WikiBuilder.php'],
        'a changed build command' => ['tools/wiki.php'],
        'a changed version reader' => ['tools/release/ReleaseFiles.php'],
    ]);

    it('refuses a staged change', function (): void {
        $repository = wikiSourceRepository();
        file_put_contents($repository . '/docs/README.md', "Staged.\n", FILE_APPEND);
        gitForWiki($repository, 'add', 'docs/README.md');

        $result = runSyncWikiIn($repository);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain("\n   docs/README.md\n");
    });

    it('refuses a deleted page whose deletion is not committed', function (): void {
        $repository = wikiSourceRepository();
        unlink($repository . '/docs/README.md');

        $result = runSyncWikiIn($repository);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain("\n   docs/README.md\n");
    });

    it('accepts a wiki clone and changes to files the build does not read', function (): void {
        $repository = wikiSourceRepository();
        mkdir($repository . '/wiki-repo');
        gitForWiki($repository . '/wiki-repo', 'init', '--quiet');
        gitForWiki(
            $repository . '/wiki-repo',
            'remote',
            'add',
            'origin',
            'https://github.com/evansims/openfga-php.wiki.git',
        );
        file_put_contents($repository . '/src/Store.php', "\n", FILE_APPEND);
        file_put_contents($repository . '/docs/.DS_Store', '');
        file_put_contents($repository . '/examples/snippets/.DS_Store', '');

        $result = runSyncWikiIn($repository);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('Tag v1.0.0 is not on GitHub');
    });

    it('builds uncommitted pages on a dry run', function (): void {
        $repository = wikiSourceRepository();
        file_put_contents($repository . '/docs/Draft.md', "# Draft\n\nNot committed.\n");

        $result = runSyncWikiIn($repository, '--dry-run', 'build');

        expect($result['output'])->toContain('Nothing was pushed.');
        expect($result['exitCode'])->toBe(0);
        expect(file_get_contents($repository . '/build/Draft.md'))->toContain('Not committed.');
    });
});
