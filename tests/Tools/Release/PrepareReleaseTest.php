<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tools\Release\PrepareRelease;

use function array_filter;
use function array_key_last;
use function array_slice;
use function array_values;
use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function rmdir;
use function str_contains;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

require_once __DIR__ . '/../../../tools/release/load.php';

describe('PrepareRelease', function (): void {
    beforeEach(function (): void {
        $this->root = sys_get_temp_dir() . '/release-prepare-' . uniqid();
        mkdir($this->root . '/src', 0o755, true);

        $this->changelog = "# Changelog\n\n## [Unreleased]\n\n- A\n\n## [1.6.0] - 2025-07-07\n\n- B\n";
        $this->client = "<?php\n\nfinal class Client\n{\n    public const string VERSION = '1.6.0';\n}\n";
        file_put_contents($this->root . '/CHANGELOG.md', $this->changelog);
        file_put_contents($this->root . '/src/Client.php', $this->client);

        $this->runner = (new FakeCommandRunner)
            ->on(['git', 'rev-parse', '--abbrev-ref'], 0, "main\n")
            ->on(['git', 'rev-list'], 0, "0\t0\n")
            ->on(['git', 'rev-parse', '--verify'], 1)
            ->on(['git', 'rev-parse', 'HEAD'], 0, "0123456789abcdef0123456789abcdef01234567\n");
        $this->console = new FakeConsole;

        $this->release = fn (string $version): int => (new PrepareRelease(
            $this->runner,
            $this->console,
            $this->root,
            '2026-12-15',
        ))->run($version);

        $this->expectStoppedBeforeBranching = function (): void {
            expect(($this->release)('1.6.1'))->toBe(1);
            expect($this->runner->ran(['git', 'switch']))->toBeFalse();
            expect(file_get_contents($this->root . '/CHANGELOG.md'))->toBe($this->changelog);
            expect(file_get_contents($this->root . '/src/Client.php'))->toBe($this->client);
            expect($this->console->lines)->toHaveCount(1);
        };
    });

    afterEach(function (): void {
        foreach ($this->runner->commands as $command) {
            expect($command)->not->toContain('--force')->not->toContain('-f');
        }

        unlink($this->root . '/CHANGELOG.md');
        unlink($this->root . '/src/Client.php');
        rmdir($this->root . '/src');
        rmdir($this->root);
    });

    it('prepares the release on a branch and opens a pull request', function (): void {
        $this->runner->on(['gh', 'pr', 'create'], 0, "https://github.com/evansims/openfga-php/pull/141\n");

        expect(($this->release)('1.6.1'))->toBe(0);
        expect($this->runner->commands)->toBe([
            ['git', 'status', '--porcelain'],
            ['git', 'rev-parse', '--abbrev-ref', 'HEAD'],
            ['git', 'fetch', 'origin'],
            ['git', 'rev-list', '--left-right', '--count', 'origin/main...HEAD'],
            ['git', 'tag', '--list', 'v1.6.1'],
            ['git', 'ls-remote', '--tags', 'origin', 'refs/tags/v1.6.1'],
            ['git', 'rev-parse', '--verify', '--quiet', 'refs/heads/release/1.6.1'],
            ['git', 'ls-remote', '--heads', 'origin', 'release/1.6.1'],
            ['gh', 'api', 'repos/evansims/openfga-php', '--jq', '.full_name'],
            ['git', 'switch', '-c', 'release/1.6.1'],
            ['git', 'add', '--', 'CHANGELOG.md', 'src/Client.php'],
            ['git', 'commit', '-m', 'chore: release 1.6.1'],
            ['git', 'rev-parse', 'HEAD'],
            ['git', 'push', '-u', 'origin', 'release/1.6.1'],
            [
                'gh',
                'pr',
                'create',
                '--repo',
                'evansims/openfga-php',
                '--base',
                'main',
                '--head',
                'release/1.6.1',
                '--title',
                'chore: release 1.6.1',
                '--body',
                '- A',
            ],
        ]);
        expect($this->runner->workingDirectories)->each->toBe($this->root);
        expect(file_get_contents($this->root . '/CHANGELOG.md'))
            ->toBe(
                "# Changelog\n\n## [Unreleased]\n\n## [1.6.1] - 2026-12-15\n\n- A\n\n## [1.6.0] - 2025-07-07\n\n- B\n",
            );
        expect(file_get_contents($this->root . '/src/Client.php'))->toContain("public const string VERSION = '1.6.1';");
        expect($this->console->lines)->toContain('https://github.com/evansims/openfga-php/pull/141');
        expect($this->console->lines[array_key_last($this->console->lines)])
            ->toBe('Merge the pull request, then run: composer release:tag 1.6.1');
    });

    it('refuses a version with a v prefix before running any command', function (): void {
        expect(($this->release)('v1.6.1'))->toBe(1);
        expect($this->runner->commands)->toBe([]);
        expect($this->console->lines)->toHaveCount(1);
    });

    it('stops on a dirty working tree', function (): void {
        $this->runner->on(['git', 'status'], 0, " M src/Client.php\n");

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops on a branch other than main', function (): void {
        $this->runner->on(['git', 'rev-parse', '--abbrev-ref', 'HEAD'], 0, "develop\n");

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when main is ahead of origin/main', function (): void {
        $this->runner->on(['git', 'rev-list', '--left-right', '--count', 'origin/main...HEAD'], 0, "0\t2\n");

        ($this->expectStoppedBeforeBranching)();
        expect($this->console->lines[0])->toContain('pull')->toContain('branch')->not->toContain('push');
    });

    it('stops when main is behind origin/main', function (): void {
        $this->runner->on(['git', 'rev-list', '--left-right', '--count', 'origin/main...HEAD'], 0, "1\t0\n");

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when the fetch fails', function (): void {
        $this->runner->on(['git', 'fetch'], 128, 'Could not resolve host');

        ($this->expectStoppedBeforeBranching)();
        expect($this->console->lines[0])->toContain('Could not resolve host');
    });

    it('stops when the tag exists locally', function (): void {
        $this->runner->on(['git', 'tag', '--list'], 0, "v1.6.1\n");

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when the tag exists on origin', function (): void {
        $this->runner->on(['git', 'ls-remote', '--tags'], 0, "abc123\trefs/tags/v1.6.1\n");

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when the release branch exists locally', function (): void {
        $this->runner->on(['git', 'rev-parse', '--verify', '--quiet', 'refs/heads/release/1.6.1'], 0, "abc123\n");

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when the release branch exists on origin', function (): void {
        $this->runner->on(['git', 'ls-remote', '--heads'], 0, "abc123\trefs/heads/release/1.6.1\n");

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when the Unreleased section is empty', function (): void {
        $this->changelog = "# Changelog\n\n## [Unreleased]\n\n## [1.6.0] - 2025-07-07\n\n- B\n";
        file_put_contents($this->root . '/CHANGELOG.md', $this->changelog);

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when the client has no version constant', function (): void {
        $this->client = "<?php\n\nfinal class Client\n{\n}\n";
        file_put_contents($this->root . '/src/Client.php', $this->client);

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when the changelog already has a section for the version', function (): void {
        $this->changelog = "# Changelog\n\n## [Unreleased]\n\n- A\n\n## [1.6.1] - 2026-01-01\n\n- B\n";
        file_put_contents($this->root . '/CHANGELOG.md', $this->changelog);

        ($this->expectStoppedBeforeBranching)();
    });

    it('stops when gh cannot reach the repository', function (): void {
        $this->runner->on(['gh', 'api'], 1, 'HTTP 401: Bad credentials');

        ($this->expectStoppedBeforeBranching)();
        expect($this->console->lines[0])->toContain('evansims/openfga-php')->toContain('gh auth status');
    });

    it('stops when the release branch cannot be created and leaves both files as they are', function (): void {
        $this->runner->on(['git', 'switch'], 128, 'fatal: cannot switch');

        expect(($this->release)('1.6.1'))->toBe(1);
        expect(file_get_contents($this->root . '/CHANGELOG.md'))->toBe($this->changelog);
        expect(file_get_contents($this->root . '/src/Client.php'))->toBe($this->client);
        expect($this->runner->ran(['git', 'add']))->toBeFalse();
    });

    it('stops on a failed push, leaves the branch and opens no pull request', function (): void {
        $this->runner->on(['git', 'push'], 1, 'denied');

        expect(($this->release)('1.6.1'))->toBe(1);
        expect(
            array_filter($this->console->lines, static fn (string $line): bool => str_contains($line, 'denied')),
        )->not->toBeEmpty();
        expect(
            array_filter($this->console->lines, static fn (string $line): bool => str_contains($line, 'release/1.6.1')),
        )->not->toBeEmpty();
        expect($this->runner->ran(['gh', 'pr']))->toBeFalse();
    });

    it('names a failed pull request command without printing the release notes', function (): void {
        $this->runner->on(['gh', 'pr', 'create'], 1, 'HTTP 422');

        expect(($this->release)('1.6.1'))->toBe(1);
        expect($this->console->lines)->toHaveCount(1);
        expect(
            $this->console->lines[0],
        )->toStartWith('gh pr create failed')->toContain('HTTP 422')->toContain('release/1.6.1')->not->toContain('- A');
    });

    it('links the pull request body to the release commit', function (): void {
        $changelog = "# Changelog\n\n## [Unreleased]\n\n- A, see [Retries](docs/Features/Retries.md) and [OpenFGA](https://openfga.dev)\n\n## [1.6.0] - 2025-07-07\n\n- B\n";
        file_put_contents($this->root . '/CHANGELOG.md', $changelog);

        expect(($this->release)('1.6.1'))->toBe(0);

        $create = array_values(
            array_filter(
                $this->runner->commands,
                static fn (array $command): bool => ['gh', 'pr', 'create'] === array_slice($command, 0, 3),
            ),
        );
        $body = $create[0][array_key_last($create[0])];
        expect($body)->toBe('- A, see [Retries](https://github.com/evansims/openfga-php/blob/0123456789abcdef0123456789abcdef01234567/docs/Features/Retries.md) and [OpenFGA](https://openfga.dev)');
        expect(file_get_contents($this->root . '/CHANGELOG.md'))->toContain('[Retries](docs/Features/Retries.md)');
    });

    it('stops before pushing when the release commit cannot be read', function (): void {
        $this->runner = (new FakeCommandRunner)
            ->on(['git', 'rev-parse', '--abbrev-ref'], 0, "main\n")
            ->on(['git', 'rev-list'], 0, "0\t0\n")
            ->on(['git', 'rev-parse', '--verify'], 1)
            ->on(['git', 'rev-parse', 'HEAD'], 0, "not-a-commit\n");

        expect(($this->release)('1.6.1'))->toBe(1);
        expect($this->console->lines[0])->toContain('did not print a commit');
        expect($this->runner->ran(['git', 'push']))->toBeFalse();
        expect($this->runner->ran(['gh', 'pr', 'create']))->toBeFalse();
    });
});
