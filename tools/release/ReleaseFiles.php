<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Release;

use RuntimeException;

use function array_slice;
use function count;
use function in_array;
use function preg_replace_callback;
use function rtrim;
use function strlen;

/**
 * Pure text operations behind the release tool.
 *
 * Reads and rewrites the changelog and the client's version constant, and
 * summarises check runs, without touching the filesystem or running any
 * command. Headings are matched by exact comparison of the bracketed version,
 * so 1.6.1 never matches a 1.6.10 heading.
 */
final class ReleaseFiles
{
    private const string HEADING_PREFIX = '## [';

    private const array PASSING_CONCLUSIONS = ['success', 'skipped', 'neutral'];

    private const string SEMVER_PATTERN = '/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)(?:-((?:0|[1-9]\d*|\d*[a-zA-Z-][0-9a-zA-Z-]*)(?:\.(?:0|[1-9]\d*|\d*[a-zA-Z-][0-9a-zA-Z-]*))*))?(?:\+([0-9a-zA-Z-]+(?:\.[0-9a-zA-Z-]+)*))?$/D';

    private const string UNRELEASED = 'Unreleased';

    private const string VERSION_PATTERN = "/^(\\s*public const string VERSION = ')([^']*)(';)/m";

    /**
     * Summarise check runs into the pending and failed names.
     *
     * A run is pending while its status is anything but completed, and failed
     * when it completed with a conclusion other than success, skipped or neutral.
     *
     * @param  list<array{name: string, status: string, conclusion: ?string}> $checkRuns The check runs on a commit
     * @return array{total: int, pending: list<string>, failed: list<string>}
     */
    public static function checkVerdict(array $checkRuns): array
    {
        $pending = [];
        $failed = [];

        foreach ($checkRuns as $checkRun) {
            if ('completed' !== $checkRun['status']) {
                $pending[] = $checkRun['name'];
            } elseif (! in_array($checkRun['conclusion'], self::PASSING_CONCLUSIONS, true)) {
                $failed[] = $checkRun['name'];
            }
        }

        return ['total' => count($checkRuns), 'pending' => $pending, 'failed' => $failed];
    }

    /**
     * Tell whether a version carries a pre-release part, such as 1.7.0-rc.1.
     *
     * Build metadata alone (1.7.0+build.1) does not make a pre-release.
     *
     * @param string $version The version without a v prefix
     */
    public static function isPrerelease(string $version): bool
    {
        return str_contains(explode('+', $version, 2)[0], '-');
    }

    /**
     * Tell whether a version follows SemVer 2.0 exactly, with no v prefix.
     *
     * @param string $version The candidate version, for example 1.6.1 or 1.7.0-rc.1
     *
     * @see https://semver.org/
     */
    public static function isValidVersion(string $version): bool
    {
        return 1 === preg_match(self::SEMVER_PATTERN, $version);
    }

    /**
     * Return the date and notes of the released version's changelog section.
     *
     * The section is the one headed `## [<version>] - <date>`; it ends at the
     * next line starting `## [` or at the end of the changelog.
     *
     * @param  string                                  $changelog The changelog text
     * @param  string                                  $version   The released version, for example 1.6.0
     * @return array{date: string, notes: string}|null The date and trimmed notes, or null without such a section
     */
    public static function releaseNotes(string $changelog, string $version): ?array
    {
        $lines = explode("\n", $changelog);
        $index = self::headingIndex($lines, $version);

        if (null === $index) {
            return null;
        }

        $rest = substr($lines[$index], strlen(self::HEADING_PREFIX . $version . ']'));

        if (! str_starts_with($rest, ' - ')) {
            return null;
        }

        return ['date' => trim(substr($rest, 3)), 'notes' => self::sectionBody($lines, $index)];
    }

    /**
     * Release the Unreleased section as the given version.
     *
     * Renames the `## [Unreleased]` heading to `## [<version>] - <date>` and
     * puts a new empty `## [Unreleased]` section above it.
     *
     * @param string $changelog The changelog text
     * @param string $version   The version being released, for example 1.6.1
     * @param string $date      The release date, for example 2026-12-15
     *
     * @throws RuntimeException When Unreleased is absent or empty, or the version already has a heading
     *
     * @return string The updated changelog
     */
    public static function releaseUnreleased(string $changelog, string $version, string $date): string
    {
        $lines = explode("\n", $changelog);
        $index = self::headingIndex($lines, self::UNRELEASED);

        if (null === $index) {
            throw new RuntimeException('CHANGELOG.md has no ## [Unreleased] section; add one with the changes.');
        }

        if ('' === self::sectionBody($lines, $index)) {
            throw new RuntimeException('The ## [Unreleased] section of CHANGELOG.md is empty; add the changes first.');
        }

        if (null !== self::headingIndex($lines, $version)) {
            throw new RuntimeException("CHANGELOG.md already has a ## [{$version}] section; choose a new version.");
        }

        $heading = self::HEADING_PREFIX . $version . '] - ' . $date;
        $lines[$index] = self::HEADING_PREFIX . self::UNRELEASED . "]\n\n" . $heading;

        return implode("\n", $lines);
    }

