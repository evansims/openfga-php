<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tests\Tools\TemporaryDirectories;

use function array_filter;
use function array_slice;
use function implode;
use function is_file;
use function str_contains;

require_once __DIR__ . '/../../../tools/release/load.php';

describe('TagRelease', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('tags origin/main, drafts the release and attaches the SBOM', function (): void {
        $release = new TagReleaseFixture;
        $repository = $release->repository;

        expect($release->tag())->toBe(0);
        expect($release->runner->commands)->toBe([
            ['git', 'fetch', 'origin'],
            ['git', 'ls-remote', 'origin', 'refs/tags/v1.6.1', 'refs/tags/v1.6.1^{}'],
            ['git', 'rev-parse', 'origin/main'],
            ['git', 'show', $release->sha . ':src/Client.php'],
            ['git', 'show', $release->sha . ':CHANGELOG.md'],
            ['gh', 'api', '--paginate', "repos/evansims/openfga-php/commits/{$release->sha}/check-runs?per_page=100", '--jq', '.check_runs[] | {name, status, conclusion}'],
            ['git', 'log', '-1', '--format=%h %s', $release->sha],
            ['git', 'rev-parse', '--verify', '--quiet', 'refs/tags/v1.6.1^{commit}'],
            ['git', 'tag', '-s', 'v1.6.1', $release->sha, '-m', 'v1.6.1'],
            ['git', 'push', 'origin', 'refs/tags/v1.6.1'],
            $release->listing,
            [
                'gh',
                'release',
                'create',
                'v1.6.1',
                '--repo',
                $repository,
                '--draft',
                '--verify-tag',
                '--title',
                'v1.6.1',
                '--notes',
                '- A',
            ],
            ['gh', 'workflow', 'run', 'security-sbom.yml', '--repo', $repository, '--ref', 'v1.6.1'],
            ['gh', 'run', 'watch', '123', '--repo', $repository, '--exit-status'],
            ['gh', 'run', 'download', '123', '--repo', $repository, '--name', 'sbom', '--dir', $release->scratch],
            [
                'gh',
                'release',
                'upload',
                'v1.6.1',
                $release->scratch . '/openfga-php-sbom.cyclonedx.json',
                '--repo',
                $repository,
            ],
        ]);
        expect($release->runner->workingDirectories)->each->toBe($release->root);
        expect(is_file($release->scratch . '/openfga-php-sbom.cyclonedx.json'))->toBeTrue();
        expect($release->console->questions)->toBe(['Tag abc1234 chore: release 1.6.1 as v1.6.1?']);
        expect($release->console->lines)->toContain('Pushed v1.6.1 to origin at abc1234.');
        expect($release->console->lines)->toContain('Draft release ready: ' . $release->draftUrl);
    });

    it('marks a pre-release as one', function (): void {
        $release = new TagReleaseFixture;
        $release->commitCarries($release->sha, '1.7.0-rc.1', "## [1.7.0-rc.1] - 2026-12-15\n\n- A\n\n");
        $release->answer($release->releases, 0);

        expect($release->tag('1.7.0-rc.1'))->toBe(0);

        $create = $release->commandsStartingWith('gh', 'release', 'create');

        expect($create)->toHaveCount(1);
        expect(array_slice($create[0] ?? [], -1))->toBe(['--prerelease']);
    });

    it('refuses a version with a v prefix before running any command', function (): void {
        $release = new TagReleaseFixture;
        expect($release->tag('v1.6.1'))->toBe(1);
        expect($release->runner->commands)->toBe([]);
        expect($release->console->lines)->toHaveCount(1);
    });

    it('stops when origin/main carries another version', function (): void {
        $release = new TagReleaseFixture;
        $release->commitCarries($release->sha, '1.6.0', "## [1.6.1] - 2026-12-15\n\n- A\n\n");

        expect($release->tag())->toBe(1);
        $release->expectNothingTagged();
        expect($release->said('1.6.0'))->toBeTrue();
    });

    it('stops without release notes for the exact version', function (string $section): void {
        $release = new TagReleaseFixture;
        $release->commitCarries($release->sha, '1.6.1', $section);

        expect($release->tag())->toBe(1);
        $release->expectNothingTagged();
        expect($release->runner->ran(['gh']))->toBeFalse();
    })->with([
        'no section' => [''],
        'an empty section' => ["## [1.6.1] - 2026-12-15\n\n"],
        'only a 1.6.10 section' => ["## [1.6.10] - 2026-12-15\n\n- A\n\n"],
    ]);

    it('stops unless every check on the commit has passed', function (string $checkRuns, ?string $named): void {
        $release = new TagReleaseFixture;
        $release->answer('gh api', 0, $checkRuns);

        expect($release->tag())->toBe(1);
        $release->expectNothingTagged();
        expect($release->console->questions)->toBe([]);

        if (null !== $named) {
            expect($release->said($named))->toBeTrue();
        }
    })->with([
        'a check still running' => [TagReleaseFixture::checkRun('PHP 8.3', 'in_progress', null), 'PHP 8.3'],
        'a failed check' => [TagReleaseFixture::checkRun('Rector', 'completed', 'failure'), 'Rector'],
        'no checks' => ['', null],
    ]);

    it('tags nothing when the answer is not yes', function (): void {
        $release = new TagReleaseFixture;
        $release->console = new FakeConsole(false);

        expect($release->tag())->toBe(1);
        $release->expectNothingTagged();
        expect($release->runner->ran(['gh', 'release']))->toBeFalse();
        expect(
            $release->console->lines,
        )->toContain('Nothing was tagged; run composer release:tag 1.6.1 again when you are ready, '
            . 'or composer release:tag 1.6.1 -- --yes where no terminal can answer.');
    });

    it('tags without asking when --yes is given', function (): void {
        $release = new TagReleaseFixture;
        expect($release->tag('1.6.1', true))->toBe(0);
        expect($release->console->questions)->toBe([]);
        expect($release->console->lines)->toContain(
            'Tag abc1234 chore: release 1.6.1 as v1.6.1? Yes, because --yes was given.',
        );
        expect($release->runner->ran(['git', 'tag', '-s']))->toBeTrue();
        expect($release->runner->ran(['git', 'push', 'origin', 'refs/tags/v1.6.1']))->toBeTrue();
    });

    it('still tags under --yes when the changelog date differs from today', function (): void {
        $release = new TagReleaseFixture;
        $release->commitCarries($release->sha, '1.6.1', "## [1.6.1] - 2026-12-14\n\n- A\n\n");

        expect($release->tag('1.6.1', true))->toBe(0);
        expect($release->console->questions)->toBe([]);
        expect($release->said('2026-12-15 (UTC)'))->toBeTrue();
        expect($release->said('answer no'))->toBeFalse();
        expect($release->runner->ran(['git', 'tag', '-s']))->toBeTrue();
    });

    it('asks under --yes when origin/main has unreleased changelog entries', function (bool $answer, int $exitCode): void {
        $release = new TagReleaseFixture;
        $release->console = new FakeConsole($answer);
        $release->commitCarries($release->sha, '1.6.1', "- Pending\n\n## [1.6.1] - 2026-12-15\n\n- A\n\n");

        expect($release->tag('1.6.1', true))->toBe($exitCode);
        expect($release->console->questions)->toBe(['Tag abc1234 chore: release 1.6.1 as v1.6.1?']);
        expect($release->said('--yes answers only when'))->toBeTrue();
        expect($release->said('--yes was given'))->toBeFalse();
        expect($release->runner->ran(['git', 'tag', '-s']))->toBe($answer);
        expect($release->runner->ran(['git', 'push']))->toBe($answer);

        if (! $answer) {
            expect($release->console->lines)->toContain(
                'Nothing was tagged; run composer release:tag 1.6.1 again on a terminal when you are ready.',
            );
        }
    })->with([
        'the answer is no' => [false, 1],
        'the answer is yes' => [true, 0],
    ]);

    it('never lets --yes past checks that have not passed', function (int $exitCode, string $output): void {
        $release = new TagReleaseFixture;
        $release->answer('gh api', $exitCode, $output);

        expect($release->tag('1.6.1', true))->toBe(1);
        expect($release->console->questions)->toBe([]);
        expect($release->said('--yes was given'))->toBeFalse();
        $release->expectNothingTagged();
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeFalse();
    })->with([
        'a check still running' => [0, '{"name":"PHP 8.3","status":"in_progress","conclusion":null}' . "\n"],
        'a failed check' => [0, '{"name":"Rector","status":"completed","conclusion":"failure"}' . "\n"],
        'no checks' => [0, ''],
        'a failed check-runs call' => [1, 'HTTP 502'],
    ]);

    it('stops with the terminal advice when unreleased entries are declined without --yes', function (): void {
        $release = new TagReleaseFixture;
        $release->console = new FakeConsole(false);
        $release->commitCarries($release->sha, '1.6.1', "- Pending\n\n## [1.6.1] - 2026-12-15\n\n- A\n\n");

        expect($release->tag())->toBe(1);
        $release->expectNothingTagged();
        expect($release->console->lines)->toContain(
            'Nothing was tagged; run composer release:tag 1.6.1 again on a terminal when you are ready.',
        );
        expect($release->said('-- --yes'))->toBeFalse();
    });

    it('asks under --yes when the changelog has no Unreleased heading', function (string $changelog): void {
        $release = new TagReleaseFixture;
        $release->console = new FakeConsole(false);
        $release->answer("git show {$release->sha}:CHANGELOG.md", 0, $changelog);

        expect($release->tag('1.6.1', true))->toBe(1);
        expect($release->console->questions)->toBe(['Tag abc1234 chore: release 1.6.1 as v1.6.1?']);
        $release->expectNothingTagged();
        expect($release->said('has no ## [Unreleased] heading'))->toBeTrue();
        expect($release->said('--yes answers only when'))->toBeTrue();
        expect($release->said('--yes was given'))->toBeFalse();
        expect($release->console->lines)->toContain(
            'Nothing was tagged; run composer release:tag 1.6.1 again on a terminal when you are ready.',
        );
    })->with([
        'an unbracketed heading' => ["# Changelog\n\n## Unreleased\n\n- Pending\n\n## [1.6.1] - 2026-12-15\n\n- A\n"],
        'a lowercase heading' => ["# Changelog\n\n## [unreleased]\n\n- Pending\n\n## [1.6.1] - 2026-12-15\n\n- A\n"],
        'an entry without a heading' => ["# Changelog\n\n- Pending\n\n## [1.6.1] - 2026-12-15\n\n- A\n"],
        'no heading and no entry' => ["# Changelog\n\n## [1.6.1] - 2026-12-15\n\n- A\n"],
    ]);

    it('warns without --yes when the changelog has no Unreleased heading and still tags on yes', function (): void {
        $release = new TagReleaseFixture;
        $release->answer("git show {$release->sha}:CHANGELOG.md", 0, "# Changelog\n\n## [1.6.1] - 2026-12-15\n\n- A\n");

        expect($release->tag())->toBe(0);
        expect($release->said('has no ## [Unreleased] heading'))->toBeTrue();
        expect($release->console->questions)->toBe(['Tag abc1234 chore: release 1.6.1 as v1.6.1?']);
        expect($release->runner->ran(['git', 'tag', '-s']))->toBeTrue();
    });

    it('resumes under --yes without asking or tagging', function (): void {
        $release = new TagReleaseFixture;
        $release->resumeAt($release->taggedSha);

        expect($release->tag('1.6.1', true))->toBe(0);
        expect($release->console->questions)->toBe([]);
        expect($release->said('--yes was given'))->toBeFalse();
        $release->expectNothingTagged();
    });

    it('shows a changelog date that differs from today and still tags on yes', function (): void {
        $release = new TagReleaseFixture;
        $release->commitCarries($release->sha, '1.6.1', "## [1.6.1] - 2026-12-14\n\n- A\n\n");

        expect($release->tag())->toBe(0);
        expect(
            array_filter(
                $release->console->lines,
                static fn (string $line): bool => str_contains($line, '2026-12-14')
                    && str_contains($line, '2026-12-15 (UTC)'),
            ),
        )->not->toBeEmpty();
        expect($release->runner->ran(['git', 'tag', '-s']))->toBeTrue();
    });

    it('warns about unreleased changelog entries on origin/main and still tags on yes', function (): void {
        $release = new TagReleaseFixture;
        $release->commitCarries($release->sha, '1.6.1', "- Pending\n\n## [1.6.1] - 2026-12-15\n\n- A\n\n");

        expect($release->tag())->toBe(0);
        expect(
            array_filter(
                $release->console->lines,
                static fn (string $line): bool => str_contains($line, '## [Unreleased]')
                    && str_contains($line, 'without being in its notes'),
            ),
        )->not->toBeEmpty();
        expect($release->runner->ran(['git', 'tag', '-s']))->toBeTrue();
    });

    it('resumes from a tag already on origin without tagging again', function (bool $annotated): void {
        $release = new TagReleaseFixture;
        $release->resumeAt($release->taggedSha, $annotated);

        expect($release->tag())->toBe(0);
        expect(
            array_filter(
                $release->runner->commands,
                static fn (array $command): bool => str_contains(implode(' ', $command), '/check-runs'),
            ),
        )->toBe([]);
        expect($release->console->questions)->toBe([]);
        $release->expectNothingTagged();
        expect($release->runner->ran(['git', 'rev-parse', 'origin/main']))->toBeFalse();
        expect($release->runner->ran(['git', 'show', $release->taggedSha . ':src/Client.php']))->toBeTrue();
        expect($release->runner->ran(['git', 'show', $release->taggedSha . ':CHANGELOG.md']))->toBeTrue();
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeTrue();
        expect($release->runner->ran(['gh', 'release', 'upload']))->toBeTrue();
        expect($release->said('v1.6.1 already exists on origin; resuming'))->toBeTrue();
    })->with([
        'an annotated tag' => [true],
        'a lightweight tag' => [false],
    ]);

    it('stops resuming when the tagged commit carries another version', function (): void {
        $release = new TagReleaseFixture;
        $release->resumeAt($release->taggedSha);
        $release->commitCarries($release->taggedSha, '1.6.0', "## [1.6.1] - 2026-12-15\n\n- A\n\n");

        expect($release->tag())->toBe(1);
        expect($release->runner->ran(['gh']))->toBeFalse();
    });

    it('does not treat a tag for 1.6.10 as a tag for 1.6.1', function (): void {
        $release = new TagReleaseFixture;
        $release->answer('git ls-remote', 0, "{$release->taggedSha}\trefs/tags/v1.6.10\n");

        expect($release->tag())->toBe(0);
        expect($release->runner->commands[1] ?? [])->toBe(
            ['git', 'ls-remote', 'origin', 'refs/tags/v1.6.1', 'refs/tags/v1.6.1^{}'],
        );
        expect($release->runner->ran(['git', 'rev-parse', 'origin/main']))->toBeTrue();
        expect($release->runner->ran(['git', 'tag', '-s', 'v1.6.1', $release->sha]))->toBeTrue();
    });

    it('pushes a local tag that already points at origin/main', function (): void {
        $release = new TagReleaseFixture;
        $release->answer('git rev-parse --verify', 0, "{$release->sha}\n");

        expect($release->tag())->toBe(0);
        expect($release->runner->ran(['git', 'tag']))->toBeFalse();
        expect($release->runner->ran(['git', 'push', 'origin', 'refs/tags/v1.6.1']))->toBeTrue();
    });

    it('stops when the local tag points at another commit', function (): void {
        $release = new TagReleaseFixture;
        $release->answer('git rev-parse --verify', 0, "{$release->taggedSha}\n");

        expect($release->tag())->toBe(1);
        $release->expectNothingTagged();
        expect($release->said($release->taggedSha))->toBeTrue();
    });

    it('stops before the release when the tag push fails', function (): void {
        $release = new TagReleaseFixture;
        $release->answer('git push', 1, 'denied');

        expect($release->tag())->toBe(1);
        expect($release->said('denied'))->toBeTrue();
        expect($release->runner->ran(['gh', 'release']))->toBeFalse();
    });

    it('reports a release that is already published', function (): void {
        $release = new TagReleaseFixture;
        $release->resumeAt($release->taggedSha);
        $release->answer($release->releases, 0, TagReleaseFixture::listed('v1.6.1', false));

        expect($release->tag())->toBe(0);
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($release->runner->ran(['gh', 'workflow']))->toBeFalse();
        expect($release->runner->ran(['gh', 'release', 'upload']))->toBeFalse();
        expect($release->said('already published'))->toBeTrue();
        expect($release->said('https://example.test/draft'))->toBeTrue();
        expect($release->said('Draft release ready'))->toBeFalse();
    });

    it('leaves a draft that already has the SBOM as it is', function (): void {
        $release = new TagReleaseFixture;
        $release->resumeAt($release->taggedSha);
        $release->answer(
            $release->releases,
            0,
            TagReleaseFixture::listed('v1.6.1', true, 'https://example.test/draft', [TagReleaseFixture::sbomAsset()]),
        );

        expect($release->tag())->toBe(0);
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($release->runner->ran(['gh', 'workflow']))->toBeFalse();
        expect($release->runner->ran(['gh', 'release', 'upload']))->toBeFalse();
        expect($release->console->lines)->toContain('Draft release ready: https://example.test/draft');
    });

    it('attaches the SBOM to a draft that lacks it', function (): void {
        $release = new TagReleaseFixture;
        $release->resumeAt($release->taggedSha);
        $release->answer(
            $release->releases,
            0,
            TagReleaseFixture::listed(
                'v1.6.1',
                true,
                'https://example.test/draft',
                [['name' => 'other.zip', 'state' => 'uploaded']],
            ),
        );

        expect($release->tag())->toBe(0);
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($release->runner->ran(['gh', 'workflow', 'run']))->toBeTrue();
        expect($release->runner->ran(['gh', 'release', 'upload']))->toBeTrue();
    });

    it('creates nothing when the releases cannot be listed', function (int $exitCode, string $output): void {
        $release = new TagReleaseFixture;
        $release->answer($release->releases, $exitCode, $output);

        expect($release->tag())->toBe(1);
        expect($release->runner->ran($release->listing))->toBeTrue();
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($release->runner->ran(['gh', 'workflow']))->toBeFalse();
    })->with([
        'a failed listing' => [1, 'HTTP 502'],
        'an unreadable line' => [0, "not json\n"],
        'a line without a tag' => [0, "{\"draft\": true}\n"],
    ]);

    it('stops on two releases for the tag and names both', function (): void {
        $release = new TagReleaseFixture;
        $release->resumeAt($release->taggedSha);
        $release->answer(
            $release->releases,
            0,
            TagReleaseFixture::listed('v1.6.1', true, 'https://example.test/one')
                . TagReleaseFixture::listed('v1.6.1', true, 'https://example.test/two'),
        );

        expect($release->tag())->toBe(1);
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($release->runner->ran(['gh', 'workflow']))->toBeFalse();
        expect($release->said('https://example.test/one'))->toBeTrue();
        expect($release->said('https://example.test/two'))->toBeTrue();
        expect($release->said('by hand'))->toBeTrue();
    });

    it('ignores the releases of other versions', function (): void {
        $release = new TagReleaseFixture;
        $others = TagReleaseFixture::listed('v1.6.10', true, 'https://example.test/ten') . TagReleaseFixture::listed(
            'v1.6.0',
            false,
            'https://example.test/six',
        );
        $release->answer($release->releases, 0, $others);

        expect($release->tag())->toBe(0);
        expect($release->commandsStartingWith('gh', 'release', 'create'))->toHaveCount(1);
        expect($release->runner->ran(['gh', 'release', 'upload']))->toBeTrue();
        expect($release->console->lines)->toContain('Draft release ready: ' . $release->draftUrl);
    });

    it('links the releases page when gh release create prints no release URL', function (): void {
        $release = new TagReleaseFixture;
        $release->answer('gh release create', 0);

        expect($release->tag())->toBe(0);
        expect($release->console->lines)->toContain(
            'Draft release ready: https://github.com/evansims/openfga-php/releases',
        );
    });

    it('takes the URL of this repository from the gh release create output', function (): void {
        $release = new TagReleaseFixture;
        $notice = "A new release of gh is available: https://github.com/cli/cli/releases/tag/v2.108.0\n";
        $release->answer('gh release create', 0, $notice . $release->draftUrl . "\n");

        expect($release->tag())->toBe(0);
        expect($release->console->lines)->toContain('Draft release ready: ' . $release->draftUrl);
        expect($release->said('cli/cli'))->toBeFalse();
    });

    it('stops on an SBOM asset that is not fully uploaded', function (): void {
        $release = new TagReleaseFixture;
        $release->resumeAt($release->taggedSha);
        $release->answer(
            $release->releases,
            0,
            TagReleaseFixture::listed('v1.6.1', true, 'https://example.test/draft', [TagReleaseFixture::sbomAsset('starter')]),
        );

        expect($release->tag())->toBe(1);
        expect($release->runner->ran(['gh', 'workflow']))->toBeFalse();
        expect($release->runner->ran(['gh', 'release', 'upload']))->toBeFalse();
        expect($release->said('by hand'))->toBeTrue();
    });

    it('tags and pushes nothing when a guard before the tag fails', function (string $step, int $exitCode, string $output): void {
        $release = new TagReleaseFixture;
        $release->answer($step, $exitCode, $output);

        expect($release->tag())->toBe(1);
        $release->expectNothingTagged();
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeFalse();
    })->with([
        'a failed check-runs call' => ['gh api', 1, 'HTTP 502'],
        'an unreadable check-runs line' => ['gh api', 0, "not json\n"],
        'a failed fetch' => ['git fetch origin', 1, 'Could not resolve host'],
    ]);

    it('pushes nothing when signing the tag fails', function (): void {
        $release = new TagReleaseFixture;
        $release->answer('git tag -s', 1, 'gpg failed to sign the data');

        expect($release->tag())->toBe(1);
        expect($release->runner->ran(['git', 'push']))->toBeFalse();
        expect($release->runner->ran(['gh', 'release', 'create']))->toBeFalse();
        expect($release->said('gpg failed to sign the data'))->toBeTrue();
    });

    it('stops when the SBOM cannot be built or downloaded', function (string $step, int $exitCode, string $output): void {
        $release = new TagReleaseFixture;
        $release->answer($step, $exitCode, $output);

        expect($release->tag())->toBe(1);
        expect($release->runner->ran(['gh', 'release', 'upload']))->toBeFalse();
        expect($release->runner->ran(['gh', 'release', 'delete']))->toBeFalse();
    })->with([
        'a dispatch without a run URL' => ['gh workflow run', 0, ''],
        'a failed run' => ['gh run watch', 1, 'failure'],
        'a download without the file' => ['gh run download', 0, ''],
    ]);

    it('tells how to find an SBOM build it cannot follow', function (): void {
        $release = new TagReleaseFixture;
        $release->answer('gh workflow run', 0);

        expect($release->tag())->toBe(1);
        expect($release->said('gh run list --repo evansims/openfga-php --workflow security-sbom.yml'))->toBeTrue();
        expect($release->said('starts another build'))->toBeTrue();
    });

    it('names a failed command without printing the release notes', function (): void {
        $release = new TagReleaseFixture;
        $release->answer('gh release create', 1, 'HTTP 422');

        expect($release->tag())->toBe(1);
        expect($release->console->lines)->toHaveCount(2);
        expect($release->console->lines[0] ?? '')->toBe('Pushed v1.6.1 to origin at abc1234.');
        expect($release->console->lines[1] ?? '')
            ->toStartWith('gh release create failed')
            ->toContain('HTTP 422');
        expect($release->console->lines[1] ?? '')->not->toContain('- A');
    });
});
