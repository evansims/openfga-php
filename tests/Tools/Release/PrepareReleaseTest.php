<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tests\Tools\TemporaryDirectories;
use OpenFGA\Tools\Release\ProcessCommandRunner;

use function array_filter;
use function array_slice;
use function array_values;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function str_contains;
use function unlink;

require_once __DIR__ . '/../../../tools/release/load.php';

describe('PrepareRelease', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('prepares the release on a branch and opens a pull request', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['gh', 'pr', 'create'], 0, "https://github.com/evansims/openfga-php/pull/141\n");

        expect($release->release('1.6.1'))->toBe(0);
        expect($release->runner->commands)->toBe([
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
            [PHP_BINARY, 'tools/docs/generate.php'],
            [PHP_BINARY, 'tools/llms-generator.php'],
            ['git', 'add', '--', 'docs/API', 'llms.txt'],
            ['git', 'ls-files', '--modified', '--others', '--exclude-standard'],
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
        expect($release->runner->workingDirectories)->each->toBe($release->root);
        expect(file_get_contents($release->root . '/CHANGELOG.md'))
            ->toBe(
                "# Changelog\n\n## [Unreleased]\n\n## [1.6.1] - 2026-12-15\n\n- A\n\n## [1.6.0] - 2025-07-07\n\n- B\n",
            );
        expect(file_get_contents($release->root . '/src/Client.php'))->toContain("public const string VERSION = '1.6.1';");
        expect($release->console->lines)->toContain('https://github.com/evansims/openfga-php/pull/141');
        expect(array_slice($release->console->lines, -1))
            ->toBe(['Merge the pull request, then run: composer release:tag 1.6.1']);
    });

    it('refuses a version with a v prefix before running any command', function (): void {
        $release = new PrepareReleaseFixture;
        expect($release->release('v1.6.1'))->toBe(1);
        expect($release->runner->commands)->toBe([]);
        expect($release->console->lines)->toHaveCount(1);
    });

    it('stops before any command when the docs dependencies are missing', function (): void {
        $release = new PrepareReleaseFixture;
        unlink($release->root . '/' . PrepareReleaseFixture::DOCS_AUTOLOADER);

        $release->expectStoppedBeforeBranching();
        expect($release->runner->commands)->toBe([]);
        expect($release->console->lines[0] ?? '')->toContain('composer install --working-dir=tools/docs');
    });

    it('regenerates the documentation from the release files', function (string $generator): void {
        $release = new PrepareReleaseFixture;
        $client = '';
        $changelog = '';
        $release->runner->on(
            [PHP_BINARY, $generator],
            effect: static function () use ($release, &$client, &$changelog): void {
                $client = (string) file_get_contents($release->root . '/src/Client.php');
                $changelog = (string) file_get_contents($release->root . '/CHANGELOG.md');
            },
        );

        expect($release->release('1.6.1'))->toBe(0);
        expect($client)->toContain("public const string VERSION = '1.6.1';");
        expect($changelog)->toContain('## [1.6.1] - 2026-12-15');
    })->with(['tools/docs/generate.php', 'tools/llms-generator.php']);

    it('stops when a generator fails and leaves the branch', function (string $generator): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on([PHP_BINARY, $generator], 1, "Could not load OpenFGA\\Client\n");

        expect($release->release('1.6.1'))->toBe(1);
        expect($release->console->lines)->toBe([
            PHP_BINARY . " {$generator} failed: Could not load OpenFGA\\Client; the branch release/1.6.1 was left as it is.",
        ]);
        expect($release->runner->ran(['git', 'commit']))->toBeFalse();
        expect($release->runner->ran(['git', 'push']))->toBeFalse();
    })->with(['tools/docs/generate.php', 'tools/llms-generator.php']);

    it('does not run the second generator after the first one fails', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on([PHP_BINARY, 'tools/docs/generate.php'], 1);

        expect($release->release('1.6.1'))->toBe(1);
        expect($release->runner->ran([PHP_BINARY, 'tools/llms-generator.php']))->toBeFalse();
    });

    it('stages the deletion of a page the generator removes', function (): void {
        $release = new PrepareReleaseFixture;
        $page = $release->root . '/docs/API/Models/Gone.md';
        $git = static function (string ...$arguments) use ($release): string {
            $command = ['git', '-c', 'user.name=Test', '-c', 'user.email=test@example.com', ...array_values($arguments)];
            $result = (new ProcessCommandRunner)->run($command, $release->root);
            expect($result->exitCode)->toBe(0);

            return $result->output;
        };
        mkdir(dirname($page), 0o777, true);
        file_put_contents($page, "# Gone\n");
        file_put_contents($release->root . '/llms.txt', "# SDK\n");
        $git('init', '--quiet');
        $git('add', '.');
        $git('commit', '--quiet', '-m', 'Initial commit');
        $release->runner->on(
            [PHP_BINARY, 'tools/docs/generate.php'],
            effect: static fn (): bool => unlink($page),
        );
        $release->runner->on(
            ['git', 'add'],
            effect: static fn (array $command): string => $git(...array_slice($command, 1)),
        );

        expect($release->release('1.6.1'))->toBe(0);
        expect($git('status', '--porcelain'))->toContain("D  docs/API/Models/Gone.md\n");
        expect($git('ls-files', '--modified', '--others', '--exclude-standard'))->toBe('');
    });

    it('stops when a generator changes any other path and leaves the branch', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'ls-files'], 0, "docs/Features/Retries.md\nsrc/Client.php\n");

        expect($release->release('1.6.1'))->toBe(1);
        expect($release->console->lines)->toBe([
            'The documentation generators changed files outside docs/API/ and llms.txt: '
                . 'docs/Features/Retries.md, src/Client.php; the branch release/1.6.1 was left as it is.',
        ]);
        expect($release->runner->ran(['git', 'commit']))->toBeFalse();
        expect($release->runner->ran(['git', 'push']))->toBeFalse();
    });

    it('stops on a dirty working tree', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'status'], 0, " M src/Client.php\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops on a branch other than main', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'rev-parse', '--abbrev-ref', 'HEAD'], 0, "develop\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when main is ahead of origin/main', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'rev-list', '--left-right', '--count', 'origin/main...HEAD'], 0, "0\t2\n");

        $release->expectStoppedBeforeBranching();
        expect($release->console->lines[0] ?? '')->toContain('pull')->toContain('branch');
        expect($release->console->lines[0] ?? '')->not->toContain('push');
    });

    it('stops when main is behind origin/main', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'rev-list', '--left-right', '--count', 'origin/main...HEAD'], 0, "1\t0\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when the fetch fails', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'fetch'], 128, 'Could not resolve host');

        $release->expectStoppedBeforeBranching();
        expect($release->console->lines[0] ?? '')->toContain('Could not resolve host');
    });

    it('stops when the tag exists locally', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'tag', '--list'], 0, "v1.6.1\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when the tag exists on origin', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'ls-remote', '--tags'], 0, "abc123\trefs/tags/v1.6.1\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when the release branch exists locally', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'rev-parse', '--verify', '--quiet', 'refs/heads/release/1.6.1'], 0, "abc123\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when the release branch exists on origin', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'ls-remote', '--heads'], 0, "abc123\trefs/heads/release/1.6.1\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when the Unreleased section is empty', function (): void {
        $release = new PrepareReleaseFixture;
        $release->writeChangelog("# Changelog\n\n## [Unreleased]\n\n## [1.6.0] - 2025-07-07\n\n- B\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when the client has no version constant', function (): void {
        $release = new PrepareReleaseFixture;
        $release->writeClient("<?php\n\nfinal class Client\n{\n}\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when the changelog already has a section for the version', function (): void {
        $release = new PrepareReleaseFixture;
        $release->writeChangelog("# Changelog\n\n## [Unreleased]\n\n- A\n\n## [1.6.1] - 2026-01-01\n\n- B\n");

        $release->expectStoppedBeforeBranching();
    });

    it('stops when gh cannot reach the repository', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['gh', 'api'], 1, 'HTTP 401: Bad credentials');

        $release->expectStoppedBeforeBranching();
        expect($release->console->lines[0] ?? '')->toContain('evansims/openfga-php')->toContain('gh auth status');
    });

    it('stops when the release branch cannot be created and leaves both files as they are', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'switch'], 128, 'fatal: cannot switch');

        expect($release->release('1.6.1'))->toBe(1);
        expect(file_get_contents($release->root . '/CHANGELOG.md'))->toBe($release->changelog);
        expect(file_get_contents($release->root . '/src/Client.php'))->toBe($release->client);
        expect($release->runner->ran(['git', 'add']))->toBeFalse();
    });

    it('stops on a failed push, leaves the branch and opens no pull request', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['git', 'push'], 1, 'denied');

        expect($release->release('1.6.1'))->toBe(1);
        expect(
            array_filter($release->console->lines, static fn (string $line): bool => str_contains($line, 'denied')),
        )->not->toBeEmpty();
        expect(
            array_filter($release->console->lines, static fn (string $line): bool => str_contains($line, 'release/1.6.1')),
        )->not->toBeEmpty();
        expect($release->runner->ran(['gh', 'pr']))->toBeFalse();
    });

    it('names a failed pull request command without printing the release notes', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner->on(['gh', 'pr', 'create'], 1, 'HTTP 422');

        expect($release->release('1.6.1'))->toBe(1);
        expect($release->console->lines)->toHaveCount(1);
        expect($release->console->lines[0] ?? '')
            ->toStartWith('gh pr create failed')
            ->toContain('HTTP 422')
            ->toContain('release/1.6.1');
        expect($release->console->lines[0] ?? '')->not->toContain('- A');
    });

    it('links the pull request body to the release commit', function (): void {
        $release = new PrepareReleaseFixture;
        $release->writeChangelog("# Changelog\n\n## [Unreleased]\n\n- A, see [Retries](docs/Features/Retries.md) and [OpenFGA](https://openfga.dev)\n\n## [1.6.0] - 2025-07-07\n\n- B\n");

        expect($release->release('1.6.1'))->toBe(0);

        $create = array_values(
            array_filter(
                $release->runner->commands,
                static fn (array $command): bool => ['gh', 'pr', 'create'] === array_slice($command, 0, 3),
            ),
        );
        expect(array_slice($create[0] ?? [], -1))->toBe(['- A, see [Retries](https://github.com/evansims/openfga-php/blob/0123456789abcdef0123456789abcdef01234567/docs/Features/Retries.md) and [OpenFGA](https://openfga.dev)']);
        expect(file_get_contents($release->root . '/CHANGELOG.md'))->toContain('[Retries](docs/Features/Retries.md)');
    });

    it('stops before pushing when the release commit cannot be read', function (): void {
        $release = new PrepareReleaseFixture;
        $release->runner = PrepareReleaseFixture::runner('not-a-commit');

        expect($release->release('1.6.1'))->toBe(1);
        expect($release->console->lines[0] ?? '')->toContain('did not print a commit');
        expect($release->runner->ran(['git', 'push']))->toBeFalse();
        expect($release->runner->ran(['gh', 'pr', 'create']))->toBeFalse();
    });
});