    /**
     * Return the notes in the Unreleased section of the changelog.
     *
     * @param  string      $changelog The changelog text
     * @return string|null The trimmed notes, an empty string when the section is empty, or null without the heading
     */
    public static function unreleasedNotes(string $changelog): ?string
    {
        $lines = explode("\n", $changelog);
        $index = self::headingIndex($lines, self::UNRELEASED);

        if (null === $index) {
            return null;
        }

        return self::sectionBody($lines, $index);
    }

    /**
     * Read the value of the client's `public const string VERSION` constant.
     *
     * @param  string      $clientSource The source of src/Client.php
     * @return string|null The version, or null when the constant is absent
     */
    public static function versionConstant(string $clientSource): ?string
    {
        if (1 !== preg_match(self::VERSION_PATTERN, $clientSource, $matches)) {
            return null;
        }

        return $matches[2];
    }

    /**
     * Point the relative links in release notes at a fixed revision of the repository.
     *
     * Release notes keep links such as [Retries](docs/Features/Retries.md), which work in
     * CHANGELOG.md and in a GitHub release but break in a pull request body. Links with a
     * scheme, a leading slash or only an anchor, and images, are left as they are.
     *
     * @param  string $notes The release notes
     * @param  string $base  The URL to put in front, for example https://github.com/owner/repo/blob/<commit>
     * @return string The notes with every relative link made absolute
     */
    public static function withAbsoluteLinks(string $notes, string $base): string
    {
        return preg_replace_callback(
            '~(?<!!)(\[[^\]]*\])\((?![a-z][a-z0-9+.-]*:|/|#)(?:\./)?([^)\s]+)((?:\s+"[^"]*")?)\)~i',
            /** @param array{0: string, 1: string, 2: string, 3: string} $match */
            static function (array $match) use ($base): string {
                [, $label, $path, $title] = $match;

                return $label . '(' . rtrim($base, '/') . '/' . $path . $title . ')';
            },
            $notes,
        ) ?? $notes;
    }

    /**
     * Set the client's `public const string VERSION` constant to a new version.
     *
     * @param string $clientSource The source of src/Client.php
     * @param string $version      The new version, for example 1.6.1
     *
     * @throws RuntimeException When the source has no version constant
     *
     * @return string The updated source
     */
    public static function withVersionConstant(string $clientSource, string $version): string
    {
        $updated = preg_replace_callback(
            self::VERSION_PATTERN,
            /** @param array{0: string, 1: string, 2: string, 3: string} $matches */
            static function (array $matches) use ($version): string {
                [, $before, , $after] = $matches;

                return $before . $version . $after;
            },
            $clientSource,
            1,
            $count,
        );

        if (null === $updated || 1 !== $count) {
            throw new RuntimeException('src/Client.php has no public const string VERSION constant to update.');
        }

        return $updated;
    }

    /**
     * Find the line of the heading whose bracketed text is exactly the given label.
     *
     * @param  list<string> $lines The changelog lines
     * @param  string       $label The bracketed text, for example Unreleased or 1.6.0
     * @return int|null     The line index, or null when no heading matches
     */
    private static function headingIndex(array $lines, string $label): ?int
    {
        $start = strlen(self::HEADING_PREFIX);

        foreach ($lines as $index => $line) {
            if (! str_starts_with($line, self::HEADING_PREFIX)) {
                continue;
            }

            $close = strpos($line, ']', $start);

            if (false !== $close && substr($line, $start, $close - $start) === $label) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Return the trimmed text between a heading and the next `## [` heading or the end.
     *
     * @param list<string> $lines   The changelog lines
     * @param int          $heading The line index of the section's heading
     */
    private static function sectionBody(array $lines, int $heading): string
    {
        $body = [];

        foreach (array_slice($lines, $heading + 1) as $line) {
            if (str_starts_with($line, self::HEADING_PREFIX)) {
                break;
            }

            $body[] = $line;
        }

        return trim(implode("\n", $body));
    }
}
