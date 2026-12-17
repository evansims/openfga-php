<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function bin2hex;
use function dirname;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sort;
use function str_ends_with;
use function strlen;
use function substr;
use function sys_get_temp_dir;
use function unlink;

/**
 * Builds throwaway directories of files for the wiki tool's tests.
 */
final class WikiFixture
{
    /**
     * Create an empty directory under the system temporary directory.
     *
     * @return string The absolute path of the new directory
     */
    public static function directory(): string
    {
        $directory = sys_get_temp_dir() . '/openfga-wiki-test-' . bin2hex(random_bytes(8));
        mkdir($directory, 0o777, true);

        return $directory;
    }

    /**
     * List the Markdown files under a repository's docs directory.
     *
     * @param  string       $root The repository root
     * @return list<string> Paths relative to docs/, for example API/Models/Store.md
     */
    public static function docsPaths(string $root): array
    {
        $paths = [];
        $docs = new RecursiveDirectoryIterator($root . '/docs', FilesystemIterator::SKIP_DOTS);
        $files = new RecursiveIteratorIterator($docs);

        foreach ($files as $file) {
            $path = (string) $file;

            if (str_ends_with($path, '.md')) {
                $paths[] = substr($path, strlen($root . '/docs/'));
            }
        }

        sort($paths);

        return $paths;
    }

    /**
     * Delete a directory and everything in it.
     *
     * @param string $directory The directory to delete
     */
    public static function remove(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($entries as $entry) {
            $entry->isDir() ? rmdir((string) $entry) : unlink((string) $entry);
        }

        rmdir($directory);
    }

    /**
     * Create a directory holding the given files.
     *
     * @param  array<string, string> $files The contents of each file, keyed by its relative path
     * @return string                The absolute path of the new directory
     */
    public static function repository(array $files): string
    {
        $root = self::directory();

        foreach ($files as $path => $contents) {
            $target = $root . '/' . $path;

            if (! is_dir(dirname($target))) {
                mkdir(dirname($target), 0o777, true);
            }

            file_put_contents($target, $contents);
        }

        return $root;
    }
}
