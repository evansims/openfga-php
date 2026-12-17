<?php

declare(strict_types=1);

namespace OpenFGA\Tools\Wiki;

use RuntimeException;

use function array_map;
use function array_pop;
use function dirname;
use function explode;
use function implode;
use function is_dir;
use function is_file;
use function preg_match;
use function preg_replace;
use function rawurldecode;
use function rawurlencode;
use function str_ends_with;
use function str_starts_with;
use function strpos;
use function substr;

/**
 * Rewrites the relative links of a docs/ page for the flat wiki.
 *
 * Each relative destination is resolved against the folder of the page that
 * holds it. A docs/ Markdown file becomes the name of its wiki page; any other
 * repository path becomes a GitHub URL at the release tag, in the tree form
 * for a directory and the raw form for an image. Anchors are kept, and
 * absolute URLs, mail links and anchor-only links are left alone.
 */
final readonly class LinkConverter
{
    private const string BACKSLASH_ESCAPE = '/\\\\([!-\/:-@\[-`{-~])/';

    private const string REPOSITORY_URL = 'https://github.com/evansims/openfga-php';

    /**
     * @param string                $repositoryRoot The repository's root directory, which holds docs/
     * @param array<string, string> $pages          The wiki page of each docs/ Markdown file, keyed by its docs/ path
     * @param string                $version        The released version that repository links point at, such as 1.7.0
     */
    public function __construct(
        private string $repositoryRoot,
        private array $pages,
        private string $version,
    ) {
    }

    /**
     * Rewrite every relative link and image of a page.
     *
     * @param string $markdown   The page
     * @param string $sourcePath The page's path relative to docs/, for example Features/Retries.md
     *
     * @throws RuntimeException When a link has an unencoded space, leaves the repository or names a
     *                          file that does not exist; the message lists every such link
     *
     * @return string The page with wiki links
     */
    public function convert(string $markdown, string $sourcePath): string
    {
        $problems = [];

        $converted = MarkdownLinks::replace(
            $markdown,
            function (string $destination, bool $isImage) use ($sourcePath, &$problems): string {
                try {
                    return $this->target($destination, $isImage, $sourcePath);
                } catch (RuntimeException $exception) {
                    $problems[] = $exception->getMessage();

                    return $destination;
                }
            },
        );

        if ([] !== $problems) {
            throw new RuntimeException(implode("\n", $problems));
        }

        return $converted;
    }

    /**
     * Normalise a path relative to the repository root, resolving its . and .. segments.
     *
     * @param  string      $path The path to normalise, for example docs/Features/../Essentials/Tuples.md
     * @return string|null The normalised path, or null when it climbs above the root
     */
    private static function normalise(string $path): ?string
    {
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ('' === $segment || '.' === $segment) {
                continue;
            }

            if ('..' === $segment) {
                if ([] === $segments) {
                    return null;
                }

                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    /**
     * Find the new destination of one link.
     *
     * @param string $destination The destination as written
     * @param bool   $isImage     Whether the link is an image
     * @param string $sourcePath  The page's path relative to docs/
     *
     * @throws RuntimeException When the link cannot be resolved
     */
    private function target(string $destination, bool $isImage, string $sourcePath): string
    {
        $source = "docs/{$sourcePath}";

        if (str_starts_with($destination, '<') && str_ends_with($destination, '>')) {
            $written = substr($destination, 1, -1);
        } elseif (1 === preg_match('/\s/', $destination)) {
            throw new RuntimeException("{$source}: {$destination} has a space; write it as %20.");
        } else {
            $written = $destination;
        }

        $hash = strpos($written, '#');
        $path = false === $hash ? $written : substr($written, 0, $hash);
        $anchor = false === $hash ? '' : substr($written, $hash);

        if ('' === $path || str_starts_with($path, '//') || 1 === preg_match('/^[a-z][a-z0-9+.-]*:/i', $path)) {
            return $destination;
        }

        $decoded = rawurldecode((string) preg_replace(self::BACKSLASH_ESCAPE, '$1', $path));
        $repositoryPath = self::normalise(
            str_starts_with($decoded, '/') ? $decoded : 'docs/' . dirname($sourcePath) . '/' . $decoded,
        );

        if (null === $repositoryPath) {
            throw new RuntimeException("{$source} links to {$path}, which points outside the repository.");
        }

        if (str_starts_with($repositoryPath, 'docs/') && str_ends_with($repositoryPath, '.md')) {
            $page = $this->pages[substr($repositoryPath, 5)] ?? null;

            if (null === $page) {
                throw new RuntimeException("{$source} links to {$repositoryPath}, which does not exist.");
            }

            return $page . $anchor;
        }

        $absolutePath = $this->repositoryRoot . '/' . $repositoryPath;

        $form = match (true) {
            is_dir($absolutePath) => 'tree',
            is_file($absolutePath) => $isImage ? 'raw' : 'blob',
            default => throw new RuntimeException("{$source} links to {$repositoryPath}, which does not exist."),
        };

        $encodedPath = implode('/', array_map(rawurlencode(...), explode('/', $repositoryPath)));

        $url = self::REPOSITORY_URL . "/{$form}/v{$this->version}";

        return ('' === $encodedPath ? $url : "{$url}/{$encodedPath}") . $anchor;
    }
}
