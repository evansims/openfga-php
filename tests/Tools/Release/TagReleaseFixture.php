<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Release;

use const JSON_THROW_ON_ERROR;

use Closure;
use JsonException;
use OpenFGA\Tests\Tools\TemporaryDirectories;
use OpenFGA\Tools\Release\TagRelease;

use function array_fill;
use function array_filter;
use function array_slice;
use function array_values;
use function count;
use function explode;
use function file_put_contents;
use function in_array;
use function json_encode;
use function str_contains;
use function str_repeat;

/**
 * A scripted run of composer release:tag for 1.6.1, where origin/main carries the release and every check has passed.
 *
 * Git and gh answer through a FakeCommandRunner from a script of answers keyed by command prefix, which a test can
 * change before it calls tag(). The console records what is printed and asked, and answers yes unless replaced.
 */
final class TagReleaseFixture
{
    public readonly string $artifacts;

    public readonly string $draftUrl;

    /**
     * @var list<string>
     */
    public readonly array $listing;

    public readonly FakePause $pause;

    public readonly string $releases;

    public readonly string $repository;

    public readonly string $root;

    public readonly FakeCommandRunner $runner;

    public readonly string $scratch;

    public readonly string $sha;

    public readonly string $taggedSha;

    public FakeConsole $console;

    private readonly string $tagObject;

    /**
     * @var array<string, list<array{exitCode: int, output: string, effect: (Closure(list<string>): mixed)|null}>>
     */
    private array $script = [];

    /**
     * @throws JsonException When a check run cannot be encoded
     */
    public function __construct()
    {
        $this->root = __DIR__;
        $this->scratch = TemporaryDirectories::create() . '/scratch';
        $this->sha = 'aaaaaaa1' . str_repeat('0', 32);
        $this->taggedSha = 'bbbbbbb2' . str_repeat('0', 32);
        $this->tagObject = 'ccccccc3' . str_repeat('0', 32);
        $this->repository = 'evansims/openfga-php';
        $this->artifacts = 'gh api repos/evansims/openfga-php/actions/runs/100/artifacts?name=sbom';
        $this->draftUrl = 'https://github.com/evansims/openfga-php/releases/tag/untagged-abc123';
        $this->releases = 'gh api --paginate repos/evansims/openfga-php/releases?per_page=100';
        $this->listing = [
            'gh',
            'api',
            '--paginate',
            'repos/evansims/openfga-php/releases?per_page=100',
            '--jq',
            '.[] | {tag_name, draft, html_url, assets: [.assets[] | {name, state}]}',
        ];
        $this->pause = new FakePause;
        $this->runner = new FakeCommandRunner;
        $this->console = new FakeConsole;

        $this->answer('git rev-parse origin/main', 0, "{$this->sha}\n");
        $this->answer(
            'gh api',
            0,
            self::checkRun('PHP 8.3', 'completed', 'success') . self::checkRun('Rector', 'completed', 'success'),
        );
        $this->answer('git log', 0, "abc1234 chore: release 1.6.1\n");
        $this->answer('git rev-parse --verify', 1);
        $this->answer($this->releases, 0);
        $this->answer('gh release create', 0, "{$this->draftUrl}\n");
        $this->answer('gh workflow run', 0, "https://github.com/evansims/openfga-php/actions/runs/123\n");
        $this->answer(
            'gh run download',
            0,
            '',
            fn (): int => (int) file_put_contents($this->scratch . '/sbom.cyclonedx.json', '{}'),
        );
        $this->commitCarries($this->sha, '1.6.1', "## [1.6.1] - 2026-12-15\n\n- A\n\n");
    }

    /**
     * The changelog of a commit, with the given section after an empty Unreleased section.
     *
     * @param  string $section The text after the Unreleased heading, such as "## [1.6.1] - 2026-12-15\n\n- A\n\n"
     * @return string The changelog
     */
    public static function changelog(string $section): string
    {
        return "# Changelog\n\n## [Unreleased]\n\n{$section}## [1.6.0] - 2025-07-07\n\n- B\n";
    }

