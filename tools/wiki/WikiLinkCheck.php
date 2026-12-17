<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use function basename;
use function count;
use function file_get_contents;
use function glob;
use function preg_match;
use function rawurldecode;
use function sort;
use function str_ends_with;
use function str_starts_with;
use function strpos;
use function substr;

/**
 * Checks that every relative link of a built wiki names a built page.
 */
final class WikiLinkCheck
{
    /**
     * Check every relative link and image of the pages in a directory, sidebar and footer included.
     *
     * A link counts when it names a page exactly, for example Introduction or
     * API-Models-Store#methods. Absolute URLs, mail links and anchor-only links
     * are not checked, and neither is the anchor itself. Code is skipped.
     *
     * @param  string                                              $directory The built wiki, one .md file per page
     * @return array{pages: int, links: int, broken: list<string>} The pages and relative links checked,
     *                                                             and one line per broken link
     */
    public static function check(string $directory): array
    {
        $files = glob($directory . '/*.md');
        $files = false === $files ? [] : $files;
        sort($files);

        $pages = [];

        foreach ($files as $file) {
            $pages[basename($file, '.md')] = true;
        }

        $links = 0;
        $broken = [];

        foreach ($files as $file) {
            $page = basename($file);

            MarkdownLinks::replace(
                (string) file_get_contents($file),
                static function (string $destination) use ($page, $pages, &$links, &$broken): string {
                    if (! self::isRelative($destination)) {
                        return $destination;
                    }

                    ++$links;
                    $problem = self::problem($destination, $pages);

                    if (null !== $problem) {
                        $broken[] = "{$page}: {$problem}";
                    }

                    return $destination;
                },
            );
        }

        return ['pages' => count($files), 'links' => $links, 'broken' => $broken];
    }

    /**
     * Tell whether a destination is relative, so names a page: not an absolute URL, a mail link or an anchor alone.
     *
     * @param string $destination The destination as written
     */
    private static function isRelative(string $destination): bool
    {
        $path = self::path($destination);

        return '' !== $path && ! str_starts_with($path, '//') && 1 !== preg_match('/^[a-z][a-z0-9+.-]*:/i', $path);
    }

    /**
     * Read the path of a destination, without its angle brackets and anchor.
     *
     * @param  string $destination The destination as written, for example <Home#top> or Introduction#quickstart
     * @return string The path as written, for example Home or Introduction
     */
    private static function path(string $destination): string
    {
        $written = str_starts_with($destination, '<') && str_ends_with($destination, '>')
            ? substr($destination, 1, -1)
            : $destination;
        $hash = strpos($written, '#');

        return false === $hash ? $written : substr($written, 0, $hash);
    }

    /**
     * Find what is wrong with a relative destination.
     *
     * @param  string              $destination The destination as written
     * @param  array<string, true> $pages       The built pages
     * @return string|null         The problem, or null when the destination names a page
     */
    private static function problem(string $destination, array $pages): ?string
    {
        if (! str_starts_with($destination, '<') && 1 === preg_match('/\s/', $destination)) {
            return "{$destination} has a space; write it as %20";
        }

        return isset($pages[rawurldecode(self::path($destination))]) ? null : "{$destination} does not name a page";
    }
}
