<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Release;

use RuntimeException;

use function file_get_contents;
use function file_put_contents;
use function implode;
use function is_file;
use function preg_match;
use function preg_split;
use function trim;

/**
 * Prepares a release as a pull request against main.
 *
 * Checks that the docs dependencies are installed, that main is clean and
 * level with origin/main, that neither the tag nor the release branch exists
 * and that gh can reach the repository, then moves the Unreleased changelog
 * notes under the new version, sets the client's version constant,
 * regenerates the API reference and llms.txt, commits it all on a
 * release/<version> branch, pushes it and opens a pull request. Nothing is
 * changed until every check has passed.
 */
final readonly class PrepareRelease
{
    public const string REPOSITORY = 'evansims/openfga-php';

    private const string ANY_OUTPUT = '/^/';

    private const string API_REFERENCE = 'docs/API';

    private const string CHANGELOG = 'CHANGELOG.md';

    private const string CLIENT = 'src/Client.php';

    private const string DOCS_AUTOLOADER = 'tools/docs/vendor/autoload.php';

    private const array GENERATORS = ['tools/docs/generate.php', 'tools/llms-generator.php'];

    private const string LLMS = 'llms.txt';

    private const string NO_OUTPUT = '/^$/D';

    /**
     * @param CommandRunner $runner      Runs the git and gh commands and the documentation generators
     * @param Console       $console     Receives progress and the reason for any stop
     * @param string        $projectRoot The repository root, where every command runs
     * @param string        $today       The release date in UTC, for example 2026-12-15
     */
    public function __construct(
        private CommandRunner $runner,
        private Console $console,
        private string $projectRoot,
        private string $today,
    ) {
    }

    /**
     * Prepare the release pull request for a version.
     *
     * @param  string $version The version without a v prefix, for example 1.6.1
     * @return int    0 when the pull request is open, 1 on any stop
     */
    public function run(string $version): int
    {
        if (! ReleaseFiles::isValidVersion($version)) {
            return $this->stop("{$version} is not a valid version; use SemVer without a v prefix, for example 1.6.1.");
        }

        if (! is_file($this->projectRoot . '/' . self::DOCS_AUTOLOADER)) {
            return $this->stop('composer release needs the docs dependencies, which the API reference generator loads. '
                . 'Run: composer install --working-dir=tools/docs');
        }

        $problem = $this->repositoryProblem($version);

        if (null !== $problem) {
            return $this->stop($problem);
        }

        $changelog = $this->read(self::CHANGELOG);
        $client = $this->read(self::CLIENT);

        if (null === $changelog || null === $client) {
            return $this->stop('Could not read ' . self::CHANGELOG . ' and ' . self::CLIENT . " in {$this->projectRoot}.");
        }

        $notes = ReleaseFiles::unreleasedNotes($changelog);

        if (null === $notes || '' === $notes) {
            return $this->stop('The ## [Unreleased] section of CHANGELOG.md is missing or empty; add the changes first.');
        }

        try {
            $releasedChangelog = ReleaseFiles::releaseUnreleased($changelog, $version, $this->today);
            $releasedClient = ReleaseFiles::withVersionConstant($client, $version);
        } catch (RuntimeException $exception) {
            return $this->stop($exception->getMessage());
        }

        $reach = ['gh', 'api', 'repos/' . self::REPOSITORY, '--jq', '.full_name'];
        $reached = $this->command($reach);

        if (! $reached->succeeded()) {
            return $this->stop('gh cannot reach ' . self::REPOSITORY . '; ' . $reached->failure($reach)
                . ". Check gh auth status, then run composer release {$version} again.");
        }

        $branch = 'release/' . $version;
        $title = 'chore: release ' . $version;

        if (null === $this->onBranch(['git', 'switch', '-c', $branch], $branch)) {
            return 1;
        }

        if (! $this->write(self::CHANGELOG, $releasedChangelog) || ! $this->write(self::CLIENT, $releasedClient)) {
            return $this->stop("Could not write the release files; the branch {$branch} was left as it is.");
        }

        if (null === $this->onBranch(['git', 'add', '--', self::CHANGELOG, self::CLIENT], $branch)
            || ! $this->regenerateReference($branch)
            || null === $this->onBranch(['git', 'commit', '-m', $title], $branch)) {
            return 1;
        }

        $head = $this->onBranch(['git', 'rev-parse', 'HEAD'], $branch);

        if (null === $head) {
            return 1;
        }

        $commit = trim($head->output);

        if (1 !== preg_match('/^[0-9a-f]{40}$/', $commit)) {
            return $this->stop("git rev-parse HEAD did not print a commit; the branch {$branch} was left as it is.");
        }

        if (null === $this->onBranch(['git', 'push', '-u', 'origin', $branch], $branch)) {
            return 1;
        }

        $body = ReleaseFiles::withAbsoluteLinks($notes, 'https://github.com/' . self::REPOSITORY . '/blob/' . $commit);

        $pullRequest = $this->onBranch(
            ['gh', 'pr', 'create', '--repo', self::REPOSITORY, '--base', 'main', '--head', $branch, '--title', $title, '--body', $body],
            $branch,
        );

        if (null === $pullRequest) {
            return 1;
        }

        $this->print($pullRequest->output);
        $this->console->line("Merge the pull request, then run: composer release:tag {$version}");

        return 0;
    }

    /**
     * Run a command in the project root.
     *
     * @param list<string> $command The command to run
     */
    private function command(array $command): CommandResult
    {
        return $this->runner->run($command, $this->projectRoot);
    }

    /**
     * Run a read-only command and check its trimmed output against a pattern.
     *
     * @param  list<string>     $command The command to run
     * @param  non-empty-string $pattern The pattern the trimmed output must match
     * @param  string           $problem What is wrong when the output does not match
     * @return string|null      The problem, or null when the command succeeded and its output matches
     */
    private function expect(array $command, string $pattern, string $problem): ?string
    {
        $result = $this->command($command);

        if (! $result->succeeded()) {
            return $result->failure($command);
        }

        return 1 === preg_match($pattern, trim($result->output)) ? null : $problem;
    }

    /**
     * Tell whether the release branch already exists locally.
     *
     * @param  string      $branch The release branch, for example release/1.6.1
     * @return string|null The problem, or null when the branch does not exist
     */
    private function localBranchProblem(string $branch): ?string
    {
        $exists = $this->command(['git', 'rev-parse', '--verify', '--quiet', 'refs/heads/' . $branch])->succeeded();

        return $exists ? "The branch {$branch} already exists locally; remove it or choose a new version." : null;
    }

    /**
     * Run a command after the release branch exists, reporting a failure.
     *
     * @param  list<string>       $command The command to run
     * @param  string             $branch  The release branch, named when the command fails
     * @return CommandResult|null The result, or null when the command failed
     */
    private function onBranch(array $command, string $branch): ?CommandResult
    {
        $result = $this->command($command);

        if ($result->succeeded()) {
            return $result;
        }

        $this->console->line($result->failure($command) . "; the branch {$branch} was left as it is.");

        return null;
    }

    /**
     * Print a command's output when it has any.
     *
     * @param string $output The output
     */
    private function print(string $output): void
    {
        if ('' !== trim($output)) {
            $this->console->line(trim($output));
        }
    }

    /**
     * Read a file under the project root.
     *
     * @param  string      $path The path relative to the project root
     * @return string|null The contents, or null when the file cannot be read
     */
    private function read(string $path): ?string
    {
        $file = $this->projectRoot . '/' . $path;

        if (! is_file($file)) {
            return null;
        }

        $contents = file_get_contents($file);

        return false === $contents ? null : $contents;
    }

    /**
     * Regenerate the API reference and llms.txt from the release files, and stage what changed.
     *
     * The release files must be staged already: whatever still differs from the
     * index afterwards is then a path the generators had no reason to touch,
     * the release files included.
     *
     * @param  string $branch The release branch, named when a step fails
     * @return bool   True when both are regenerated and staged and nothing else changed
     */
    private function regenerateReference(string $branch): bool
    {
        foreach (self::GENERATORS as $generator) {
            if (null === $this->onBranch([PHP_BINARY, $generator], $branch)) {
                return false;
            }
        }

        if (null === $this->onBranch(['git', 'add', '--', self::API_REFERENCE, self::LLMS], $branch)) {
            return false;
        }

        $changed = $this->onBranch(['git', 'ls-files', '--modified', '--others', '--exclude-standard'], $branch);

        if (null === $changed) {
            return false;
        }

        $paths = preg_split('/\R/', trim($changed->output), -1, PREG_SPLIT_NO_EMPTY);

        if ([] === $paths) {
            return true;
        }

        $this->console->line('The documentation generators changed files outside ' . self::API_REFERENCE . '/ and '
            . self::LLMS . ': ' . implode(', ', false === $paths ? [] : $paths)
            . "; the branch {$branch} was left as it is.");

        return false;
    }

    /**
     * Tell what stops the release in the repository, checking in order.
     *
     * @param  string      $version The version being released
     * @return string|null The first problem found, or null when the release can go ahead
     */
    private function repositoryProblem(string $version): ?string
    {
        $tag = 'v' . $version;
        $branch = 'release/' . $version;

        return $this->expect(
            ['git', 'status', '--porcelain'],
            self::NO_OUTPUT,
            'The working tree has uncommitted changes; commit or stash them first.',
        ) ?? $this->expect(
            ['git', 'rev-parse', '--abbrev-ref', 'HEAD'],
            '/^main$/D',
            'Releases are prepared from main; switch to main first.',
        ) ?? $this->expect(
            ['git', 'fetch', 'origin'],
            self::ANY_OUTPUT,
            'Could not fetch origin.',
        ) ?? $this->expect(
            ['git', 'rev-list', '--left-right', '--count', 'origin/main...HEAD'],
            '/^0\s+0$/D',
            'main is not level with origin/main; pull to catch up, and move any local commits to a branch.',
        ) ?? $this->expect(
            ['git', 'tag', '--list', $tag],
            self::NO_OUTPUT,
            "The tag {$tag} already exists locally; choose a new version.",
        ) ?? $this->expect(
            ['git', 'ls-remote', '--tags', 'origin', 'refs/tags/' . $tag],
            self::NO_OUTPUT,
            "The tag {$tag} already exists on origin; choose a new version.",
        ) ?? $this->localBranchProblem($branch) ?? $this->expect(
            ['git', 'ls-remote', '--heads', 'origin', $branch],
            self::NO_OUTPUT,
            "The branch {$branch} already exists on origin; remove it or choose a new version.",
        );
    }

    /**
     * Print why the release stopped.
     *
     * @param  string $reason What is wrong and how to fix it
     * @return int    The exit code 1
     */
    private function stop(string $reason): int
    {
        $this->console->line($reason);

        return 1;
    }

    /**
     * Write a file under the project root.
     *
     * @param  string $path     The path relative to the project root
     * @param  string $contents The new contents
     * @return bool   True when the whole file was written
     */
    private function write(string $path, string $contents): bool
    {
        return false !== file_put_contents($this->projectRoot . '/' . $path, $contents);
    }
}