    /**
     * One line of the check-runs listing.
     *
     * @param string  $name       The check name, such as 'PHP 8.3'
     * @param string  $status     The status, such as 'completed'
     * @param ?string $conclusion The conclusion, such as 'success', or null while it runs
     *
     * @throws JsonException When the check run cannot be encoded
     *
     * @return string The JSON line
     */
    public static function checkRun(string $name, string $status, ?string $conclusion): string
    {
        return json_encode(['name' => $name, 'status' => $status, 'conclusion' => $conclusion], JSON_THROW_ON_ERROR)
            . "\n";
    }

    /**
     * The client source of a commit, at the given version.
     *
     * @param  string $version The version constant, such as '1.6.1'
     * @return string The source of src/Client.php
     */
    public static function client(string $version): string
    {
        return "<?php\n\nfinal class Client\n{\n    public const string VERSION = '{$version}';\n}\n";
    }

    /**
     * One line of the releases listing.
     *
     * @param string                                   $tag    The tag, such as 'v1.6.1'
     * @param bool                                     $draft  Whether the release is a draft
     * @param string                                   $url    The release page
     * @param list<array{name: string, state: string}> $assets The assets attached to the release
     *
     * @throws JsonException When the release cannot be encoded
     *
     * @return string The JSON line
     */
    public static function listed(
        string $tag,
        bool $draft,
        string $url = 'https://example.test/draft',
        array $assets = [],
    ): string {
        return json_encode(
            ['tag_name' => $tag, 'draft' => $draft, 'html_url' => $url, 'assets' => $assets],
            JSON_THROW_ON_ERROR,
        ) . "\n";
    }

    /**
     * The SBOM asset of a release.
     *
     * @param  string                             $state The upload state, such as 'uploaded' or 'starter'
     * @return array{name: string, state: string} The asset
     */
    public static function sbomAsset(string $state = 'uploaded'): array
    {
        return ['name' => 'openfga-php-sbom.cyclonedx.json', 'state' => $state];
    }

    /**
     * Script the answer to every command that starts with the given prefix, replacing any answer before it.
     *
     * @param string                              $prefix   The leading arguments joined by spaces, such as 'gh api'
     * @param int                                 $exitCode The exit code to return
     * @param string                              $output   The output to return
     * @param (Closure(list<string>): mixed)|null $effect   Called with the command before the answer is returned
     */
    public function answer(string $prefix, int $exitCode, string $output = '', ?Closure $effect = null): void
    {
        $this->script[$prefix] = [['exitCode' => $exitCode, 'output' => $output, 'effect' => $effect]];
    }

    /**
     * List the commands run so far that start with the given arguments.
     *
     * @param  string             ...$prefix The leading arguments, such as 'gh', 'release', 'create'
     * @return list<list<string>> The matching commands
     */
    public function commandsStartingWith(string ...$prefix): array
    {
        return array_values(
            array_filter(
                $this->runner->commands,
                static fn (array $command): bool => array_slice($command, 0, count($prefix)) === array_values($prefix),
            ),
        );
    }

    /**
     * Script the client and changelog that a commit carries.
     *
     * @param string $sha     The commit
     * @param string $version The version constant of its client
     * @param string $section The text after the Unreleased heading of its changelog
     */
    public function commitCarries(string $sha, string $version, string $section): void
    {
        $this->answer("git show {$sha}:src/Client.php", 0, self::client($version));
        $this->answer("git show {$sha}:CHANGELOG.md", 0, self::changelog($section));
    }

    /**
     * Script an empty listing before the answer already scripted for the commands that start with the given prefix.
     *
     * @param string $prefix The leading arguments joined by spaces, such as 'gh run list'
     */
    public function emptyFirst(string $prefix): void
    {
        $this->script[$prefix] = [
            ['exitCode' => 0, 'output' => '', 'effect' => null],
            ...$this->script[$prefix] ?? [],
        ];
    }

    /**
     * Check that no tag was created or pushed.
     */
    public function expectNothingTagged(): void
    {
        expect($this->runner->ran(['git', 'tag']))->toBeFalse();
        expect($this->runner->ran(['git', 'push']))->toBeFalse();
    }

