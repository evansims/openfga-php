<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use const PREG_SET_ORDER;

use RuntimeException;

use function basename;
use function count;
use function file_get_contents;
use function glob;
use function preg_match;
use function preg_match_all;
use function rawurldecode;
use function sort;
use function str_ends_with;
use function str_starts_with;
use function strpos;
use function strtolower;
use function substr;

/**
 * Checks that every relative link of a built wiki names a built page, and that its anchor names a heading there.
 */
final class WikiLinkCheck
{
    private const string HTML_LINK = '/\b(href|src)\s*=\s*(["\'])(.*?)\2/i';

    private const string REFERENCE_DEFINITION = '/^ {0,3}\[([^\]]+)\]:\s*(\S+)/';

    /**
     * Check every relative link and image of the pages in a directory, sidebar and footer included.
     *
     * A link counts when it names a page exactly, for example Introduction or
     * API-Models-Store#methods, and its anchor, if any, names a heading or an
     * explicit HTML anchor of that page. An anchor-only link such as #methods
     * names the page that holds it, and #top always counts. Absolute URLs and
     * mail links are not checked. Code is skipped. A relative reference-style
     * definition or HTML href or src is always broken, because the build does
     * not convert it.
     *
     * @param string $directory The built wiki, one .md file per page
     *
     * @throws RuntimeException When the links of a page cannot be read, such as on a very long line; the
     *                          message starts with the page
     *
     * @return array{pages: int, links: int, broken: list<string>} The pages and relative links checked,
     *                                                             and one line per broken link
     */
    public static function check(string $directory): array
    {
        $files = glob($directory . '/*.md');
        $files = false === $files ? [] : $files;
        sort($files);

        $contents = [];
        $anchors = [];

        foreach ($files as $file) {
            $name = basename($file, '.md');
            $contents[$name] = (string) file_get_contents($file);
            $anchors[$name] = WikiAnchors::of($contents[$name]);
        }

        $links = 0;
        $broken = [];

        foreach ($contents as $name => $markdown) {
            $page = "{$name}.md";

            try {
                MarkdownLinks::replace(
                    $markdown,
                    static function (string $destination) use ($name, $page, $anchors, &$links, &$broken): string {
                        $target = self::target($destination, $name);

                        if (null === $target) {
                            return $destination;
                        }

                        ++$links;
                        $problem = self::problem($destination, $target, $anchors);

                        if (null !== $problem) {
                            $broken[] = "{$page}: {$problem}";
                        }

                        return $destination;
                    },
                );
            } catch (RuntimeException $exception) {
                throw new RuntimeException("{$page}: {$exception->getMessage()}", 0, $exception);
            }

            foreach (MarkdownLinks::prose($markdown) as $line) {
                foreach (self::unconvertedLinks($line) as $problem) {
                    ++$links;
                    $broken[] = "{$page}: {$problem}";
                }
            }
        }

        return ['pages' => count($files), 'links' => $links, 'broken' => $broken];
    }

    /**
     * Read the anchor of a destination, decoded.
     *
     * @param  string      $destination The destination as written, for example Introduction#caf%C3%A9
     * @return string|null The anchor without its #, for example café, or null when there is none
     */
    private static function anchor(string $destination): ?string
    {
        $written = self::unwrapped($destination);
        $hash = strpos($written, '#');

        return false === $hash ? null : rawurldecode(substr($written, $hash + 1));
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
        $written = self::unwrapped($destination);
        $hash = strpos($written, '#');

        return false === $hash ? $written : substr($written, 0, $hash);
    }

    /**
     * Find what is wrong with a destination that names a page.
     *
     * @param  string                             $destination The destination as written
     * @param  string                             $target      The page it names, for example Introduction
     * @param  array<string, array<string, true>> $anchors     The anchors of each built page, keyed by page
     * @return string|null                        The problem, or null when the page and its anchor exist
     */
    private static function problem(string $destination, string $target, array $anchors): ?string
    {
        if (! str_starts_with($destination, '<') && 1 === preg_match('/\s/', $destination)) {
            return "{$destination} has a space; write it as %20";
        }

        if (! isset($anchors[$target])) {
            return "{$destination} does not name a page";
        }

        $anchor = self::anchor($destination);

        if (null === $anchor || '' === $anchor || 'top' === strtolower($anchor) || isset($anchors[$target][$anchor])) {
            return null;
        }

        return "{$destination} names no heading or anchor on {$target}";
    }

    /**
     * Find the page a destination names.
     *
     * @param  string      $destination The destination as written
     * @param  string      $page        The page that holds the link, which an anchor alone names
     * @return string|null The page, or null for an absolute URL, a mail link or an empty destination
     */
    private static function target(string $destination, string $page): ?string
    {
        if (self::isRelative($destination)) {
            return rawurldecode(self::path($destination));
        }

        return '' === self::path($destination) && null !== self::anchor($destination) ? $page : null;
    }

    /**
     * Find the relative links in a prose line that the build does not convert:
     * reference-style definitions and HTML href and src attributes.
     *
     * @param  string       $line A line outside code
     * @return list<string> One problem per such link
     */
    private static function unconvertedLinks(string $line): array
    {
        $problems = [];

        if (1 === preg_match(self::REFERENCE_DEFINITION, $line, $definition) && self::isRelative($definition[2])) {
            $problems[] = "[{$definition[1]}]: {$definition[2]} is a reference-style link; write it inline";
        }

        preg_match_all(self::HTML_LINK, $line, $attributes, PREG_SET_ORDER);

        foreach ($attributes as $row) {
            $attribute = $row[1] ?? '';
            $destination = $row[3] ?? '';

            if (self::isRelative($destination)) {
                $problems[] = "{$attribute}=\"{$destination}\" is an HTML link; write it in Markdown";
            }
        }

        return $problems;
    }

    /**
     * Read a destination without the angle brackets it may be written in.
     *
     * @param string $destination The destination as written, for example <Home#top>
     */
    private static function unwrapped(string $destination): string
    {
        return str_starts_with($destination, '<') && str_ends_with($destination, '>')
            ? substr($destination, 1, -1)
            : $destination;
    }
}
