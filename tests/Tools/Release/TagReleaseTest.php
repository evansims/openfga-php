<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tools\Release\TagRelease;

use function array_filter;
use function array_slice;
use function array_values;
use function count;
use function explode;
use function file_put_contents;
use function glob;
use function in_array;
use function is_dir;
use function is_file;
use function rmdir;
use function str_contains;
use function str_repeat;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

require_once __DIR__ . '/../../../tools/release/load.php';

describe('TagRelease', function (): void {
    beforeEach(function (): void {
        $this->root = __DIR__;
        $this->scratch = sys_get_temp_dir() . '/release-tag-' . uniqid();
        $this->sha = 'aaaaaaa1' . str_repeat('0', 32);
        $this->taggedSha = 'bbbbbbb2' . str_repeat('0', 32);
        $this->tagObject = 'ccccccc3' . str_repeat('0', 32);
        $this->repository = 'evansims/openfga-php';

        $this->client = static fn (string $version): string => "<?php\n\nfinal class Client\n{\n    public const string VERSION = '{$version}';\n}\n";
        $this->changelog = static fn (string $section): string => "# Changelog\n\n## [Unreleased]\n\n{$section}## [1.6.0] - 2025-07-07\n\n- B\n";
        $this->checkRun = static fn (string $name, string $status, ?string $conclusion): string => json_encode(['name' => $name, 'status' => $status, 'conclusion' => $conclusion]) . "\n";
        $this->releaseView = static fn (bool $isDraft, string ...$assets): string => json_encode(['isDraft' => $isDraft, 'url' => 'https://example.test/draft', 'assets' => array_map(static fn (string $name): array => ['name' => $name], $assets)]);

        $this->commitCarries = function (string $sha, string $version, string $section): void {
            $this->script["git show {$sha}:src/Client.php"] = [[0, ($this->client)($version)]];
            $this->script["git show {$sha}:CHANGELOG.md"] = [[0, ($this->changelog)($section)]];
        };

        $this->script = [
            'git rev-parse origin/main' => [[0, "{$this->sha}\n"]],
            'gh api' => [[0, ($this->checkRun)('PHP 8.3', 'completed', 'success') . ($this->checkRun)('Rector', 'completed', 'success')]],
            'git log' => [[0, "abc1234 chore: release 1.6.1\n"]],
            'git rev-parse --verify' => [[1, '']],
            'gh release view' => [[1, 'release not found'], [0, ($this->releaseView)(true)]],
            'gh workflow run' => [[0, "https://github.com/evansims/openfga-php/actions/runs/123\n"]],
            'gh run download' => [[0, '', fn (): int => (int) file_put_contents($this->scratch . '/sbom.cyclonedx.json', '{}')]],
        ];
        ($this->commitCarries)($this->sha, '1.6.1', "## [1.6.1] - 2026-12-15\n\n- A\n\n");

        $this->resumeAt = function (string $sha, bool $annotated = true): void {
            $peeled = "{$sha}\trefs/tags/v1.6.1^{}\n";
            $this->script['git ls-remote'] = [[0, $annotated ? "{$this->tagObject}\trefs/tags/v1.6.1\n{$peeled}" : "{$sha}\trefs/tags/v1.6.1\n"]];
            ($this->commitCarries)($sha, '1.6.1', "## [1.6.1] - 2026-12-15\n\n- A\n\n");
        };

        $this->runner = new FakeCommandRunner;
        $this->console = new FakeConsole;

        $this->tag = function (string $version = '1.6.1'): int {
            foreach ($this->script as $prefix => $answers) {
                foreach ($answers as $answer) {
                    $this->runner->on(explode(' ', $prefix), ...$answer);
                }
            }

            return (new TagRelease($this->runner, $this->console, $this->root, '2026-12-15', $this->scratch))->run($version);
        };

        $this->said = fn (string $text): bool => [] !== array_filter($this->console->lines, static fn (string $line): bool => str_contains($line, $text));

        $this->expectNothingTagged = function (): void {
            expect($this->runner->ran(['git', 'tag']))->toBeFalse();
            expect($this->runner->ran(['git', 'push']))->toBeFalse();
        };

        $this->commandsStartingWith = fn (string ...$prefix): array => array_values(array_filter($this->runner->commands, static fn (array $command): bool => array_slice($command, 0, count($prefix)) === $prefix));
    });

    afterEach(function (): void {
        foreach ($this->runner->commands as $command) {
            foreach (['--force', '-f', '-d', 'delete'] as $forbidden) {
                expect(in_array($forbidden, $command, true))->toBeFalse();
            }
        }

        if (is_dir($this->scratch)) {
            foreach (glob($this->scratch . '/*') ?: [] as $path) {
                unlink($path);
            }

            rmdir($this->scratch);
        }
    });

    it('tags origin/main, drafts the release and attaches the SBOM', function (): void {
        $repository = $this->repository;

        expect(($this->tag)())->toBe(0);
        expect($this->runner->commands)->toBe([
            ['git', 'fetch', 'origin'],
            ['git', 'ls-remote', 'origin', 'refs/tags/v1.6.1', 'refs/tags/v1.6.1^{}'],
            ['git', 'rev-parse', 'origin/main'],
            ['git', 'show', $this->sha . ':src/Client.php'],
            ['git', 'show', $this->sha . ':CHANGELOG.md'],
            ['gh', 'api', '--paginate', "repos/evansims/openfga-php/commits/{$this->sha}/check-runs?per_page=100", '--jq', '.check_runs[] | {name, status, conclusion}'],
            ['git', 'log', '-1', '--format=%h %s', $this->sha],
            ['git', 'rev-parse', '--verify', '--quiet', 'refs/tags/v1.6.1^{commit}'],
            ['git', 'tag', '-s', 'v1.6.1', $this->sha, '-m', 'v1.6.1'],
            ['git', 'push', 'origin', 'refs/tags/v1.6.1'],
            ['gh', 'release', 'view', 'v1.6.1', '--repo', $repository, '--json', 'isDraft,url,assets'],
            ['gh', 'release', 'create', 'v1.6.1', '--repo', $repository, '--draft', '--verify-tag', '--title', 'v1.6.1', '--notes', '- A'],
            ['gh', 'release', 'view', 'v1.6.1', '--repo', $repository, '--json', 'isDraft,url,assets'],
            ['gh', 'workflow', 'run', 'security-sbom.yml', '--repo', $repository, '--ref', 'v1.6.1'],
            ['gh', 'run', 'watch', '123', '--repo', $repository, '--exit-status'],
            ['gh', 'run', 'download', '123', '--repo', $repository, '--name', 'sbom', '--dir', $this->scratch],
            ['gh', 'release', 'upload', 'v1.6.1', $this->scratch . '/openfga-php-sbom.cyclonedx.json', '--repo', $repository, '--clobber'],
        ]);
        expect($this->runner->workingDirectories)->each->toBe($this->root);
        expect(is_file($this->scratch . '/openfga-php-sbom.cyclonedx.json'))->toBeTrue();
        expect($this->console->questions)->toBe(['Tag abc1234 chore: release 1.6.1 as v1.6.1?']);
        expect($this->console->lines)->toContain('Draft release ready: https://example.test/draft');
    });

    it('marks a pre-release as one', function (): void {
        ($this->commitCarries)($this->sha, '1.7.0-rc.1', "## [1.7.0-rc.1] - 2026-12-15\n\n- A\n\n");

        expect(($this->tag)('1.7.0-rc.1'))->toBe(0);

        $create = ($this->commandsStartingWith)('gh', 'release', 'create');

        expect($create)->toHaveCount(1);
        expect($create[0][array_key_last($create[0])])->toBe('--prerelease');
    });

    it('refuses a version with a v prefix before running any command', function (): void {
        expect(($this->tag)('v1.6.1'))->toBe(1);
        expect($this->runner->commands)->toBe([]);
        expect($this->console->lines)->toHaveCount(1);
    });

    it('stops when origin/main carries another version', function (): void {
        ($this->commitCarries)($this->sha, '1.6.0', "## [1.6.1] - 2026-12-15\n\n- A\n\n");

        expect(($this->tag)())->toBe(1);
        ($this->expectNothingTagged)();
        expect(($this->said)('1.6.0'))->toBeTrue();
    });

    it('stops without release notes for the exact version', function (string $section): void {
        ($this->commitCarries)($this->sha, '1.6.1', $section);

        expect(($this->tag)())->toBe(1);
        ($this->expectNothingTagged)();
        expect($this->runner->ran(['gh']))->toBeFalse();
    })->with([
        'no section' => [''],
        'an empty section' => ["## [1.6.1] - 2026-12-15\n\n"],
        'only a 1.6.10 section' => ["## [1.6.10] - 2026-12-15\n\n- A\n\n"],
    ]);

    it('stops unless every check on the commit has passed', function (string $checkRuns, ?string $named): void {
        $this->script['gh api'] = [[0, $checkRuns]];

        expect(($this->tag)())->toBe(1);
        ($this->expectNothingTagged)();
        expect($this->console->questions)->toBe([]);

        if (null !== $named) {
            expect(($this->said)($named))->toBeTrue();
        }
    })->with([
        'a check still running' => [fn (): string => ($this->checkRun)('PHP 8.3', 'in_progress', null), 'PHP 8.3'],
        'a failed check' => [fn (): string => ($this->checkRun)('Rector', 'completed', 'failure'), 'Rector'],
        'no checks' => ['', null],
    ]);

    it('tags nothing when the answer is not yes', function (): void {
        $this->console = new FakeConsole(false);

        expect(($this->tag)())->toBe(1);
        ($this->expectNothingTagged)();
        expect($this->runner->ran(['gh', 'release']))->toBeFalse();
    });

    it('shows a changelog date that differs from today and still tags on yes', function (): void {
        ($this->commitCarries)($this->sha, '1.6.1', "## [1.6.1] - 2026-12-14\n\n- A\n\n");

        expect(($this->tag)())->toBe(0);
        expect(array_filter($this->console->lines, static fn (string $line): bool => str_contains($line, '2026-12-14') && str_contains($line, '2026-12-15')))->not->toBeEmpty();
        expect($this->runner->ran(['git', 'tag', '-s']))->toBeTrue();
    });

    it('resumes from a tag already on origin without tagging again', function (bool $annotated): void {
        ($this->resumeAt)($this->taggedSha, $annotated);

        expect(($this->tag)())->toBe(0);
        expect($this->runner->ran(['gh', 'api']))->toBeFalse();
        expect($this->console->questions)->toBe([]);
        ($this->expectNothingTagged)();
        expect($this->runner->ran(['git', 'rev-parse', 'origin/main']))->toBeFalse();
        expect($this->runner->ran(['git', 'show', $this->taggedSha . ':src/Client.php']))->toBeTrue();
        expect($this->runner->ran(['git', 'show', $this->taggedSha . ':CHANGELOG.md']))->toBeTrue();
        expect($this->runner->ran(['gh', 'release', 'create']))->toBeTrue();
        expect($this->runner->ran(['gh', 'release', 'upload']))->toBeTrue();
    })->with([
        'an annotated tag' => [true],
        'a lightweight tag' => [false],
    ]);

    it('stops resuming when the tagged commit carries another version', function (): void {
        ($this->resumeAt)($this->taggedSha);
        ($this->commitCarries)($this->taggedSha, '1.6.0', "## [1.6.1] - 2026-12-15\n\n- A\n\n");

        expect(($this->tag)())->toBe(1);
        expect($this->runner->ran(['gh']))->toBeFalse();
    });

    it('does not treat a tag for 1.6.10 as a tag for 1.6.1', function (): void {
        $this->script['git ls-remote'] = [[0, "{$this->taggedSha}\trefs/tags/v1.6.10\n"]];

        expect(($this->tag)())->toBe(0);
        expect($this->runner->commands[1])->toBe(['git', 'ls-remote', 'origin', 'refs/tags/v1.6.1', 'refs/tags/v1.6.1^{}']);
        expect($this->runner->ran(['git', 'rev-parse', 'origin/main']))->toBeTrue();
        expect($this->runner->ran(['git', 'tag', '-s', 'v1.6.1', $this->sha]))->toBeTrue();
    });

    it('pushes a local tag that already points at origin/main', function (): void {
        $this->script['git rev-parse --verify'] = [[0, "{$this->sha}\n"]];

        expect(($this->tag)())->toBe(0);
        expect($this->runner->ran(['git', 'tag']))->toBeFalse();
        expect($this->runner->ran(['git', 'push', 'origin', 'refs/tags/v1.6.1']))->toBeTrue();
    });

    it('stops when the local tag points at another commit', function (): void {
        $this->script['git rev-parse --verify'] = [[0, "{$this->taggedSha}\n"]];

        expect(($this->tag)())->toBe(1);
        ($this->expectNothingTagged)();
        expect(($this->said)($this->taggedSha))->toBeTrue();
    });

    it('stops before the release when the tag push fails', function (): void {
        $this->script['git push'] = [[1, 'denied']];

        expect(($this->tag)())->toBe(1);
        expect(($this->said)('denied'))->toBeTrue();
        expect($this->runner->ran(['gh', 'release']))->toBeFalse();
    });

    it('reports a release that is already published', function (): void {
        ($this->resumeAt)($this->taggedSha);
        $this->script['gh release view'] = [[0, ($this->releaseView)(false)]];

        expect(($this->tag)())->toBe(0);
        expect($this->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($this->runner->ran(['gh', 'workflow']))->toBeFalse();
        expect($this->runner->ran(['gh', 'release', 'upload']))->toBeFalse();
        expect(($this->said)('already published'))->toBeTrue();
        expect(($this->said)('https://example.test/draft'))->toBeTrue();
        expect(($this->said)('Draft release ready'))->toBeFalse();
    });

    it('leaves a draft that already has the SBOM as it is', function (): void {
        ($this->resumeAt)($this->taggedSha);
        $this->script['gh release view'] = [[0, ($this->releaseView)(true, 'openfga-php-sbom.cyclonedx.json')]];

        expect(($this->tag)())->toBe(0);
        expect($this->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($this->runner->ran(['gh', 'workflow', 'run']))->toBeFalse();
        expect($this->console->lines)->toContain('Draft release ready: https://example.test/draft');
    });

    it('attaches the SBOM to a draft that lacks it', function (): void {
        ($this->resumeAt)($this->taggedSha);
        $this->script['gh release view'] = [[0, ($this->releaseView)(true, 'other.zip')]];

        expect(($this->tag)())->toBe(0);
        expect($this->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($this->runner->ran(['gh', 'workflow', 'run']))->toBeTrue();
        expect($this->runner->ran(['gh', 'release', 'upload']))->toBeTrue();
    });

    it('stops when the SBOM cannot be built or downloaded', function (string $step, array $answer): void {
        $this->script[$step] = [$answer];

        expect(($this->tag)())->toBe(1);
        expect($this->runner->ran(['gh', 'release', 'upload']))->toBeFalse();
        expect($this->runner->ran(['gh', 'release', 'delete']))->toBeFalse();
    })->with([
        'a dispatch without a run URL' => ['gh workflow run', [0, '']],
        'a failed run' => ['gh run watch', [1, 'failure']],
        'a download without the file' => ['gh run download', [0, '']],
    ]);

    it('names a failed command without printing the release notes', function (): void {
        $this->script['gh release create'] = [[1, 'HTTP 422']];

        expect(($this->tag)())->toBe(1);
        expect($this->console->lines)->toHaveCount(1);
        expect($this->console->lines[0])->toStartWith('gh release create failed')->toContain('HTTP 422')->not->toContain('- A');
    });
});
