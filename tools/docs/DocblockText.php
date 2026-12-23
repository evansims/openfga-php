<?php

declare(strict_types=1);

namespace OpenFGA\Tools;

use function array_filter;
use function array_map;
use function array_pop;
use function end;
use function explode;
use function implode;
use function ltrim;
use function min;
use function preg_match;
use function preg_replace;
use function rtrim;
use function str_repeat;
use function strlen;
use function strspn;
use function substr;
use function trim;

/**
 * Turns the text of a docblock into Markdown that keeps its paragraphs, lists, headings and code blocks.
 *
 * The lines of one paragraph or list item are joined, and a blank line is put around each block that needs one. An
 * indented code block is written with fences, so that every code block of a page can be found the same way.
 */
final class DocblockText
{
    /**
     * Matches a whole fenced code block, for use in a pattern with the m flag. Its fence is the first group.
     */
    public const string CODE_BLOCK = '^ *(`{3,}|~{3,})[^`\n]*\n(?:.*\n)*? *\1[`~]*$';

    /**
     * The spaces a line needs beyond the text around it to be code.
     */
    private const int CODE_INDENT = 4;

    /**
     * The indentation of the indented code block being read, or null outside one.
     */
    private ?int $code = null;

    /**
     * The fence that closes the code block being read, or null outside one.
     */
    private ?string $fence = null;

    /**
     * The column the text of the list item being read starts at, or 0 outside a list.
     */
    private int $listIndent = 0;

    /**
     * Whether the next line of text continues the last one.
     */
    private bool $open = false;

    /**
     * @var list<string>
     */
    private array $output = [];

    private function __construct()
    {
    }

    /**
     * Drop the indentation that every line with text shares.
     *
     * @param  list<string> $lines
     * @return list<string>
     */
    public static function dedent(array $lines): array
    {
        $indents = array_map(
            static fn (string $line): int => strlen($line) - strlen(ltrim($line)),
            array_filter($lines, static fn (string $line): bool => '' !== trim($line)),
        );
        $shared = [] === $indents ? 0 : min($indents);

        return array_map(static fn (string $line): string => '' === trim($line) ? '' : substr($line, $shared), $lines);
    }

    /**
     * Write the lines of a description as Markdown.
     *
     * @param list<string> $lines The lines without their comment marks, with the indentation that follows those
     */
    public static function format(array $lines): string
    {
        $text = new self;

        foreach ($lines as $line) {
            $text->add(rtrim($line));
        }

        return $text->finish();
    }

    /**
     * Write the description of a tag as Markdown, whatever column its continuation lines are aligned to.
     *
     * @param string $text The text after the tag's type and name
     */
    public static function formatTag(string $text): string
    {
        $lines = explode("\n", $text);
        $first = trim($lines[0]);
        unset($lines[0]);

        return self::format([$first, ...self::dedent([...$lines])]);
    }

    /**
     * Read the first paragraph of a formatted description, which is one line.
     *
     * @param string $description What format() returned
     */
    public static function summary(string $description): string
    {
        return explode("\n", $description, 2)[0];
    }

    /**
     * Add one line to the block it belongs to.
     *
     * @param string $line
     */
    private function add(string $line): void
    {
        if ($this->addCode($line)) {
            return;
        }

        if ('' === $line) {
            $this->endBlock();

            return;
        }

        $indent = strspn($line, ' ');

        if (! $this->open && $indent >= $this->listIndent + self::CODE_INDENT) {
            $this->endBlock();
            $this->code = $indent;
            $this->output[] = $this->listPadding() . '```';
            $this->addCode($line);
        } elseif (1 === preg_match('/^ *(`{3,}|~{3,})[^`]*$/', $line, $matches)) {
            $this->endBlock();
            $this->listIndent = min($this->listIndent, $indent);
            $this->fence = $matches[1];
            $this->output[] = $line;
        } elseif ('' !== $this->listMarker($line)) {
            $this->addListItem($line, strlen($this->listMarker($line)));
        } elseif (1 === preg_match('/^#{1,6}\s/', $line)) {
            $this->endBlock();
            $this->listIndent = 0;
            $this->output[] = $line;
            $this->endBlock();
        } else {
            $this->addText(ltrim($line), $indent);
        }
    }

    /**
     * Add a line to the code block being read, as written.
     *
     * @param  string $line
     * @return bool   False when the line is not part of a code block
     */
    private function addCode(string $line): bool
    {
        if (null !== $this->fence) {
            $this->output[] = $line;

            if (1 === preg_match("/^ *{$this->fence}[`~]*$/", $line)) {
                $this->fence = null;
                $this->endBlock();
            }

            return true;
        }

        $code = $this->code;

        if (null === $code) {
            return false;
        }

        if ('' === $line || strspn($line, ' ') >= $code) {
            $this->output[] = '' === $line ? '' : $this->listPadding() . substr($line, $code);

            return true;
        }

        $this->endIndentedCode();

        return false;
    }

    /**
     * Add the first line of a list item.
     *
     * @param string $line
     * @param int    $textIndent The column the item's text starts at
     */
    private function addListItem(string $line, int $textIndent): void
    {
        if (0 === $this->listIndent) {
            $this->endBlock();
        }

        $this->listIndent = $textIndent;
        $this->output[] = $line;
        $this->open = true;
    }

    /**
     * Add a line of text, to the paragraph or list item being read when there is one.
     *
     * @param string $text
     * @param int    $indent The spaces before the text
     */
    private function addText(string $text, int $indent): void
    {
        if ($this->open) {
            $this->output[] = (string) array_pop($this->output) . ' ' . $text;

            return;
        }

        $this->listIndent = min($this->listIndent, $indent);
        $this->output[] = $this->listPadding() . $text;
        $this->open = true;
    }

    /**
     * End the paragraph, list item or other block being read with a blank line.
     */
    private function endBlock(): void
    {
        $this->open = false;

        if ('' !== end($this->output)) {
            $this->output[] = '';
        }
    }

    /**
     * Close the indented code block being read, after its last line of code.
     */
    private function endIndentedCode(): void
    {
        while ('' === end($this->output)) {
            array_pop($this->output);
        }

        $this->code = null;
        $this->output[] = $this->listPadding() . '```';
        $this->endBlock();
    }

    /**
     * Close a code block the docblock leaves open, so it cannot take in the rest of the page, and join the lines.
     */
    private function finish(): string
    {
        if (null !== $this->code) {
            $this->endIndentedCode();
        }

        $fence = $this->fence;

        if (null !== $fence) {
            $this->output[] = $this->listPadding() . $fence;
        }

        return trim(implode("\n", $this->output), "\n");
    }

    /**
     * Read what comes before the text of a list item: its indentation, bullet or number, and the spaces after that.
     *
     * As in Markdown, a paragraph that wraps before a number and a full stop goes on, unless the number is 1.
     *
     * @param  string $line
     * @return string An empty string when the line starts no list item
     */
    private function listMarker(string $line): string
    {
        $marker = $this->open && 0 === $this->listIndent ? '[-*+]|1[.)]' : '[-*+]|\d{1,9}[.)]';

        return preg_replace("/^( *(?:{$marker})\\s+(?=\\S))?.*$/", '$1', $line) ?? '';
    }

    private function listPadding(): string
    {
        return str_repeat(' ', $this->listIndent);
    }
}
