<?php

declare(strict_types=1);

/**
 * Builds the GitHub wiki's pages from docs/ and checks their links.
 *
 * tools/sync-wiki.sh runs build before it pushes, so a broken link stops the
 * push before it clones the wiki.
 *
 * Usage:
 *   php tools/wiki.php build <directory>   Build the pages into a new or empty directory, then check their links
 *   php tools/wiki.php check <directory>   Check the links of pages built earlier
 *
 * Exit codes: 0 when every relative link names a built page and a heading or
 * anchor there, 1 when a page cannot be built or a link is broken, and 2 for
 * a usage error.
 */

namespace OpenFGA\Tools;

use OpenFGA\Tools\Release\ReleaseFiles;
use OpenFGA\Tools\Wiki\{WikiBuilder, WikiLinkCheck};
use RuntimeException;

use function array_slice;
use function count;
use function dirname;
use function in_array;

require_once __DIR__ . '/wiki/load.php';

$arguments = array_slice($argv ?? [], 1);

if (2 !== count($arguments) || ! in_array($arguments[0], ['build', 'check'], true)) {
    fwrite(STDOUT, <<<'USAGE'
        Usage:
          php tools/wiki.php build <directory>   Build the wiki pages from docs/ into a new or empty directory,
                                                 then check their links
          php tools/wiki.php check <directory>   Check the links of wiki pages built earlier

        USAGE);

    exit(['--help'] === $arguments ? 0 : 2);
}

[$command, $directory] = $arguments;
$projectRoot = dirname(__DIR__);

if ('build' === $command) {
    $version = ReleaseFiles::versionConstant((string) file_get_contents($projectRoot . '/src/Client.php'));

    if (null === $version) {
        fwrite(STDOUT, "src/Client.php has no VERSION constant, so the wiki cannot link to the release.\n");

        exit(1);
    }

    try {
        $count = (new WikiBuilder($projectRoot, __DIR__ . '/wiki/navigation', $version))->build($directory);
    } catch (RuntimeException $exception) {
        fwrite(STDOUT, "The wiki was not built:\n{$exception->getMessage()}\n");

        exit(1);
    }

    fwrite(STDOUT, "Built {$count} pages in {$directory}.\n");
}

if (! is_dir($directory)) {
    fwrite(STDOUT, "{$directory} is not a directory.\n");

    exit(1);
}

try {
    $result = WikiLinkCheck::check($directory);
} catch (RuntimeException $exception) {
    fwrite(STDOUT, "The wiki links were not checked:\n{$exception->getMessage()}\n");

    exit(1);
}

foreach ($result['broken'] as $problem) {
    fwrite(STDOUT, "  {$problem}\n");
}

$broken = count($result['broken']);
fwrite(STDOUT, "Checked {$result['links']} links in {$result['pages']} pages: {$broken} broken.\n");

exit([] === $result['broken'] ? 0 : 1);
