<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function array_keys;
use function bin2hex;
use function dirname;
use function file_put_contents;
use function is_dir;
use function mkdir;
use function random_bytes;
use function rmdir;
use function sys_get_temp_dir;
use function unlink;

/**
 * Creates throwaway directories for the tools' tests and removes them afterwards.
 *
 * Every directory created here is remembered until it is removed, so an afterEach hook can call removeAll() to clean
 * up whatever a test left behind, even when the test failed halfway.
 */
final class TemporaryDirectories
{
    /**
     * @var array<string, true>
     */
    private static array $created = [];

    /**
     * Create an empty directory under the system temporary directory.
     *
     * @return string The absolute path of the new directory
     */
    public static function create(): string
    {
        $directory = sys_get_temp_dir() . '/openfga-tools-test-' . bin2hex(random_bytes(8));
        mkdir($directory, 0o777, true);
        self::$created[$directory] = true;

        return $directory;
    }

    /**
     * Delete a directory and everything in it, following no symbolic link.
     *
     * @param string $directory The directory to delete
     */
    public static function remove(string $directory): void
    {
        unset(self::$created[$directory]);

        if (! is_dir($directory)) {
            return;
        }

        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($entries as $_) {
            if ($entries->isDir() && ! $entries->isLink()) {
                rmdir($entries->getPathname());
            } else {
                unlink($entries->getPathname());
            }
        }

        rmdir($directory);
    }

    /**
     * Delete every directory created here that is still present.
     */
    public static function removeAll(): void
    {
        foreach (array_keys(self::$created) as $directory) {
            self::remove($directory);
        }
    }

    /**
     * Create a directory holding the given files.
     *
     * @param  array<string, string> $files The contents of each file, keyed by its relative path, such as docs/README.md
     * @return string                The absolute path of the new directory
     */
    public static function withFiles(array $files): string
    {
        $root = self::create();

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
