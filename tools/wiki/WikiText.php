<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use function array_pop;
use function count;
use function explode;
use function implode;

/**
 * Splits text into lines and joins them back the way the wiki build always has.
 */
final class WikiText
{
    /**
     * Join lines, ending each with a newline.
     *
     * @param  list<string> $lines The lines
     * @return string       The text, or an empty string for no lines
     */
    public static function join(array $lines): string
    {
        return [] === $lines ? '' : implode("\n", $lines) . "\n";
    }

    /**
     * Split text into lines, without the empty line after a final newline.
     *
     * @param  string       $text The text
     * @return list<string> Its lines
     */
    public static function lines(string $text): array
    {
        if ('' === $text) {
            return [];
        }

        $lines = explode("\n", $text);

        if ('' === $lines[count($lines) - 1]) {
            array_pop($lines);
        }

        return $lines;
    }
}
