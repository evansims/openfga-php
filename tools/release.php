<?php

declare(strict_types=1);

/**
 * Cuts a release in two steps, because main only changes through pull requests.
 *
 * 1. `composer release <version>` checks that main is clean and level with
 *    origin/main, moves the Unreleased changelog notes under the version, sets
 *    the client's version constant, pushes a release/<version> branch and
 *    opens a pull request.
 * 2. After that pull request is merged, `composer release:tag <version>` tags
 *    origin/main and drafts the GitHub release.
 *
 * Usage:
 *   php tools/release.php <version>
 *   php tools/release.php tag <version>
 *
 * The version is SemVer 2.0 without a v prefix, for example 1.6.1 or 1.7.0-rc.1.
 */

use OpenFGA\Tools\Release\{PrepareRelease, ProcessCommandRunner, StdConsole};

require_once __DIR__ . '/release/load.php';

$arguments = array_slice($argv, 1);

if (1 !== count($arguments) || 'tag' === $arguments[0]) {
    fwrite(STDOUT, <<<'USAGE'
        Usage:
          composer release <version>      Open a pull request that prepares the release, for example composer release 1.6.1
          composer release:tag <version>  After that pull request is merged, tag origin/main and draft the GitHub release

        USAGE);

    exit(1);
}

$prepare = new PrepareRelease(new ProcessCommandRunner, new StdConsole(STDIN, STDOUT, stream_isatty(STDIN)), dirname(__DIR__), date('Y-m-d'));

exit($prepare->run($arguments[0]));
