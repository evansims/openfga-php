<?php

declare(strict_types=1);

namespace OpenFGA\Tools;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;

use function array_map;
use function bin2hex;
use function count;
use function escapeshellarg;
use function exec;
use function explode;
use function file_get_contents;
use function file_put_contents;
use function implode;
use function is_dir;
use function is_file;
use function ltrim;
use function mkdir;
use function preg_match;
use function random_bytes;
use function rmdir;
use function sort;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function substr;
use function sys_get_temp_dir;
use function trim;
use function unlink;

/**
 * Checks that the PHP blocks of README.md and the guides under docs/ parse.
 *
 * A block after <!-- fragment --> is visibly partial, such as a class body, and is not checked. docs/API is
 * generated, so its blocks are not read.
 *
 * @psalm-type Block = array{file: string, line: int, code: string}
 */
final class PhpBlocks
{
    private const string ERROR = '/((?:Parse|Fatal) error):\s+(.*?) in (\S+) on line (\d+)/';

    private const string FENCE = '/^(\s*)```php\b[^`]*$/i';

    private const string FRAGMENT = '<!-- fragment -->';

    /**
     * Lint every block that is not marked as a fragment.
     *
     * @param string $root The directory that holds README.md and docs/
     *
     * @throws RuntimeException When a page cannot be read or a block cannot be written for the lint
     *
     * @return array{blocks: int, fragments: int, errors: list<string>} The blocks linted, the fragments left out, and
     *                                                                  one line for each block that does not parse
     */
    public static function check(string $root): array
    {
        $blocks = [];
        $fragments = 0;

        foreach (self::pages($root) as $page) {
            $markdown = file_get_contents($root . '/' . $page);

            if (false === $markdown) {
                throw new RuntimeException("Could not read {$page}");
            }

            ['blocks' => $found, 'fragments' => $marked] = self::read($page, $markdown);
            $blocks = [...$blocks, ...$found];
            $fragments += $marked;
        }

        return ['blocks' => count($blocks), 'fragments' => $fragments, 'errors' => self::lint($blocks)];
    }

    /**
     * Describe why PHP refused a block, with the line of the page rather than of the block.
     *
     * @param Block                                                             $block
     * @param array{0: string, 1: string, 2: string, 3: string, 4: string}|null $error What ERROR matched, or null when
     *                                                                                 PHP gave no reason
     */
    private static function describe(array $block, ?array $error): string
    {
        $reason = 'PHP could not check it';

        if (null !== $error) {
            $line = $block['line'] + (int) $error[4] - (self::opensPhp($block['code']) ? 0 : 1);
            $reason = "{$error[1]}: {$error[2]} on line {$line}";
        }

        return "{$block['file']}, block starting at line {$block['line']}: {$reason}";
    }

    /**
     * Run php -l once on a file for each block.
     *
     * @param list<Block> $blocks
     *
     * @throws RuntimeException When a block cannot be written
     *
     * @return list<string> One line for each block that does not parse
     */
    private static function lint(array $blocks): array
    {
        if ([] === $blocks) {
            return [];
        }

        $directory = sys_get_temp_dir() . '/docs-php-blocks-' . bin2hex(random_bytes(8));
        mkdir($directory);
        $files = [];

        try {
            foreach ($blocks as $index => $block) {
                $file = "{$directory}/{$index}.php";
                $code = (self::opensPhp($block['code']) ? '' : "<?php\n") . $block['code'];
                $files[$index] = $file;

                if (false === file_put_contents($file, $code)) {
                    throw new RuntimeException("Could not write {$file}");
                }
            }

            $command = [PHP_BINARY, '-n', '-d', 'display_errors=1', '-d', 'log_errors=0', '-l', ...$files];
            exec(implode(' ', array_map(escapeshellarg(...), $command)) . ' 2>&1', $output);
        } finally {
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }

            rmdir($directory);
        }

        $valid = [];
        $reasons = [];

        foreach ($output as $line) {
            if (1 === preg_match(self::ERROR, $line, $error)) {
                $reasons[$error[3]] ??= $error;
            } elseif (str_starts_with($line, 'No syntax errors detected in ')) {
                $valid[substr($line, strlen('No syntax errors detected in '))] = true;
            }
        }

        $errors = [];

        foreach ($files as $index => $file) {
            if (! isset($valid[$file])) {
                $errors[] = self::describe($blocks[$index], $reasons[$file] ?? null);
            }
        }

        return $errors;
    }

    /**
     * Tell whether a block has its own opening tag.
     *
     * @param string $code
     */
    private static function opensPhp(string $code): bool
    {
        return str_starts_with(ltrim($code), '<?php');
    }

    /**
     * List README.md and the Markdown files under docs/, without docs/API.
     *
     * @param  string       $root
     * @return list<string> Paths relative to the root, sorted
     */
    private static function pages(string $root): array
    {
        $pages = is_file($root . '/README.md') ? ['README.md'] : [];

        if (is_dir($root . '/docs')) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root . '/docs', FilesystemIterator::SKIP_DOTS),
            );

            foreach ($files as $_) {
                $page = 'docs/' . $files->getSubPathname();

                if (str_ends_with($page, '.md') && ! str_starts_with($page, 'docs/API/')) {
                    $pages[] = $page;
                }
            }
        }

        sort($pages);

        return $pages;
    }

    /**
     * Read the PHP blocks of one page.
     *
     * @param  string                                     $page
     * @param  string                                     $markdown
     * @return array{blocks: list<Block>, fragments: int}
     */
    private static function read(string $page, string $markdown): array
    {
        $blocks = [];
        $fragments = 0;
        $previous = '';
        $indent = '';
        $open = null;

        foreach (explode("\n", $markdown) as $index => $line) {
            if (null !== $open) {
                if (1 !== preg_match('/^\s*```\s*$/', $line)) {
                    $open['code'] .= (str_starts_with($line, $indent) ? substr($line, strlen($indent)) : $line) . "\n";

                    continue;
                }

                if (self::FRAGMENT === $previous) {
                    ++$fragments;
                } else {
                    $blocks[] = $open;
                }

                $open = null;
                $previous = '```';
            } elseif (1 === preg_match(self::FENCE, $line, $fence)) {
                [, $indent] = $fence;
                $open = ['file' => $page, 'line' => $index + 1, 'code' => ''];
            } elseif ('' !== trim($line)) {
                $previous = trim($line);
            }
        }

        if (null !== $open) {
            $blocks[] = $open;
        }

        return ['blocks' => $blocks, 'fragments' => $fragments];
    }
}
