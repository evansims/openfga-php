<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use OpenFGA\Tools\Release\ReleaseFiles;
use RuntimeException;

require_once __DIR__ . '/../../../tools/release/load.php';

const RELEASE_FILES_CHANGELOG = "# Changelog\n\n## [Unreleased]\n\n### Fixed\n\n- A, see [Unreleased] notes\n\n"
    . "## [1.6.10] - 2026-01-01\n\n- Ten\n\n## [1.6.0] - 2025-07-07\n\n- B\n\n## [1.4.0] - June 14, 2025\n\n- Old\n";

const CHANGELOG_WITH_EMPTY_UNRELEASED = "# Changelog\n\n## [Unreleased]\n\n## [1.6.0] - 2025-07-07\n\n- B\n";

const CHANGELOG_WITHOUT_UNRELEASED = "# Changelog\n\n## [1.6.0] - 2025-07-07\n";

describe('ReleaseFiles', function (): void {
    it('accepts SemVer versions and rejects anything else', function (): void {
        foreach (['1.6.1', '1.7.0-rc.1', '1.2.3+build.5'] as $version) {
            expect(ReleaseFiles::isValidVersion($version))->toBeTrue();
        }

        foreach (['v1.6.1', '1.6', '01.2.3', '1.6.1 ', "1.6.1\n", '1.6.1; rm -rf x', ''] as $version) {
            expect(ReleaseFiles::isValidVersion($version))->toBeFalse();
        }
    });

    it('recognises a pre-release only by its pre-release part', function (): void {
        expect(ReleaseFiles::isPrerelease('1.7.0-rc.1'))->toBeTrue();
        expect(ReleaseFiles::isPrerelease('1.7.0'))->toBeFalse();
        expect(ReleaseFiles::isPrerelease('1.7.0+build.1'))->toBeFalse();
    });

    it('reads the version constant from the client source', function (): void {
        expect(ReleaseFiles::versionConstant("x\n    public const string VERSION = '1.6.0';\ny"))->toBe('1.6.0');
        expect(ReleaseFiles::versionConstant('nothing'))->toBeNull();
    });

    it('replaces the version constant and refuses a source without one', function (): void {
        expect(ReleaseFiles::withVersionConstant("a\n    public const string VERSION = '1.6.0';\nb", '1.6.1'))
            ->toBe("a\n    public const string VERSION = '1.6.1';\nb");

        expect(fn (): string => ReleaseFiles::withVersionConstant('nothing', '1.6.1'))->toThrow(RuntimeException::class);
    });

    it('returns the unreleased notes, an empty string when empty and null when absent', function (): void {
        expect(ReleaseFiles::unreleasedNotes(RELEASE_FILES_CHANGELOG))
            ->toBe("### Fixed\n\n- A, see [Unreleased] notes");
        expect(ReleaseFiles::unreleasedNotes(CHANGELOG_WITH_EMPTY_UNRELEASED))->toBe('');
        expect(ReleaseFiles::unreleasedNotes(CHANGELOG_WITHOUT_UNRELEASED))->toBeNull();
    });

    it('moves the unreleased notes under a dated version heading', function (): void {
        expect(ReleaseFiles::releaseUnreleased(RELEASE_FILES_CHANGELOG, '1.6.1', '2026-12-15'))
            ->toBe("# Changelog\n\n## [Unreleased]\n\n## [1.6.1] - 2026-12-15\n\n### Fixed\n\n- A, see [Unreleased] notes\n\n## [1.6.10] - 2026-01-01\n\n- Ten\n\n## [1.6.0] - 2025-07-07\n\n- B\n\n## [1.4.0] - June 14, 2025\n\n- Old\n");
    });

    it('refuses to release an empty, absent or already released section', function (): void {
        expect(fn (): string => ReleaseFiles::releaseUnreleased(CHANGELOG_WITH_EMPTY_UNRELEASED, '1.6.1', '2026-12-15'))->toThrow(
            RuntimeException::class,
        );
        expect(fn (): string => ReleaseFiles::releaseUnreleased(CHANGELOG_WITHOUT_UNRELEASED, '1.6.1', '2026-12-15'))->toThrow(
            RuntimeException::class,
        );
        expect(fn (): string => ReleaseFiles::releaseUnreleased(RELEASE_FILES_CHANGELOG, '1.6.0', '2026-12-15'))
            ->toThrow(RuntimeException::class);
    });

    it('returns the date and notes of an exactly matching version section', function (): void {
        expect(ReleaseFiles::releaseNotes(RELEASE_FILES_CHANGELOG, '1.6.10'))
            ->toBe(['date' => '2026-01-01', 'notes' => '- Ten']);
        expect(ReleaseFiles::releaseNotes(RELEASE_FILES_CHANGELOG, '1.6.0'))
            ->toBe(['date' => '2025-07-07', 'notes' => '- B']);
        expect(ReleaseFiles::releaseNotes(RELEASE_FILES_CHANGELOG, '1.4.0'))
            ->toBe(['date' => 'June 14, 2025', 'notes' => '- Old']);
    });

    it('returns no release notes for a version without its own heading', function (): void {
        foreach (['1.6.1', '1.6', '1.6.', '1x6x0'] as $version) {
            expect(ReleaseFiles::releaseNotes(RELEASE_FILES_CHANGELOG, $version))->toBeNull();
        }
    });

    it('returns no release notes for a version heading without a date', function (): void {
        expect(ReleaseFiles::releaseNotes("# Changelog\n\n## [1.6.0]\n\n- B\n", '1.6.0'))->toBeNull();
    });

    it('reports no checks for an empty check-run list', function (): void {
        expect(ReleaseFiles::checkVerdict([]))->toBe(['total' => 0, 'pending' => [], 'failed' => []]);
    });

    it('accepts successful, skipped and neutral check runs', function (): void {
        $runs = [
            ['name' => 'Tests', 'status' => 'completed', 'conclusion' => 'success'],
            ['name' => 'Docs', 'status' => 'completed', 'conclusion' => 'skipped'],
            ['name' => 'Notice', 'status' => 'completed', 'conclusion' => 'neutral'],
        ];

        expect(ReleaseFiles::checkVerdict($runs))->toBe(['total' => 3, 'pending' => [], 'failed' => []]);
    });

    it('names the pending and failed check runs', function (): void {
        $runs = [
            ['name' => 'PHP 8.3', 'status' => 'in_progress', 'conclusion' => null],
            ['name' => 'Psalm', 'status' => 'queued', 'conclusion' => null],
            ['name' => 'Rector', 'status' => 'completed', 'conclusion' => 'failure'],
            ['name' => 'Coverage', 'status' => 'completed', 'conclusion' => 'cancelled'],
            ['name' => 'PHPStan', 'status' => 'completed', 'conclusion' => 'success'],
        ];

        expect(ReleaseFiles::checkVerdict($runs))
            ->toBe(['total' => 5, 'pending' => ['PHP 8.3', 'Psalm'], 'failed' => ['Rector', 'Coverage']]);
    });

    it('treats every other completed conclusion as failed', function (): void {
        foreach (['timed_out', 'action_required', 'stale', 'startup_failure'] as $conclusion) {
            $runs = [['name' => 'Build', 'status' => 'completed', 'conclusion' => $conclusion]];

            expect(ReleaseFiles::checkVerdict($runs))->toBe(['total' => 1, 'pending' => [], 'failed' => ['Build']]);
        }
    });

    it('points relative links in release notes at a fixed revision', function (): void {
        $base = 'https://github.com/evansims/openfga-php/blob/0123456789abcdef0123456789abcdef01234567';
        $notes = "- See [Retries](docs/Features/Retries.md) and [setup](docs/Getting%20Started/Installation.md#retries).\n"
            . "- Also [here](./docs/README.md) and [titled](docs/Results.md \"Results\").\n"
            . "- Keep [the site](https://openfga.dev/docs), [an anchor](#fixed), [a root path](/evansims), [mail](mailto:a@b.c).\n"
            . "- Keep ![a diagram](docs/flow.png).\n";

        expect(ReleaseFiles::withAbsoluteLinks($notes, $base))->toBe(
            "- See [Retries]({$base}/docs/Features/Retries.md) and [setup]({$base}/docs/Getting%20Started/Installation.md#retries).\n"
            . "- Also [here]({$base}/docs/README.md) and [titled]({$base}/docs/Results.md \"Results\").\n"
            . "- Keep [the site](https://openfga.dev/docs), [an anchor](#fixed), [a root path](/evansims), [mail](mailto:a@b.c).\n"
            . "- Keep ![a diagram](docs/flow.png).\n",
        );
    });
});
