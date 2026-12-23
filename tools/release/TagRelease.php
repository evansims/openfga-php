<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Release;

use Closure;

use function count;
use function explode;
use function implode;
use function is_array;
use function is_bool;
use function is_dir;
use function is_file;
use function is_int;
use function is_string;
use function json_decode;
use function mkdir;
use function preg_match;
use function rename;
use function trim;
use function usort;

/**
 * Tags origin/main for a release and drafts the GitHub release with the SBOM attached.
 *
 * Run it after the release pull request is merged. A new tag goes on
 * origin/main only when that commit carries the version and its changelog
 * notes, every check on it has passed and a person confirms or --yes answers
 * for them. When the tag is already on origin the run resumes: it checks the
 * tagged commit, then finishes the draft and the SBOM without tagging again,
 * taking up an SBOM build an earlier run started. GitHub can take a few seconds
 * to show what was just created, so the steps that depend on it wait for it, for
 * about a minute at most. Publishing the draft is left to a person.
 */
final readonly class TagRelease
{
    public const string SBOM_ARTIFACT = 'sbom';

    public const string SBOM_ARTIFACT_FILE = 'sbom.cyclonedx.json';

    public const string SBOM_ASSET = 'openfga-php-sbom.cyclonedx.json';

    public const string SBOM_WORKFLOW = 'security-sbom.yml';

    private const string ARTIFACT_NOT_SHOWN = '/^(?:no valid artifacts found to download'
        . '|no artifact matches any of the names|error fetching artifacts: HTTP 404\b)/m';

    private const string CHANGELOG = 'CHANGELOG.md';

    private const string CHECK_RUN_FIELDS = '.check_runs[] | {name, status, conclusion}';

    private const string CLIENT = 'src/Client.php';

    private const string COMPLETED = 'completed';

    private const string DISPATCHED = 'workflow_dispatch';

    private const string DRAFT_NOT_SHOWN = '/^release not found$/m';

    private const string KEPT_ARTIFACTS = '.artifacts[] | select(.expired | not) | .name';

    private const string REF_NOT_SHOWN = '/HTTP 422: No ref found for/';

    private const string RELEASE_FIELDS = '.[] | {tag_name, draft, html_url, assets: [.assets[] | {name, state}]}';

    private const string RELEASE_URL = '#https://github\.com/' . self::REPOSITORY . '/releases/\S+#';

    private const int RELOOK_AFTER = 5;

    private const string REPOSITORY = PrepareRelease::REPOSITORY;

    private const string RUN_FIELDS = 'databaseId,status,conclusion,headBranch,headSha,event';

    private const string RUN_NOT_SHOWN = '/^failed to get (?:run|jobs): HTTP 404\b/m';

    private const string SUCCESS = 'success';

    private const string TAG_NOT_SHOWN = "/^tag \\S+ doesn't exist in the repo /m";

    private const string UPLOADED = 'uploaded';

    /**
     * @var list<int<1, max>> The seconds between two attempts, about a minute in all
     */
    private const array WAITS = [2, 4, 8, 16, 30];

    /**
     * @param CommandRunner $runner           Runs the git and gh commands
     * @param Console       $console          Receives progress, the confirmation and the reason for any stop
     * @param Pause         $pause            Waits while GitHub does not show something just created
     * @param string        $projectRoot      The repository root, where every command runs
     * @param string        $today            Today's date in UTC, compared with the changelog date, such as 2026-12-15
     * @param string        $scratchDirectory A fresh directory for the SBOM download, created when it is needed
     */
    public function __construct(
        private CommandRunner $runner,
        private Console $console,
        private Pause $pause,
        private string $projectRoot,
        private string $today,
        private string $scratchDirectory,
    ) {
    }

    /**
     * Tag a merged release and draft its GitHub release with the SBOM attached.
     *
     * @param  string $version   The version without a v prefix, for example 1.6.1
     * @param  bool   $assumeYes Answer yes to the tag question when origin/main's Unreleased section is there and empty
     * @return int    0 when the draft is ready or the release is already published, 1 on any stop
     */
    public function run(string $version, bool $assumeYes = false): int
    {
        if (! ReleaseFiles::isValidVersion($version)) {
            $this->console->line("{$version} is not a valid version; use SemVer without a v prefix, "
                . 'for example 1.6.1.');

            return 1;
        }

        $tag = 'v' . $version;

        if (null === $this->attempt(['git', 'fetch', 'origin'], $version)) {
            return 1;
        }

        $remote = $this->attempt(['git', 'ls-remote', 'origin', "refs/tags/{$tag}", "refs/tags/{$tag}^{}"], $version);

        if (null === $remote) {
            return 1;
        }

        $commit = self::taggedCommit($remote->output, $tag);
        $isNew = null === $commit;

        if ($isNew) {
            $main = $this->attempt(['git', 'rev-parse', 'origin/main'], $version);

            if (null === $main) {
                return 1;
            }

            $commit = trim($main->output);
        } else {
            $this->console->line("{$tag} already exists on origin; resuming the release.");
        }

        $release = $this->releaseNotes($commit, $version, $isNew);

        if (null === $release) {
            return 1;
        }

        $tagged = ! $isNew
            || ($this->checksPassed($commit, $version) && $this->tagCommit($commit, $version, $release, $assumeYes));

        if (! $tagged) {
            return 1;
        }

        $draft = $this->draft($version, $release['notes'], $isNew);

        if (null === $draft) {
            return 1;
        }

        if (! $draft['draft']) {
            $this->console->line("{$tag} is already published: {$draft['url']}");

            return 0;
        }

        $sbom = $draft['assets'][self::SBOM_ASSET] ?? null;

        if (null !== $sbom && self::UPLOADED !== $sbom) {
            $this->console->line("The draft {$tag} holds " . self::SBOM_ASSET . " in state {$sbom}; remove that broken "
                . 'asset on GitHub by hand, then ' . self::rerun($version) . '.');

            return 1;
        }

        if (null === $sbom && ! $this->attachSbom($version, $commit, $isNew)) {
            return 1;
        }

        $this->console->line("Draft release ready: {$draft['url']}");
        $this->console->line('Publishing is manual and permanent: review the draft on GitHub, then publish it there.');

        return 0;
    }

    /**
     * Read the check runs printed one JSON object per line.
     *
     * @param  string                                                              $output The check-runs output
     * @return list<array{name: string, status: string, conclusion: ?string}>|null Null when a line is unreadable
     */
    private static function checkRuns(string $output): ?array
    {
        $checkRuns = [];

        foreach (explode("\n", trim($output)) as $line) {
            if ('' === trim($line)) {
                continue;
            }

            $checkRun = json_decode($line, true);

            if (! is_array($checkRun)) {
                return null;
            }

            $name = $checkRun['name'] ?? null;
            $status = $checkRun['status'] ?? null;
            $conclusion = $checkRun['conclusion'] ?? null;

            if (! is_string($name) || ! is_string($status) || (null !== $conclusion && ! is_string($conclusion))) {
                return null;
            }

            $checkRuns[] = ['name' => $name, 'status' => $status, 'conclusion' => $conclusion];
        }

        return $checkRuns;
    }

    /**
     * Find the URL of the release gh release create made, from that command's output.
     *
     * Only a release URL of this repository counts, so a notice about a new
     * gh version never stands in for the draft.
     *
     * @param  string $output The gh release create output
     * @return string The release URL, or the repository's releases page when the output names none
     */
    private static function createdUrl(string $output): string
    {
        if (1 === preg_match(self::RELEASE_URL, $output, $matches)) {
            return $matches[0];
        }

        return 'https://github.com/' . self::REPOSITORY . '/releases';
    }

    /**
     * Read one release printed by the releases listing.
     *
     * @param  string                                                                           $line One JSON object
     * @return array{tag: string, draft: bool, url: string, assets: array<string, string>}|null Null when unreadable
     */
    private static function release(string $line): ?array
    {
        $release = json_decode($line, true);

        if (! is_array($release) || ! is_string($release['tag_name'] ?? null) || ! is_bool($release['draft'] ?? null)
            || ! is_string($release['html_url'] ?? null) || ! is_array($release['assets'] ?? null)) {
            return null;
        }

        $assets = [];

        foreach ($release['assets'] as $asset) {
            if (! is_array($asset) || ! is_string($asset['name'] ?? null) || ! is_string($asset['state'] ?? null)) {
                return null;
            }

            $assets[$asset['name']] = $asset['state'];
        }

        return ['tag' => $release['tag_name'], 'draft' => $release['draft'], 'url' => $release['html_url'],
            'assets' => $assets];
    }

    /**
     * Tell how to carry on once the cause of a stop is fixed.
     *
     * @param string $version The version being released
     */
    private static function rerun(string $version): string
    {
        return "run composer release:tag {$version} again";
    }

    /**
     * Link the page of a workflow run.
     *
     * @param string $run The run ID
     */
    private static function runUrl(string $run): string
    {
        return 'https://github.com/' . self::REPOSITORY . "/actions/runs/{$run}";
    }

    /**
     * Pick the SBOM builds dispatched for the tag at its commit, from a run listing.
     *
     * A run for another commit, another tag or another event never counts, so
     * neither a tag that was moved nor a pull request from a branch named
     * like the tag can supply the SBOM.
     *
     * @param  string                                                        $output The runs, one JSON object per line
     * @param  string                                                        $tag    The tag, for example v1.6.1
     * @param  string                                                        $commit The commit the tag points at
     * @return list<array{id: int, status: string, conclusion: string}>|null Newest first, or null when unreadable
     */
    private static function sbomRuns(string $output, string $tag, string $commit): ?array
    {
        $runs = [];

        foreach (explode("\n", trim($output)) as $line) {
            if ('' === trim($line)) {
                continue;
            }

            $run = json_decode($line, true);

            if (! is_array($run) || ! is_int($run['databaseId'] ?? null) || ! is_string($run['status'] ?? null)) {
                return null;
            }

            $conclusion = $run['conclusion'] ?? '';

            if (! is_string($conclusion)) {
                return null;
            }

            if ($tag === ($run['headBranch'] ?? null) && $commit === ($run['headSha'] ?? null)
                && self::DISPATCHED === ($run['event'] ?? null)) {
                $runs[] = ['id' => $run['databaseId'], 'status' => $run['status'], 'conclusion' => $conclusion];
            }
        }

        usort($runs, static fn (array $first, array $second): int => $second['id'] <=> $first['id']);

        return $runs;
    }

    /**
     * Find the commit a tag on origin points at, from git ls-remote output.
     *
     * Only the exact refs count, so a v1.6.10 tag never stands in for v1.6.1.
     * The peeled line of an annotated tag wins over the tag object.
     *
     * @param  string      $output Lines of the form <sha>\t<ref>
     * @param  string      $tag    The tag, for example v1.6.1
     * @return string|null The commit, or null when origin has no such tag
     */
    private static function taggedCommit(string $output, string $tag): ?string
    {
        $commit = null;

        foreach (explode("\n", trim($output)) as $line) {
            $fields = explode("\t", trim($line), 2);

            if (2 !== count($fields)) {
                continue;
            }

            if ("refs/tags/{$tag}^{}" === $fields[1]) {
                return $fields[0];
            }

            if ("refs/tags/{$tag}" === $fields[1]) {
                $commit = $fields[0];
            }
        }

        return $commit;
    }

    /**
     * Name a tag and where to see it, for the messages about waiting.
     *
     * @param string $tag The tag, for example v1.6.1
     */
    private static function tagSubject(string $tag): string
    {
        return "the tag {$tag} (https://github.com/" . self::REPOSITORY . "/tree/{$tag})";
    }

    /**
     * Attach the SBOM built in CI for the tag to the draft release.
     *
     * @param  string $version The version being released
     * @param  string $commit  The commit the tag points at
     * @param  bool   $isNew   Whether this run pushed the tag, so no earlier build can exist
     * @return bool   True when the SBOM is attached
     */
    private function attachSbom(string $version, string $commit, bool $isNew): bool
    {
        $tag = 'v' . $version;
        $run = $this->builtRun($version, $commit, $isNew);

        if (null === $run) {
            return false;
        }

        $directory = $this->scratchDirectory;

        if (! is_dir($directory) && ! mkdir($directory, 0o700, true)) {
            return $this->refuse("Could not create {$directory}; " . self::rerun($version) . '.');
        }

        $download = ['gh', 'run', 'download', $run, '--repo', self::REPOSITORY];
        $download = [...$download, '--name', self::SBOM_ARTIFACT, '--dir', $directory];
        $artifact = "the SBOM artifact of run {$run} (" . self::runUrl($run) . ')';

        if (null === $this->attemptOnceShown($download, $version, self::ARTIFACT_NOT_SHOWN, $artifact)) {
            return false;
        }

        $downloaded = $directory . '/' . self::SBOM_ARTIFACT_FILE;
        $asset = $directory . '/' . self::SBOM_ASSET;

        if (! is_file($downloaded) || ! rename($downloaded, $asset)) {
            return $this->refuse("The SBOM artifact of run {$run} holds no " . self::SBOM_ARTIFACT_FILE
                . '; check ' . self::runUrl($run) . ' and delete that run on GitHub, because it would be used again, '
                . 'then ' . self::rerun($version) . '.');
        }

        $upload = ['gh', 'release', 'upload', $tag, $asset, '--repo', self::REPOSITORY];
        $draft = "the draft {$tag} (https://github.com/" . self::REPOSITORY . '/releases)';

        return null !== $this->attemptOnceShown($upload, $version, self::DRAFT_NOT_SHOWN, $draft);
    }

    /**
     * Run a command in the project root, reporting a failure.
     *
     * @param  list<string>       $command The command to run
     * @param  string             $version The version being released, named in the advice to rerun
     * @return CommandResult|null The result, or null when the command failed
     */
    private function attempt(array $command, string $version): ?CommandResult
    {
        $result = $this->runner->run($command, $this->projectRoot);

        if ($result->succeeded()) {
            return $result;
        }

        $this->reportFailure($command, $result, $version);

        return null;
    }

    /**
     * Run a command on something just created, waiting while GitHub does not show it yet.
     *
     * Only a failure that says the thing is not there is worth another
     * attempt, and such a failure changed nothing. Any other one stops at once.
     *
     * @param  list<string>       $command  The command to run
     * @param  string             $version  The version being released, named in the advice to rerun
     * @param  non-empty-string   $notShown The pattern of the output that says GitHub does not have it
     * @param  string             $subject  What the command needs and where to see it, for the messages
     * @return CommandResult|null The result, or null when the command failed
     */
    private function attemptOnceShown(
        array $command,
        string $version,
        string $notShown,
        string $subject,
    ): ?CommandResult {
        $result = $this->runner->run($command, $this->projectRoot);

        foreach (self::WAITS as $attempt => $seconds) {
            if ($result->succeeded() || 1 !== preg_match($notShown, $result->output)) {
                break;
            }

            if (0 === $attempt) {
                $this->console->line("GitHub does not show {$subject} yet; waiting up to a minute for it.");
            }

            $this->pause->forSeconds($seconds);
            $result = $this->runner->run($command, $this->projectRoot);
        }

        if ($result->succeeded()) {
            return $result;
        }

        if (1 !== preg_match($notShown, $result->output)) {
            $this->reportFailure($command, $result, $version);

            return null;
        }

        $this->console->line($result->failure($command) . ". GitHub still does not show {$subject} after a minute; "
            . 'check that it is there, then ' . self::rerun($version) . ' to carry on from this step.');

        return null;
    }

    /**
     * Find or make a successful SBOM build for the tag.
     *
     * When the release resumes, the newest build dispatched for the tagged
     * commit decides: one that succeeded is used while its artifact is kept,
     * one still going is watched, and only otherwise is another started.
     *
     * @param  string      $version The version being released
     * @param  string      $commit  The commit the tag points at
     * @param  bool        $isNew   Whether this run pushed the tag, so no earlier build can exist
     * @return string|null The ID of the run holding the SBOM, or null on a stop
     */
    private function builtRun(string $version, string $commit, bool $isNew): ?string
    {
        if ($isNew) {
            return $this->startBuild($version);
        }

        $tag = 'v' . $version;
        $runs = $this->lookTwice(fn (): ?array => $this->earlierBuilds($version, $commit));

        if (null === $runs) {
            return null;
        }

        if ([] === $runs) {
            $this->console->line("GitHub lists no SBOM build for {$tag} at {$commit}; starting one.");

            return $this->startBuild($version);
        }

        $run = (string) $runs[0]['id'];

        if (self::COMPLETED !== $runs[0]['status']) {
            $this->console->line("Run {$run} is already building the SBOM for {$tag}; watching it instead of starting "
                . 'another.');

            return $this->watchBuild($run, $version);
        }

        if (self::SUCCESS !== $runs[0]['conclusion']) {
            $this->console->line("Run {$run}, the newest SBOM build for {$tag}, ended with {$runs[0]['conclusion']}; "
                . 'starting another.');

            return $this->startBuild($version);
        }

        $artifacts = $this->lookTwice(fn (): ?array => $this->keptArtifacts($run, $version));

        if (null === $artifacts) {
            return null;
        }

        if ([] === $artifacts) {
            $this->console->line("Run {$run} built the SBOM for {$tag}, but GitHub no longer keeps its artifact; "
                . 'starting another.');

            return $this->startBuild($version);
        }

        $this->console->line("Using the SBOM that run {$run} already built for {$tag}.");

        return $run;
    }

    /**
     * Tell whether every check on the commit has passed, naming the ones that have not.
     *
     * @param  string $commit  The commit to tag
     * @param  string $version The version being released
     * @return bool   True when checks ran and all of them passed
     */
    private function checksPassed(string $commit, string $version): bool
    {
        $endpoint = 'repos/' . self::REPOSITORY . "/commits/{$commit}/check-runs?per_page=100";
        $result = $this->attempt(['gh', 'api', '--paginate', $endpoint, '--jq', self::CHECK_RUN_FIELDS], $version);

        if (null === $result) {
            return false;
        }

        $checkRuns = self::checkRuns($result->output);

        if (null === $checkRuns) {
            return $this->refuse("Could not read the check runs on {$commit}; " . self::rerun($version) . '.');
        }

        $verdict = ReleaseFiles::checkVerdict($checkRuns);
        $rerun = self::rerun($version);

        if (0 === $verdict['total']) {
            return $this->refuse("No checks have run on {$commit} yet; {$rerun} when they have.");
        }

        if ([] !== $verdict['pending']) {
            return $this->refuse("Checks are still running on {$commit}: " . implode(', ', $verdict['pending'])
                . "; {$rerun} when they finish.");
        }

        if ([] !== $verdict['failed']) {
            return $this->refuse("Checks failed on {$commit}: " . implode(', ', $verdict['failed'])
                . "; fix them through a pull request, then {$rerun}.");
        }

        return true;
    }

    /**
     * Find the GitHub release for the tag, creating it as a draft when there is none.
     *
     * A resumed release looks twice before it creates one, because the draft
     * an earlier run just made may not be listed yet.
     *
     * A draft created here is taken from gh release create's own output, with
     * no assets yet, because a second listing may not show it so soon. Two or
     * more releases for the tag stop the run, because this tool never deletes
     * a release and cannot tell which one a person meant to keep.
     *
     * @param  string                                                              $version The version being released
     * @param  string                                                              $notes   The release body
     * @param  bool                                                                $isNew   Whether this run pushed the tag
     * @return array{draft: bool, url: string, assets: array<string, string>}|null The release, or null on a stop
     */
    private function draft(string $version, string $notes, bool $isNew): ?array
    {
        $tag = 'v' . $version;
        $releases = $isNew
            ? $this->releases($version)
            : $this->lookTwice(fn (): ?array => $this->releases($version));

        if ([] === $releases) {
            $create = ['gh', 'release', 'create', $tag, '--repo', self::REPOSITORY, '--draft', '--verify-tag'];
            $create = [...$create, '--title', $tag, '--notes', $notes];

            if (ReleaseFiles::isPrerelease($version)) {
                $create[] = '--prerelease';
            }

            $created = $this->attemptOnceShown($create, $version, self::TAG_NOT_SHOWN, self::tagSubject($tag));

            if (null === $created) {
                return null;
            }

            return ['draft' => true, 'url' => self::createdUrl($created->output), 'assets' => []];
        }

        if (null === $releases) {
            return null;
        }

        if (1 === count($releases)) {
            return $releases[0];
        }

        $urls = [];

        foreach ($releases as $release) {
            $urls[] = $release['url'];
        }

        $this->console->line('GitHub holds ' . count($urls) . " releases for {$tag}: " . implode(', ', $urls)
            . '; remove the extra drafts on GitHub by hand, then ' . self::rerun($version) . '.');

        return null;
    }

    /**
     * List the SBOM builds dispatched for the tag at its commit.
     *
     * @param  string                                                        $version The version being released
     * @param  string                                                        $commit  The commit the tag points at
     * @return list<array{id: int, status: string, conclusion: string}>|null Newest first, or null on a stop
     */
    private function earlierBuilds(string $version, string $commit): ?array
    {
        $tag = 'v' . $version;
        $list = ['gh', 'run', 'list', '--repo', self::REPOSITORY, '--workflow', self::SBOM_WORKFLOW];
        $list = [...$list, '--branch', $tag, '--commit', $commit, '--event', self::DISPATCHED];
        $result = $this->attempt([...$list, '--json', self::RUN_FIELDS, '--jq', '.[]'], $version);

        if (null === $result) {
            return null;
        }

        $runs = self::sbomRuns($result->output, $tag, $commit);

        if (null === $runs) {
            $this->console->line("Could not read the SBOM builds for {$tag}; " . self::rerun($version) . '.');
        }

        return $runs;
    }

    /**
     * List the SBOM artifacts of a run that have not expired.
     *
     * @param  string            $run     The run ID
     * @param  string            $version The version being released
     * @return list<string>|null The artifact names, or null on a stop
     */
    private function keptArtifacts(string $run, string $version): ?array
    {
        $endpoint = 'repos/' . self::REPOSITORY . "/actions/runs/{$run}/artifacts?name=" . self::SBOM_ARTIFACT;
        $result = $this->attempt(['gh', 'api', $endpoint, '--jq', self::KEPT_ARTIFACTS], $version);

        if (null === $result) {
            return null;
        }

        return '' === trim($result->output) ? [] : explode("\n", trim($result->output));
    }

    /**
     * Read a listing, and once more after a short pause when it is empty.
     *
     * What an earlier run created seconds ago may not be listed yet, and
     * taking that for nothing would create it twice.
     *
     * @template T
     *
     * @param  Closure(): (list<T>|null) $look Reads the listing, giving null on a stop
     * @return list<T>|null              The listing, or null on a stop
     */
    private function lookTwice(Closure $look): ?array
    {
        $listed = $look();

        if ([] !== $listed) {
            return $listed;
        }

        $this->pause->forSeconds(self::RELOOK_AFTER);

        return $look();
    }

    /**
     * Print why the release stopped, for the steps that report success as a boolean.
     *
     * @param string $reason What is wrong and how to carry on
     */
    private function refuse(string $reason): false
    {
        $this->console->line($reason);

        return false;
    }

    /**
     * Read the changelog notes for the version from the commit, checking its version constant.
     *
     * The result also tells whether the commit's Unreleased section holds
     * entries, which a new tag would include without naming them in its notes:
     * true when it does, false when it is empty, null without its heading.
     *
     * @param  string                                                         $commit  The new or the tagged commit
     * @param  string                                                         $version The version being released
     * @param  bool                                                           $isNew   Whether the commit is origin/main
     * @return array{date: string, notes: string, unreleased: bool|null}|null The section, or null on a stop
     */
    private function releaseNotes(string $commit, string $version, bool $isNew): ?array
    {
        $client = $this->attempt(['git', 'show', $commit . ':' . self::CLIENT], $version);

        if (null === $client) {
            return null;
        }

        $carried = ReleaseFiles::versionConstant($client->output) ?? 'none';

        if ($carried !== $version) {
            $this->console->line($isNew
                ? "origin/main carries version {$carried}, not {$version}; merge the release pull request first, then "
                    . self::rerun($version) . '.'
                : "The tag v{$version} points at {$commit}, which carries version {$carried}; "
                    . 'inspect the tag by hand, this tool never moves tags.');

            return null;
        }

        $changelog = $this->attempt(['git', 'show', $commit . ':' . self::CHANGELOG], $version);

        if (null === $changelog) {
            return null;
        }

        $release = ReleaseFiles::releaseNotes($changelog->output, $version);

        if (null === $release || '' === $release['notes']) {
            $this->console->line("CHANGELOG.md at {$commit} has no notes under ## [{$version}]; " . ($isNew
                ? 'merge the release pull request first, then ' . self::rerun($version) . '.'
                : 'the tag is already on origin, so draft the release by hand.'));

            return null;
        }

        $unreleased = ReleaseFiles::unreleasedNotes($changelog->output);

        return $release + ['unreleased' => null === $unreleased ? null : '' !== $unreleased];
    }

    /**
     * List the GitHub releases whose tag is exactly the version's tag.
     *
     * One REST listing decides whether a release exists, so a failed lookup is
     * never mistaken for a missing release.
     *
     * @param  string                                                                    $version The version
     * @return list<array{draft: bool, url: string, assets: array<string, string>}>|null Null on a stop
     */
    private function releases(string $version): ?array
    {
        $tag = 'v' . $version;
        $endpoint = 'repos/' . self::REPOSITORY . '/releases?per_page=100';
        $result = $this->attempt(['gh', 'api', '--paginate', $endpoint, '--jq', self::RELEASE_FIELDS], $version);

        if (null === $result) {
            return null;
        }

        $releases = [];

        foreach (explode("\n", trim($result->output)) as $line) {
            if ('' === trim($line)) {
                continue;
            }

            $release = self::release($line);

            if (null === $release) {
                $this->console->line('Could not read the GitHub releases; ' . self::rerun($version) . '.');

                return null;
            }

            if ($tag === $release['tag']) {
                unset($release['tag']);
                $releases[] = $release;
            }
        }

        return $releases;
    }

    /**
     * Print the failure of a command and how to carry on.
     *
     * @param list<string>  $command The command that ran
     * @param CommandResult $result  Its result
     * @param string        $version The version being released
     */
    private function reportFailure(array $command, CommandResult $result, string $version): void
    {
        $this->console->line($result->failure($command) . '; fix the cause, then ' . self::rerun($version) . '.');
    }

    /**
     * Dispatch an SBOM build for the tag and wait for it to succeed.
     *
     * @param  string      $version The version being released
     * @return string|null The run ID, or null on a stop
     */
    private function startBuild(string $version): ?string
    {
        $tag = 'v' . $version;
        $dispatch = $this->attemptOnceShown(
            ['gh', 'workflow', 'run', self::SBOM_WORKFLOW, '--repo', self::REPOSITORY, '--ref', $tag],
            $version,
            self::REF_NOT_SHOWN,
            self::tagSubject($tag),
        );

        if (null === $dispatch) {
            return null;
        }

        if (1 !== preg_match('#/actions/runs/(\d+)#', $dispatch->output, $matches)) {
            $this->console->line('gh workflow run printed no run URL, so the SBOM build cannot be followed. A build '
                . 'may have been started: gh run list --repo ' . self::REPOSITORY . ' --workflow ' . self::SBOM_WORKFLOW
                . ' shows it. Once it is listed, ' . self::rerun($version) . ' to use that build.');

            return null;
        }

        $this->console->line("Building the SBOM in CI (run {$matches[1]}); this takes a few minutes.");

        return $this->watchBuild($matches[1], $version);
    }

    /**
     * Confirm and create the tag on the commit, then push it to origin.
     *
     * A local tag already on the commit is pushed as it is; one on another
     * commit stops the release, because this tool never moves tags.
     *
     * @param  string                                                    $commit    The commit on origin/main to tag
     * @param  string                                                    $version   The version being released
     * @param  array{date: string, notes: string, unreleased: bool|null} $release   The changelog section of the version
     * @param  bool                                                      $assumeYes Answer yes without asking when
     *                                                                              Unreleased is there and empty
     * @return bool                                                      True when the tag is on origin
     */
    private function tagCommit(string $commit, string $version, array $release, bool $assumeYes): bool
    {
        $tag = 'v' . $version;
        $log = $this->attempt(['git', 'log', '-1', '--format=%h %s', $commit], $version);

        if (null === $log) {
            return false;
        }

        $mayAssume = false === $release['unreleased'];
        $answered = $assumeYes && $mayAssume;

        if ($release['date'] !== $this->today) {
            $this->console->line("CHANGELOG.md dates {$version} {$release['date']} and today is {$this->today} (UTC)"
                . ($answered ? '.' : '; answer no if that date is wrong.'));
        }

        if (true === $release['unreleased']) {
            $this->console->line('CHANGELOG.md on origin/main has entries under ## [Unreleased]; they would be inside '
                . "{$tag} without being in its notes. Answer no to release them first.");
        }

        if (null === $release['unreleased']) {
            $this->console->line('CHANGELOG.md on origin/main has no ## [Unreleased] heading, so unreleased entries '
                . 'cannot be ruled out; check the changelog before answering.');
        }

        $question = 'Tag ' . trim($log->output) . " as {$tag}?";

        if ($answered) {
            $this->console->line("{$question} Yes, because --yes was given.");
        } else {
            if ($assumeYes) {
                $this->console->line('--yes answers only when the ## [Unreleased] section on origin/main is there and '
                    . 'empty; the question needs an answer on a terminal.');
            }

            if (! $this->console->confirm($question)) {
                return $this->refuse('Nothing was tagged; ' . self::rerun($version) . ($mayAssume
                    ? " when you are ready, or composer release:tag {$version} -- --yes where no terminal can answer."
                    : ' on a terminal when you are ready.'));
            }
        }

        $local = $this->runner->run(
            ['git', 'rev-parse', '--verify', '--quiet', "refs/tags/{$tag}^{commit}"],
            $this->projectRoot,
        );
        $localCommit = trim($local->output);
        $create = ['git', 'tag', '-s', $tag, $commit, '-m', $tag];

        if ($local->succeeded() && $localCommit !== $commit) {
            return $this->refuse("The local tag {$tag} points at {$localCommit}, not {$commit} on origin/main; "
                . 'inspect it by hand, this tool never moves tags.');
        }

        if (! $local->succeeded() && null === $this->attempt($create, $version)) {
            return false;
        }

        if (null === $this->attempt(['git', 'push', 'origin', "refs/tags/{$tag}"], $version)) {
            return false;
        }

        $this->console->line("Pushed {$tag} to origin at " . explode(' ', trim($log->output), 2)[0] . '.');

        return true;
    }

    /**
     * Follow an SBOM build until it succeeds, waiting for GitHub to show it first.
     *
     * @param  string      $run     The run ID
     * @param  string      $version The version being released
     * @return string|null The run ID, or null on a stop
     */
    private function watchBuild(string $run, string $version): ?string
    {
        $watch = ['gh', 'run', 'watch', $run, '--repo', self::REPOSITORY, '--exit-status'];
        $subject = "run {$run} (" . self::runUrl($run) . ')';

        return null === $this->attemptOnceShown($watch, $version, self::RUN_NOT_SHOWN, $subject) ? null : $run;
    }
}
