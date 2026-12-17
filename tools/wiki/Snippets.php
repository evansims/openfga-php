<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use RuntimeException;

use function array_slice;
use function file_get_contents;
use function implode;
use function is_file;
use function max;
use function preg_match;
use function preg_quote;
use function strrpos;
use function substr;

/**
 * Expands the snippet references of a guide into code blocks.
 *
 * A line that holds only [Snippet](../../examples/snippets/file.php) or
 * <!-- snippet: file.php --> becomes a code block with the file's code. A
 * #region takes the lines between the region's example: and end-example:
 * markers, and #intro the lines before the first region. A :range such as
 * :3-8, :3-, :-8 or :3 then narrows the code to those lines. A line holding
 * only <!-- spacer --> becomes a break.
 */
final readonly class Snippets
{
    private const string COMMENT = '/^\s*<!--\s+snippet:\s+([^\s:]+)(?::(\d+(?:-\d*)?|-\d+))?\s+-->\s*$/';

    private const string COMMENT_WITH_REGION = '/^\s*<!--\s+snippet:\s+([^\s:#]+)#([^\s:]+)'
        . '(?::(\d+(?:-\d*)?|-\d+))?\s+-->\s*$/';

    private const string LINK = '/^\[Snippet\]\((?:\.\.\/)*examples\/snippets\/([^\\\\):#]+)(?:#([^\\\\):]+))?'
        . '(?::(\d+(?:-\d*)?|-\d+))?\)$/';

    private const string REGION_MARKER = '/^\s*(?:\/\/|#|\/\*)\s*example:\s*\S+\s*$/';

    private const string SPACER = '/^\s*<!--\s+spacer\s+-->\s*$/';

    /**
     * @param string $directory The snippets directory, examples/snippets in the repository
     */
    public function __construct(private string $directory)
    {
    }

    /**
     * Replace every snippet reference and spacer of a page.
     *
     * @param string $markdown The page
     *
     * @throws RuntimeException When a snippet file or region does not exist
     *
     * @return string The page with code blocks in place of the references
     */
    public function expand(string $markdown): string
    {
        $output = [];

        foreach (WikiText::lines($markdown) as $line) {
            if (1 === preg_match(self::LINK, $line, $matches)) {
                $block = $this->codeBlock($matches[1], $matches[2] ?? '', $matches[3] ?? '');
            } elseif (1 === preg_match(self::COMMENT_WITH_REGION, $line, $matches)) {
                $block = $this->codeBlock($matches[1], $matches[2], $matches[3] ?? '');
            } elseif (1 === preg_match(self::COMMENT, $line, $matches)) {
                $block = $this->codeBlock($matches[1], '', $matches[2] ?? '');
            } elseif (1 === preg_match(self::SPACER, $line)) {
                $block = ['<p><br /></p>'];
            } else {
                $block = [$line];
            }

            foreach ($block as $blockLine) {
                $output[] = $blockLine;
            }
        }

        return WikiText::join($output);
    }

    /**
     * Keep the lines before the first region marker.
     *
     * @param  list<string> $lines The file's lines
     * @return list<string> The intro's lines, none when they are all empty
     */
    private static function intro(array $lines): array
    {
        $intro = [];

        foreach ($lines as $line) {
            if (1 === preg_match(self::REGION_MARKER, $line)) {
                break;
            }

            $intro[] = $line;
        }

        return '' === implode("\n", $intro) ? [] : $intro;
    }

    /**
     * Keep the lines of a range, the way sed, head and tail would.
     *
     * @param  list<string> $lines The lines
     * @param  string       $range For example 3-8, 3-, -8 or 3; empty for every line
     * @return list<string> The lines in the range
     */
    private static function range(array $lines, string $range): array
    {
        return match (true) {
            1 === preg_match('/^(\d+)-(\d+)$/', $range, $bounds) => (int) $bounds[2] < (int) $bounds[1]
                ? array_slice($lines, max((int) $bounds[1], 1) - 1, 1)
                : array_slice($lines, max((int) $bounds[1], 1) - 1, (int) $bounds[2] - max((int) $bounds[1], 1) + 1),
            1 === preg_match('/^(\d+)-$/', $range, $bounds) => array_slice($lines, max((int) $bounds[1], 1) - 1),
            1 === preg_match('/^-(\d+)$/', $range, $bounds) => array_slice($lines, 0, (int) $bounds[1]),
            1 === preg_match('/^(\d+)$/', $range, $bounds) => 0 === (int) $bounds[1]
                ? []
                : array_slice($lines, (int) $bounds[1] - 1, 1),
            default => $lines,
        };
    }

    /**
     * Keep the lines between a region's start and end markers.
     *
     * @param  list<string>      $lines  The file's lines
     * @param  string            $region The region name
     * @return list<string>|null The region's lines, none when they are all empty, or null when it has no start marker
     */
    private static function region(array $lines, string $region): ?array
    {
        $name = preg_quote($region, '/');
        $start = '/^\s*(?:\/\/|#|\/\*)\s*example:\s*' . $name . '\s*$/';
        $end = '/^\s*(?:\/\/|#|\/\*)\s*end-example:\s*' . $name . '\s*$/';
        $found = false;
        $content = [];

        foreach ($lines as $line) {
            if (1 === preg_match($start, $line)) {
                $found = true;

                continue;
            }

            if (1 === preg_match($end, $line)) {
                break;
            }

            if ($found) {
                $content[] = $line;
            }
        }

        if (! $found) {
            return null;
        }

        return '' === implode("\n", $content) ? [] : $content;
    }

    /**
     * Build the code block for one snippet reference.
     *
     * @param string $file   The file name under examples/snippets, for example queries-check.php
     * @param string $region The region name, intro, or empty for the whole file
     * @param string $range  The line range, or empty for every line
     *
     * @throws RuntimeException When the file or the region does not exist
     *
     * @return list<string> The lines of the code block, fences included
     */
    private function codeBlock(string $file, string $region, string $range): array
    {
        $path = $this->directory . '/' . $file;

        if (! is_file($path)) {
            throw new RuntimeException("examples/snippets/{$file} does not exist.");
        }

        $lines = WikiText::lines((string) file_get_contents($path));

        if ('intro' === $region) {
            $lines = self::intro($lines);
        } elseif ('' !== $region) {
            $lines = self::region($lines, $region)
                ?? throw new RuntimeException("examples/snippets/{$file} has no region {$region}.");
        }

        $dot = strrpos($file, '.');
        $extension = false === $dot ? $file : substr($file, $dot + 1);

        return ['```' . $extension, ...self::range($lines, $range), '```'];
    }
}
