<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tests\Tools\TemporaryDirectories;
use OpenFGA\Tools\Release\PrepareRelease;

use function file_get_contents;
use function file_put_contents;

/**
 * A throwaway repository on a clean, current main branch, ready for composer release to prepare 1.6.1.
 *
 * The repository holds a changelog with an Unreleased section, a client at 1.6.0 and the docs dependencies' autoloader.
 * Git, gh and the documentation generators are scripted through a FakeCommandRunner, and the console records what is
 * printed.
 */
final class PrepareReleaseFixture
{
    public const string CHANGELOG = "# Changelog\n\n## [Unreleased]\n\n- A\n\n## [1.6.0] - 2025-07-07\n\n- B\n";

    public const string CLIENT = "<?php\n\nfinal class Client\n{\n    public const string VERSION = '1.6.0';\n}\n";

    public const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    public const string DOCS_AUTOLOADER = 'tools/docs/vendor/autoload.php';

    public readonly FakeConsole $console;

    public readonly string $root;

    public string $changelog = self::CHANGELOG;

    public string $client = self::CLIENT;

    public FakeCommandRunner $runner;

    public function __construct()
    {
        $this->root = TemporaryDirectories::withFiles([
            'CHANGELOG.md' => self::CHANGELOG,
            'src/Client.php' => self::CLIENT,
            self::DOCS_AUTOLOADER => "<?php\n",
        ]);
        $this->runner = self::runner(self::COMMIT);
        $this->console = new FakeConsole;
    }

    /**
     * Create a runner on a clean main branch that matches origin/main and has no release branch yet.
     *
     * @param string $head What git rev-parse HEAD prints for the release commit, such as self::COMMIT
     */
    public static function runner(string $head): FakeCommandRunner
    {
        return (new FakeCommandRunner)
            ->on(['git', 'rev-parse', '--abbrev-ref'], 0, "main\n")
            ->on(['git', 'rev-list'], 0, "0\t0\n")
            ->on(['git', 'rev-parse', '--verify'], 1)
            ->on(['git', 'rev-parse', 'HEAD'], 0, $head . "\n");
    }

    /**
     * Check that the release stopped before it created a branch or changed a file, with one line saying why.
     */
    public function expectStoppedBeforeBranching(): void
    {
        expect($this->release('1.6.1'))->toBe(1);
        expect($this->runner->ran(['git', 'switch']))->toBeFalse();
        expect(file_get_contents($this->root . '/CHANGELOG.md'))->toBe($this->changelog);
        expect(file_get_contents($this->root . '/src/Client.php'))->toBe($this->client);
        expect($this->console->lines)->toHaveCount(1);
    }

    /**
     * Run composer release for the given version, then check that no command forced anything.
     *
     * @param  string $version The version to prepare, such as '1.6.1'
     * @return int    The exit code
     */
    public function release(string $version): int
    {
        $exitCode = (new PrepareRelease($this->runner, $this->console, $this->root, '2026-12-15'))->run($version);

        foreach ($this->runner->commands as $command) {
            expect($command)->not->toContain('--force');
            expect($command)->not->toContain('-f');
        }

        return $exitCode;
    }

    /**
     * Replace the changelog in the repository.
     *
     * @param string $changelog The new changelog
     */
    public function writeChangelog(string $changelog): void
    {
        $this->changelog = $changelog;
        file_put_contents($this->root . '/CHANGELOG.md', $changelog);
    }

    /**
     * Replace the client source in the repository.
     *
     * @param string $client The new source of src/Client.php
     */
    public function writeClient(string $client): void
    {
        $this->client = $client;
        file_put_contents($this->root . '/src/Client.php', $client);
    }
}
