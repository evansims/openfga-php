<?php

declare(strict_types=1);

/**
 * Cuts a release in two steps, because main only changes through pull requests.
 *
 * 1. `composer release <version>` checks that main is clean and level with
 *    origin/main, moves the Unreleased changelog notes under the version, sets
 *    the client's version constant, regenerates the API reference and
 *    llms.txt, pushes a release/<version> branch and opens a pull request. It
 *    needs composer install --working-dir=tools/docs to have run once.
 * 2. After that pull request is merged, `composer release:tag <version>` tags
 *    origin/main, drafts the GitHub release and attaches the SBOM built in CI.
 *    Publishing the draft is left to a person.
 *
 * Usage:
 *   php tools/release.php <version>
 *   php tools/release.php tag <version>
 *   php tools/release.php tag <version> --yes
 *
 * The version is SemVer 2.0 without a v prefix, for example 1.6.1 or 1.7.0-rc.1.
 * Composer forwards --yes to this script only after --, as in composer release:tag 1.6.1 -- --yes.
 */

namespace OpenFGA\Tools;

use OpenFGA\Tools\Release\{PrepareRelease, ProcessCommandRunner, SleepingPause, StdConsole, TagRelease};

use function array_slice;
use function count;
use function dirname;
use function in_array;

require_once __DIR__ . '/release/load.php';

$arguments = array_slice($argv ?? [], 1);
$assumeYes = in_array('--yes', $arguments, true);
$arguments = array_values(array_filter($arguments, static fn (string $argument): bool => '--yes' !== $argument));
$isTag = 2 === count($arguments) && 'tag' === $arguments[0];
$isPrepare = ! $assumeYes && 1 === count($arguments) && 'tag' !== $arguments[0];

$isHelp = ['--help'] === $arguments && ! $assumeYes;

if ($isHelp || (! $isTag && ! $isPrepare)) {
    fwrite(STDOUT, <<<'USAGE'
        Usage:
          composer release <version>      Open a pull request that prepares the release, for example composer release 1.6.1
          composer release:tag <version>  After that pull request is merged, tag origin/main and draft the GitHub release
          composer release:tag <version> -- --yes  The same, answering yes to the tag question where no terminal can

        USAGE);

    exit($isHelp ? 0 : 1);
}

$runner = new ProcessCommandRunner;
$console = new StdConsole(STDIN, STDOUT, stream_isatty(STDIN));
$projectRoot = dirname(__DIR__);
$today = gmdate('Y-m-d');

if ($isTag) {
    $scratchDirectory = sys_get_temp_dir() . '/openfga-php-release-' . bin2hex(random_bytes(8));

    $release = new TagRelease($runner, $console, new SleepingPause, $projectRoot, $today, $scratchDirectory);

    exit($release->run($arguments[1], $assumeYes));
}

exit((new PrepareRelease($runner, $console, $projectRoot, $today))->run($arguments[0]));