    /**
     * Script failures of the commands that start with the given prefix, before the answer already scripted for them.
     *
     * @param string $prefix The leading arguments joined by spaces, such as 'gh run watch'
     * @param int    $times  How many times the command fails first
     * @param string $output The output of each failure
     */
    public function failsFirst(string $prefix, int $times, string $output): void
    {
        $this->script[$prefix] = [
            ...array_fill(0, $times, ['exitCode' => 1, 'output' => $output, 'effect' => null]),
            ...$this->script[$prefix] ?? [['exitCode' => 0, 'output' => '', 'effect' => null]],
        ];
    }

    /**
     * Script a v1.6.1 tag that is already on origin, at a commit that carries the release.
     *
     * @param string $sha       The commit the tag points at
     * @param bool   $annotated Whether the tag is annotated, so origin lists the tag object and the peeled commit
     */
    public function resumeAt(string $sha, bool $annotated = true): void
    {
        $peeled = "{$sha}\trefs/tags/v1.6.1^{}\n";
        $this->answer(
            'git ls-remote',
            0,
            $annotated ? "{$this->tagObject}\trefs/tags/v1.6.1\n{$peeled}" : "{$sha}\trefs/tags/v1.6.1\n",
        );
        $this->commitCarries($sha, '1.6.1', "## [1.6.1] - 2026-12-15\n\n- A\n\n");
    }

    /**
     * Script a draft without assets for v1.6.1, whose tag is on origin at the tagged commit, and the given SBOM runs.
     *
     * @param string $runs The run listing, made of sbomRun() lines
     *
     * @throws JsonException When the release cannot be encoded
     */
    public function resumeWithRuns(string $runs): void
    {
        $this->resumeAt($this->taggedSha);
        $this->answer($this->releases, 0, self::listed('v1.6.1', true));
        $this->answer('gh run list', 0, $runs);
        $this->answer($this->artifacts, 0, "sbom\n");
    }

    /**
     * Tell whether any printed line contains the given text.
     *
     * @param string $text The text to look for
     */
    public function said(string $text): bool
    {
        return [] !== array_filter($this->console->lines, static fn (string $line): bool => str_contains($line, $text));
    }

    /**
     * One line of the SBOM run listing, for v1.6.1 at the tagged commit unless told otherwise.
     *
     * @param int     $id         The run ID
     * @param string  $status     The status, such as 'completed'
     * @param string  $conclusion The conclusion, empty while the run is going
     * @param string  $tag        The ref the run was started on
     * @param ?string $commit     The commit the run built, or null for the tagged one
     * @param string  $event      What started the run
     *
     * @throws JsonException When the run cannot be encoded
     *
     * @return string The JSON line
     */
    public function sbomRun(
        int $id,
        string $status = 'completed',
        string $conclusion = 'success',
        string $tag = 'v1.6.1',
        ?string $commit = null,
        string $event = 'workflow_dispatch',
    ): string {
        return json_encode(
            [
                'conclusion' => $conclusion,
                'databaseId' => $id,
                'event' => $event,
                'headBranch' => $tag,
                'headSha' => $commit ?? $this->taggedSha,
                'status' => $status,
            ],
            JSON_THROW_ON_ERROR,
        ) . "\n";
    }

    /**
     * Run composer release:tag with the scripted answers, then check that no command forced or deleted anything.
     *
     * @param  string $version   The version to tag, such as '1.6.1'
     * @param  bool   $assumeYes Whether --yes was given
     * @return int    The exit code
     */
    public function tag(string $version = '1.6.1', bool $assumeYes = false): int
    {
        foreach ($this->script as $prefix => $answers) {
            foreach ($answers as $answer) {
                $this->runner->on(explode(' ', $prefix), $answer['exitCode'], $answer['output'], $answer['effect']);
            }
        }

        $exitCode = (new TagRelease(
            $this->runner,
            $this->console,
            $this->pause,
            $this->root,
            '2026-12-15',
            $this->scratch,
        ))->run($version, $assumeYes);

        foreach ($this->runner->commands as $command) {
            foreach (['--force', '-f', '-d', 'delete', '--clobber'] as $forbidden) {
                expect(in_array($forbidden, $command, true))->toBeFalse();
            }
        }

        return $exitCode;
    }
}
