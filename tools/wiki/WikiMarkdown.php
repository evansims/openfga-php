<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use function array_push;
use function count;
use function preg_match;
use function preg_replace;

/**
 * Formats a page's Markdown the way the wiki shows it.
 */
final class WikiMarkdown
{
    private const string FRONT_MATTER = '/\A---\n(?:.*?\n)?---(?:\n|\z)/s';

    private const string HEADER = '/^##+\s/';

    private const string LEADING_TITLE = '/\A# [^\n]*(?:\n|\z)/';

    private const string SECOND_LEVEL_HEADER = '/^##\s/';

    /**
     * Put space before headers, as the wiki has always done.
     *
     * A second-level header gets a paragraph break before it, and a deeper
     * header a line break, unless only blank lines separate it from the header
     * before it. A page whose only content is one second-level header is left
     * alone. Every line ends with a newline.
     *
     * @param  string $markdown The page
     * @return string The spaced page
     */
    public static function withHeaderSpacing(string $markdown): string
    {
        $lines = WikiText::lines($markdown);
        $hasContent = self::hasContentBesidesOneHeader($lines);
        $afterHeader = false;
        $output = [];

        foreach ($lines as $line) {
            if (1 === preg_match(self::HEADER, $line)) {
                if (! $afterHeader) {
                    if (1 === preg_match(self::SECOND_LEVEL_HEADER, $line)) {
                        if ($hasContent) {
                            array_push($output, '', '<p><br /></p>', '');
                        }
                    } else {
                        array_push($output, '', '<br />', '');
                    }
                }

                $output[] = $line;
                $afterHeader = true;
            } else {
                $output[] = $line;

                if (1 === preg_match('/\S/', $line)) {
                    $afterHeader = false;
                }
            }
        }

        return WikiText::join($output);
    }

    /**
     * Remove YAML front matter, but only when it opens the page.
     *
     * A --- line anywhere else is a horizontal rule and stays, with everything after it.
     *
     * @param  string $markdown The page
     * @return string The page without its front matter
     */
    public static function withoutFrontMatter(string $markdown): string
    {
        return (string) preg_replace(self::FRONT_MATTER, '', $markdown, 1);
    }

    /**
     * Remove a first-level title on the first line, because the wiki shows the page name as the title.
     *
     * @param  string $markdown The page
     * @return string The page without its title line
     */
    public static function withoutLeadingTitle(string $markdown): string
    {
        return (string) preg_replace(self::LEADING_TITLE, '', $markdown, 1);
    }

    /**
     * Tell whether a page has more than one second-level header's worth of content.
     *
     * @param  list<string> $lines The page's lines
     * @return bool         False only when the page's sole non-blank line is a second-level header
     */
    private static function hasContentBesidesOneHeader(array $lines): bool
    {
        $nonBlank = [];

        foreach ($lines as $line) {
            if (1 === preg_match('/\S/', $line)) {
                $nonBlank[] = $line;

                if (2 === count($nonBlank)) {
                    return true;
                }
            }
        }

        return [] !== $nonBlank && 1 !== preg_match(self::SECOND_LEVEL_HEADER, $nonBlank[0]);
    }
}
