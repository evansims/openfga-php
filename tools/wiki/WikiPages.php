<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use RuntimeException;

use function basename;
use function str_replace;
use function str_starts_with;
use function strtolower;
use function substr;

/**
 * Names the wiki page each docs/ file becomes.
 *
 * The wiki is flat, so docs/README.md becomes Home, a guide such as
 * docs/Features/Retries.md becomes Retries, and an API page keeps its whole
 * path, so docs/API/Models/Store.md becomes API-Models-Store. These are the
 * names the wiki has always used, so its existing URLs keep working.
 */
final class WikiPages
{
    /**
     * Name the page one docs/ file becomes.
     *
     * @param  string $docsPath The path relative to docs/, for example API/Models/Store.md
     * @return string The page name, for example API-Models-Store
     */
    public static function name(string $docsPath): string
    {
        if ('README.md' === $docsPath) {
            return 'Home';
        }

        if (str_starts_with($docsPath, 'API/')) {
            return 'API-' . str_replace('/', '-', substr($docsPath, 4, -3));
        }

        return basename($docsPath, '.md');
    }

    /**
     * Name the page of every docs/ file, and refuse two files that would become one page.
     *
     * Names are compared without regard to case, because the wiki's URLs and
     * many file systems ignore it.
     *
     * @param list<string> $docsPaths Paths relative to docs/, for example Features/Retries.md
     *
     * @throws RuntimeException When two files would become the same page
     *
     * @return array<string, string> The page name of each path
     */
    public static function names(array $docsPaths): array
    {
        $names = [];
        $claimedBy = [];

        foreach ($docsPaths as $docsPath) {
            $name = self::name($docsPath);
            $key = strtolower($name);

            if (isset($claimedBy[$key])) {
                $first = "docs/{$claimedBy[$key]}";

                throw new RuntimeException("{$first} and docs/{$docsPath} both become the wiki page {$name}.");
            }

            $claimedBy[$key] = $docsPath;
            $names[$docsPath] = $name;
        }

        return $names;
    }
}
