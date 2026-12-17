<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

use function array_diff;
use function array_values;
use function basename;
use function count;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function implode;
use function is_dir;
use function mkdir;
use function scandir;
use function sort;
use function str_ends_with;
use function str_starts_with;
use function strlen;
use function strtolower;
use function substr;

/**
 * Builds the flat wiki pages from docs/.
 *
 * Every docs/ Markdown file becomes one page: a guide has its snippets
 * expanded, front matter at the top of a page and a title on its first line
 * are dropped, relative links become wiki links or GitHub URLs, and headers
 * are spaced out. The navigation pages, such as _Sidebar.md and _Footer.md,
 * are copied as they are.
 */
final readonly class WikiBuilder
{
    /**
     * @param string $repositoryRoot      The repository's root directory, which holds docs/ and examples/snippets/
     * @param string $navigationDirectory The directory of the navigation pages, which are already written as wiki pages
     * @param string $version             The released version that repository links point at, for example 1.7.0
     */
    public function __construct(
        private string $repositoryRoot,
        private string $navigationDirectory,
        private string $version,
    ) {
    }

    /**
     * Build every page into a directory.
     *
     * Nothing is written unless every page builds.
     *
     * @param string $outputDirectory A directory that is empty or does not exist yet
     *
     * @throws RuntimeException When the directory holds files, two files become one page, or a page
     *                          links to a file or snippet that does not exist; the message lists every problem
     *
     * @return int The number of pages written
     */
    public function build(string $outputDirectory): int
    {
        if (file_exists($outputDirectory) && ! is_dir($outputDirectory)) {
            throw new RuntimeException("{$outputDirectory} is a file. Build the wiki into a new or empty directory.");
        }

        if (is_dir($outputDirectory) && [] !== self::entries($outputDirectory)) {
            throw new RuntimeException("{$outputDirectory} is not empty. Build the wiki into a new or empty one.");
        }

        $pages = WikiPages::names($this->docsPaths());
        $converter = new LinkConverter($this->repositoryRoot, $pages, $this->version);
        $snippets = new Snippets($this->repositoryRoot . '/examples/snippets');
        $built = [];
        $problems = [];

        foreach ($pages as $docsPath => $page) {
            try {
                $built[$page . '.md'] = $this->page($docsPath, $converter, $snippets);
            } catch (RuntimeException $exception) {
                $problems[] = str_starts_with($exception->getMessage(), 'docs/')
                    ? $exception->getMessage()
                    : "docs/{$docsPath}: {$exception->getMessage()}";
            }
        }

        foreach ($this->navigationFiles() as $file) {
            $name = basename($file);

            foreach ($built as $builtName => $contents) {
                if (strtolower($builtName) === strtolower($name)) {
                    $problems[] = "The navigation page {$name} has the name of a docs page.";
                }
            }

            $built[$name] = (string) file_get_contents($file);
        }

        if ([] !== $problems) {
            throw new RuntimeException(implode("\n", $problems));
        }

        if (! is_dir($outputDirectory)) {
            mkdir($outputDirectory, 0o777, true);
        }

        foreach ($built as $name => $contents) {
            file_put_contents($outputDirectory . '/' . $name, $contents);
        }

        return count($built);
    }

    /**
     * List a directory's entries, without . and ..
     *
     * @param  string       $directory The directory
     * @return list<string> The entry names
     */
    private static function entries(string $directory): array
    {
        $entries = scandir($directory);

        return false === $entries ? [] : array_values(array_diff($entries, ['.', '..']));
    }

    /**
     * List the Markdown files under docs/.
     *
     * @return list<string> Paths relative to docs/, sorted, for example API/Models/Store.md
     */
    private function docsPaths(): array
    {
        $docs = $this->repositoryRoot . '/docs/';
        $paths = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($docs, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ($file instanceof SplFileInfo && str_ends_with($file->getPathname(), '.md')) {
                $paths[] = substr($file->getPathname(), strlen($docs));
            }
        }

        sort($paths);

        return $paths;
    }

    /**
     * List the navigation pages.
     *
     * @return list<string> Their paths, sorted
     */
    private function navigationFiles(): array
    {
        $files = glob($this->navigationDirectory . '/*.md');

        return false === $files ? [] : $files;
    }

    /**
     * Build one page.
     *
     * @param string        $docsPath  The file's path relative to docs/
     * @param LinkConverter $converter The link converter for every page
     * @param Snippets      $snippets  The snippet expander
     *
     * @throws RuntimeException When the page links to a file or snippet that does not exist
     *
     * @return string The page's Markdown
     */
    private function page(string $docsPath, LinkConverter $converter, Snippets $snippets): string
    {
        $markdown = (string) file_get_contents($this->repositoryRoot . '/docs/' . $docsPath);

        if (! str_starts_with($docsPath, 'API/')) {
            $markdown = $snippets->expand($markdown);
        }

        $markdown = WikiMarkdown::withoutLeadingTitle(WikiMarkdown::withoutFrontMatter($markdown));

        return WikiMarkdown::withHeaderSpacing($converter->convert($markdown, $docsPath));
    }
}
