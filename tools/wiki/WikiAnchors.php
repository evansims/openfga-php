<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use const ENT_HTML5;
use const ENT_QUOTES;

use function array_keys;
use function array_values;
use function count;
use function html_entity_decode;
use function mb_strtolower;
use function preg_match;
use function preg_match_all;
use function preg_replace;
use function preg_replace_callback;
use function str_ends_with;
use function str_repeat;
use function str_replace;
use function str_starts_with;
use function strlen;
use function substr;
use function trim;

/**
 * Lists the anchors a GitHub wiki page offers: the IDs GitHub gives its headings, and its explicit HTML anchors.
 *
 * GitHub reads a heading as rendered text, lowercases it, drops every
 * character but letters, marks, digits, connector punctuation such as _,
 * hyphens and spaces, and turns each space into a hyphen. A repeated ID gets
 * -1, -2 and so on, skipping any ID an earlier heading already has. ATX
 * headings, also inside block quotes and list items, and one-line HTML
 * headings outside fenced code count. Setext headings do not, and emoji
 * shortcodes are read as plain text.
 */
final class WikiAnchors
{
    private const string ATX_HEADING = '/^(?: {0,3}(?:>[ \t]?|[-*+][ \t]+|\d{1,9}[.)][ \t]+))*'
        . ' {0,3}#{1,6}(?:[ \t]+(.*?))?[ \t]*$/';

    private const string AUTOLINK = '/<([a-z][a-z0-9+.-]{1,31}:[^\s<>]*|[^\s<>@]+@[^\s<>]+)>/i';

    private const string EMPHASIS = '/(?<![\p{L}\p{Nd}_])(_{1,2})(?=\S)(.+?)(?<=\S)\1(?![\p{L}\p{Nd}_])/u';

    private const string ESCAPE = '/\\\\([!-\/:-@\[-`{-~])/';

    private const string HTML_ANCHOR = '/<a\s[^>]*?(?<![\w-])(?:id|name)\s*=\s*(["\'])(.*?)\1/i';

    private const string HTML_HEADING = '/<h([1-6])\b[^>]*>(.*?)<\/h\1\s*>/i';

    /**
     * List the anchors of a page: its heading IDs in page order, then its explicit HTML anchors.
     *
     * @param  string              $markdown The page as built for the wiki
     * @return array<string, true> Each anchor, without its #, for example quickstart or methods-1
     */
    public static function of(string $markdown): array
    {
        $prose = MarkdownLinks::prose($markdown);
        $headings = [];

        foreach (MarkdownLinks::lines($markdown) as $index => $line) {
            if (1 === preg_match(self::ATX_HEADING, $line, $heading)) {
                $headings[] = (string) preg_replace('/(?:^|[ \t]+)#+$/', '', $heading[1] ?? '');

                continue;
            }

            preg_match_all(self::HTML_HEADING, $prose[$index], $tags);
            $contents = $tags[2] ?? [];

            foreach ($contents as $content) {
                $headings[] = $content;
            }
        }

        $anchors = [];
        $counts = [];

        foreach ($headings as $heading) {
            $base = self::slug(self::text($heading));

            if ('' === $base) {
                continue;
            }

            $id = $base;

            while (isset($anchors[$id])) {
                $counts[$base] = ($counts[$base] ?? 0) + 1;
                $id = "{$base}-{$counts[$base]}";
            }

            $anchors[$id] = true;
        }

        foreach ($prose as $line) {
            preg_match_all(self::HTML_ANCHOR, $line, $matches);
            $names = $matches[2] ?? [];

            foreach ($names as $name) {
                $anchors[$name] = true;
            }
        }

        return $anchors;
    }

    /**
     * Read the text of a code span: without its backticks, and without one space at each end when it has both.
     *
     * @param string $span  The code span, for example `check()`
     * @param int    $ticks The number of backticks on each side
     */
    private static function codeText(string $span, int $ticks): string
    {
        $code = substr($span, $ticks, -$ticks);

        return str_starts_with($code, ' ') && str_ends_with($code, ' ') && '' !== trim($code)
            ? substr($code, 1, -1)
            : $code;
    }

    /**
     * Turn the rendered text of a heading into its ID.
     *
     * @param string $text The heading as rendered text, for example What's retried
     */
    private static function slug(string $text): string
    {
        return str_replace(' ', '-', (string) preg_replace('/[^\p{L}\p{M}\p{Nd}\p{Pc} -]/u', '', mb_strtolower($text)));
    }

    /**
     * Read a heading's Markdown as the text it renders: code, autolinks and escaped characters as
     * written, links as their text, and without images, HTML tags or the underscores of emphasis.
     *
     * @param string $markdown The heading's content, without its # marks
     */
    private static function text(string $markdown): string
    {
        $literals = [];
        $keep = static function (string $literal) use (&$literals): string {
            $token = "\u{1}" . str_repeat("\u{2}", count($literals) + 1) . "\u{1}";
            $literals[$token] = $literal;

            return $token;
        };

        $text = (string) preg_replace_callback(
            MarkdownLinks::CODE_SPAN,
            /** @param array{0: string, 1: string} $span */
            static function (array $span) use ($keep): string {
                [$code, $ticks] = $span;

                return $keep(self::codeText($code, strlen($ticks)));
            },
            $markdown,
        );
        $text = (string) preg_replace_callback(
            self::AUTOLINK,
            /** @param array{0: string, 1: string} $autolink */
            static function (array $autolink) use ($keep): string {
                [, $target] = $autolink;

                return $keep($target);
            },
            $text,
        );
        $text = (string) preg_replace_callback(
            self::ESCAPE,
            /** @param array{0: string, 1: string} $escape */
            static function (array $escape) use ($keep): string {
                [, $character] = $escape;

                return $keep($character);
            },
            $text,
        );
        $text = (string) preg_replace('/!\[[^\]]*\]\([^)]*\)/', '', $text);
        $text = (string) preg_replace('/\[([^\]]*)\](?:\([^)]*\)|\[[^\]]*\])/', '$1', $text);
        $text = (string) preg_replace('/<[^>]*>/', '', $text);

        do {
            $text = (string) preg_replace(self::EMPHASIS, '$2', $text, -1, $count);
        } while (0 < $count);

        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return [] === $literals ? $text : str_replace(array_keys($literals), array_values($literals), $text);
    }
}
