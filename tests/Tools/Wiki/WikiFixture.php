<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function sort;
use function str_ends_with;
use function strlen;
use function substr;

/**
 * Reads the throwaway repositories the wiki tool's tests build.
 */
final class WikiFixture
{
    /**
     * List the Markdown files under a repository's docs directory.
     *
     * @param  string       $root The repository root
     * @return list<string> Paths relative to docs/, for example API/Models/Store.md
     */
    public static function docsPaths(string $root): array
    {
        $paths = [];
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root . '/docs', FilesystemIterator::SKIP_DOTS),
        );

        foreach ($files as $_) {
            $path = $files->getPathname();

            if (str_ends_with($path, '.md')) {
                $paths[] = substr($path, strlen($root . '/docs/'));
            }
        }

        sort($paths);

        return $paths;
    }
}
