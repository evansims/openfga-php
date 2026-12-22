<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use RuntimeException;

use function array_keys;
use function array_map;
use function array_values;
use function count;
use function explode;
use function implode;
use function preg_last_error_msg;
use function preg_match;
use function preg_replace;
use function preg_replace_callback;
use function sprintf;
use function str_repeat;
use function str_replace;
use function strlen;

/**
 * Finds the inline links and images of a Markdown page, outside code.
 *
 * Fenced code blocks and inline code spans are left exactly as written. A
 * destination is handed over as written: in angle brackets when it was
 * written that way, with its backslash escapes and nested parentheses, and
 * whole when it holds an unencoded space, so the caller can refuse it. A title
 * after the destination, in quotes or parentheses, is kept as it is.
 */
final class MarkdownLinks
{
    public const string CODE_SPAN = '/(?<!`)(`+)(?!`).+?(?<!`)\1(?!`)/';

    private const string FENCE = '/^[ \t]*(`{3,}|~{3,})/';

    private const string LINK = '/(!?)\[((?:[^\[\]\n]|\[(?:[^\[\]\n]|\[[^\[\]\n]*\])*\])*)\]\('
        . '(?|\s*(<(?:[^<>\n\\\\]|\\\\.)*>|(?&part)*+)((?:\s+(?&title))?)\s*'
        . '|\s*((?&part)++(?:[ \t]+(?&part)++)+?)((?:\s+(?&title))?)\s*)\)'
        . '(?(DEFINE)(?<part>[^\s()\\\\]|\\\\\S?+|\((?&part)*+\))'
        . '(?<title>"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\'|\((?:[^()\\\\\n]|\\\\.)*\)))/';

    /**
     * List the lines of a page outside fenced code blocks, as written.
     *
     * @param  string       $markdown The page
     * @return list<string> The lines outside code blocks, in order
     */
    public static function lines(string $markdown): array
    {
        $lines = [];

        self::walk($markdown, static function (string $line) use (&$lines): string {
            $lines[] = $line;

            return $line;
        });

        return $lines;
    }

    /**
     * List the lines of a page outside fenced code blocks, with their inline code removed.
     *
     * @param  string       $markdown The page
     * @return list<string> The prose lines, in order
     */
    public static function prose(string $markdown): array
    {
        return array_map(
            static fn (string $line): string => (string) preg_replace(self::CODE_SPAN, '', $line),
            self::lines($markdown),
        );
    }

    /**
     * Replace the destination of every link and image outside code.
     *
     * Each call gets the destination as written, for example ./Store.md or
     * <Getting Started/Introduction.md>, and whether the link is an image.
     *
     * @param string                         $markdown The page
     * @param callable(string, bool): string $replace  Returns the new destination
     *
     * @throws RuntimeException When the links of a line cannot be read, such as on a very long line
     *
     * @return string The page with each destination replaced
     */
    public static function replace(string $markdown, callable $replace): string
    {
        return self::walk($markdown, static fn (string $line): string => self::replaceInLine($line, $replace));
    }

    /**
     * Tell whether a fence line closes the open fence: the same character, at least as long.
     *
     * @param string $open  The fence that opened the block, for example ```
     * @param string $fence The fence on the current line
     */
    private static function closes(string $open, string $fence): bool
    {
        return $open[0] === $fence[0] && strlen($fence) >= strlen($open);
    }

    /**
     * Mask the inline code of one line, replace its destinations, then put the code back.
     *
     * @param string                         $line    A line outside any fenced code block
     * @param callable(string, bool): string $replace The replacement callback
     *
     * @throws RuntimeException When the links of the line cannot be read
     */
    private static function replaceInLine(string $line, callable $replace): string
    {
        $spans = [];
        $masked = (string) preg_replace_callback(
            self::CODE_SPAN,
            /** @param array{0: string, 1: string} $span */
            static function (array $span) use (&$spans): string {
                $token = "\u{1}" . str_repeat("\u{2}", count($spans) + 1) . "\u{1}";
                [$spans[$token]] = $span;

                return $token;
            },
            $line,
        );

        $replaced = self::replaceLinks($masked, $replace);

        return [] === $spans ? $replaced : str_replace(array_keys($spans), array_values($spans), $replaced);
    }

    /**
     * Replace the destinations in text that holds no code, following links inside link text.
     *
     * @param string                         $text    Text with its code spans masked
     * @param callable(string, bool): string $replace The replacement callback
     *
     * @throws RuntimeException When the links cannot be read, such as on a very long line
     */
    private static function replaceLinks(string $text, callable $replace): string
    {
        $replaced = preg_replace_callback(
            self::LINK,
            /** @param array{0: string, 1: string, 2: string, 3: string, 4: string} $link */
            static function (array $link) use ($replace): string {
                [, $bang, $text, $destination, $title] = $link;

                return $bang . '[' . self::replaceLinks($text, $replace) . '](' . $replace($destination, '!' === $bang) . $title . ')';
            },
            $text,
        );

        if (null === $replaced) {
            $message = sprintf(
                'Could not read the links of a line (%s); shorten the line or split its links.',
                preg_last_error_msg(),
            );

            throw new RuntimeException($message);
        }

        return $replaced;
    }

    /**
     * Pass every line outside fenced code blocks through a callback, leaving the code as written.
     *
     * @param  string                   $markdown The page
     * @param  callable(string): string $visit    Returns the new line
     * @return string                   The page with each prose line replaced
     */
    private static function walk(string $markdown, callable $visit): string
    {
        $lines = explode("\n", $markdown);
        $fence = null;

        foreach ($lines as $index => $line) {
            if (null !== $fence) {
                if (1 === preg_match(self::FENCE, $line, $matches) && self::closes($fence, $matches[1])) {
                    $fence = null;
                }

                continue;
            }

            if (1 === preg_match(self::FENCE, $line, $matches)) {
                $fence = $matches[1];

                continue;
            }

            $lines[$index] = $visit($line);
        }

        return implode("\n", $lines);
    }
}
