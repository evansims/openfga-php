<?php

declare(strict_types=1);

/**
 * Checks that the links of the documentation, and of the source's docblocks, open.
 *
 * Run it with --help for its usage and exit codes.
 */

namespace OpenFGA\Tools;

use Exception;
use InvalidArgumentException;
use JsonException;
use OpenFGA\Tools\Wiki\{MarkdownLinks, WikiAnchors};
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RegexIterator;
use RuntimeException;

use function array_key_exists;
use function array_slice;
use function dirname;
use function in_array;
use function sprintf;

require_once __DIR__ . '/CommandLine.php';

require_once __DIR__ . '/wiki/load.php';

/**
 * Link checker for documentation and source code.
 *
 * @psalm-type LinkResult = array{file: string, link: string, type: string, status: string, message: string|null}
 */
final class LinkChecker
{
    /**
     * The options, each with an example of its value, or null for one that takes none.
     */
    public const array OPTIONS = [
        'exclude' => 'https://example.com*',
        'external' => null,
        'format' => 'json',
        'help' => null,
        'output' => 'report.json',
        'timeout' => '30',
        'user-agent' => 'docs-link-checker',
    ];

    private const BACKSLASH_ESCAPE = '/\\\\([!-\/:-@\[-`{-~])/';

    private const DEFAULT_TIMEOUT = 30;

    private const DEFAULT_USER_AGENT = 'OpenFGA-PHP-SDK-Link-Checker/1.0';

    private const HTML_LINK = '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>/';

    private const MARKDOWN_LINK = '/\[[^\]]*\]\((?|\s*(<(?:[^<>\n\\\\]|\\\\.)*>|(?&part)*+)(?:\s+(?&title))?\s*'
        . '|\s*((?&part)++(?:[ \t]+(?&part)++)+?)(?:\s+(?&title))?\s*)\)'
        . '(?(DEFINE)(?<part>[^\s()\\\\]|\\\\\S?+|\((?&part)*+\))'
        . '(?<title>"(?:[^"\\\\\n]|\\\\.)*"|\'(?:[^\'\\\\\n]|\\\\.)*\'|\((?:[^()\\\\\n]|\\\\.)*\)))/';

    private const array OUTPUT_FORMATS = ['json', 'table'];

    private const SEE_URL = '/@see\s+(https?:\/\/[^\s]+)/';

    private readonly bool $checkExternal;

    /**
     * @var list<string>
     */
    private readonly array $excludePatterns;

    private readonly ?string $outputFile;

    private readonly string $outputFormat;

    /**
     * @var list<string>
     */
    private readonly array $paths;

    private readonly int $timeout;

    private readonly string $userAgent;

    /**
     * The anchors of each Markdown page a link names, by the page's path.
     *
     * @var array<string, array<string, true>>
     */
    private array $anchors = [];

    /**
     * @var list<LinkResult>
     */
    private array $results = [];

    /**
     * @var array{total_links: int, valid_links: int, broken_links: int, skipped_links: int}
     */
    private array $stats = [
        'total_links' => 0,
        'valid_links' => 0,
        'broken_links' => 0,
        'skipped_links' => 0,
    ];

    /**
     * @param array<string, string> $options The options by name, as CommandLine::parse() returns them
     * @param list<string>          $paths   The files and directories to check, or none for docs/, src/ and README.md
     *
     * @throws InvalidArgumentException When an option's value is not one it takes, or a path does not exist
     */
    public function __construct(array $options = [], array $paths = [])
    {
        $timeout = $options['timeout'] ?? (string) self::DEFAULT_TIMEOUT;

        if (1 !== preg_match('/^[1-9]\d{0,5}$/', $timeout)) {
            throw new InvalidArgumentException("--timeout needs a number of seconds from 1, but was given {$timeout}");
        }

        $this->paths = [] === $paths ? ['docs/', 'src/', 'README.md'] : $paths;
        $this->checkExternal = isset($options['external']);
        $this->timeout = (int) $timeout;
        $this->excludePatterns = isset($options['exclude']) ? [$options['exclude']] : [
            'https://example.com*',
            'https://placeholder.com*',
            'http://localhost*',
        ];
        $this->outputFormat = $options['format'] ?? 'table';
        $this->outputFile = $options['output'] ?? null;
        $this->userAgent = $options['user-agent'] ?? self::DEFAULT_USER_AGENT;

        if (! in_array($this->outputFormat, self::OUTPUT_FORMATS, true)) {
            throw new InvalidArgumentException('Invalid output format. Use: ' . implode(', ', self::OUTPUT_FORMATS));
        }

        foreach ($this->paths as $path) {
            if (! file_exists($path)) {
                throw new InvalidArgumentException("{$path} does not exist");
            }
        }
    }

    /**
     * @throws JsonException
     * @throws RuntimeException When the Markdown links of a file cannot be read, or the report cannot be written
     */
    public function check(): int
    {
        // Only show header if not in JSON mode
        if ('json' !== $this->outputFormat) {
            echo "🔗 Documentation Link Checker\n";
            echo "=============================\n\n";
        }

        $this->scanFiles();
        $this->validateLinks();

        // For JSON format, output the JSON and exit early
        if ('json' === $this->outputFormat) {
            if (null === $this->outputFile) {
                fwrite(STDOUT, $this->formatAsJson());
            } else {
                $this->writeReport($this->outputFile, $this->formatAsJson());
            }

            return 0 < $this->stats['broken_links'] ? 1 : 0;
        }

        $this->outputResults();

        if (0 < $this->stats['broken_links']) {
            echo "\n❌ Found {$this->stats['broken_links']} broken links\n";

            return 1;
        }

        echo "\n✅ All links are valid!\n";

        return 0;
    }

    private function categorizeLink(string $link): string
    {
        if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://')) {
            return 'external';
        }

        if (str_contains($link, '#')) {
            return 'anchor';
        }

        return 'internal';
    }

    /**
     * Read the file path of a destination, without angle brackets, with backslash escapes removed and with %20 and
     * the like decoded.
     *
     * @param string $link
     */
    private function decodedPath(string $link): string
    {
        if (str_starts_with($link, '<') && str_ends_with($link, '>')) {
            $link = substr($link, 1, -1);
        }

        return rawurldecode((string) preg_replace(self::BACKSLASH_ESCAPE, '$1', $link));
    }

    /**
     * @param string $filePath
     *
     * @throws RuntimeException When the Markdown links of the file cannot be read, such as on a very long line
     */
    private function extractLinksFromFile(string $filePath): void
    {
        $content = file_get_contents($filePath);

        if (false === $content) {
            return;
        }

        $links = [];
        $workingDirectory = getcwd();
        $relativePath = false === $workingDirectory ? $filePath : str_replace($workingDirectory . '/', '', $filePath);

        $isMarkdown = str_ends_with($filePath, '.md');

        if ($isMarkdown) {
            $content = implode("\n", MarkdownLinks::prose($content));
        }

        // Extract markdown links: [text](url)
        if (false === preg_match_all(self::MARKDOWN_LINK, $content, $markdownMatches)) {
            $message = sprintf(
                'Could not read the Markdown links of %s (%s); shorten its longest line.',
                $relativePath,
                preg_last_error_msg(),
            );

            throw new RuntimeException($message);
        }

        $markdownUrls = $markdownMatches[1] ?? [];

        foreach ($markdownUrls as $url) {
            $url = trim($url);

            if ($isMarkdown || $this->isDestination($url)) {
                $links[] = $url;
            }
        }

        // Extract HTML links: <a href="url">
        preg_match_all(self::HTML_LINK, $content, $htmlMatches);
        $htmlUrls = $htmlMatches[1] ?? [];

        foreach ($htmlUrls as $url) {
            $links[] = trim($url);
        }

        // Leave out the links read above, so that none is counted twice
        $content = (string) preg_replace([self::MARKDOWN_LINK, self::HTML_LINK], '', $content);

        // Extract @see references in PHPDoc (only URLs, not class references)
        preg_match_all(self::SEE_URL, $content, $seeMatches);
        $seeUrls = $seeMatches[1] ?? [];

        foreach ($seeUrls as $url) {
            $links[] = trim($url);
        }

        $content = (string) preg_replace(self::SEE_URL, '', $content);

        // Extract raw URLs, outside indented and inline code
        foreach (explode("\n", $content) as $line) {
            if (1 === preg_match('/^    |`[^`]*`/', $line)) {
                continue;
            }

            preg_match_all('/https?:\/\/[^\s\)>\]]+/', $line, $urlMatches);
            $rawUrls = $urlMatches[0] ?? [];

            foreach ($rawUrls as $url) {
                $links[] = rtrim($url, '\'",;:.');
            }
        }

        foreach ($links as $link) {
            if (! $this->shouldExclude($link)) {
                $this->results[] = [
                    'file' => $relativePath,
                    'link' => $link,
                    'type' => $this->categorizeLink($link),
                    'status' => 'pending',
                    'message' => null,
                ];
                $this->stats['total_links']++;
            }
        }
    }

    /**
     * Read the status code of the last response, the one after every redirect.
     *
     * @param list<string> $headers The lines get_headers() returns, status lines included
     */
    private function finalStatusCode(array $headers): int
    {
        $statusCode = 0;

        foreach ($headers as $header) {
            if (1 === preg_match('/^HTTP\/\d+(?:\.\d+)?\s+(\d+)/', $header, $matches)) {
                $statusCode = (int) $matches[1];
            }
        }

        return $statusCode;
    }

    /**
     * @throws JsonException
     */
    private function formatAsJson(): string
    {
        return json_encode([
            'stats' => $this->stats,
            'results' => $this->results,
            'timestamp' => date('c'),
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    }

    private function formatAsTable(): string
    {
        $output = "# Link Validation Report\n\n";
        $output .= 'Generated: ' . date('Y-m-d H:i:s') . "\n\n";
        $output .= "## Summary\n\n";
        $output .= "- Total links: {$this->stats['total_links']}\n";
        $output .= "- Valid links: {$this->stats['valid_links']}\n";
        $output .= "- Broken links: {$this->stats['broken_links']}\n";
        $output .= "- Skipped links: {$this->stats['skipped_links']}\n\n";

        if (0 < $this->stats['broken_links']) {
            $output .= "## Broken Links\n\n";

            foreach ($this->results as $result) {
                if ('broken' === $result['status']) {
                    $output .= "- `{$result['link']}` in {$result['file']} - {$result['message']}\n";
                }
            }
        }

        return $output;
    }

    /**
     * Tell whether a file offers an anchor: a heading or <a id> of a Markdown page, or a region of a snippet.
     *
     * @param string $file
     * @param string $anchor The anchor without its #, for example quickstart
     */
    private function hasAnchor(string $file, string $anchor): bool
    {
        if (str_ends_with($file, '.md')) {
            $this->anchors[$file] ??= WikiAnchors::of((string) file_get_contents($file));

            return array_key_exists($anchor, $this->anchors[$file]);
        }

        if (! str_ends_with($file, '.php')) {
            return false;
        }

        $region = preg_quote($anchor, '/');

        return 'intro' === $anchor
            || 1 === preg_match("/^\\s*(?:\\/\\/|#|\\/\\*)\\s*example:\\s*{$region}\\s*$/m", (string) file_get_contents($file));
    }

    /**
     * Mark a link broken when its destination holds an unencoded space, which Markdown does not read as a link.
     *
     * @param LinkResult $result
     *
     * @param-out LinkResult $result
     */
    private function hasUnencodedSpace(array &$result): bool
    {
        if (str_starts_with($result['link'], '<') || 1 !== preg_match('/\s/', $result['link'])) {
            return false;
        }

        $result['status'] = 'broken';
        $result['message'] = 'Unencoded space in the link destination; write it as %20';
        $this->stats['broken_links']++;

        return true;
    }

    /**
     * Tell whether what stands where PHP source has a link's destination is one, and not the arguments of a call.
     *
     * @param string $text The text between the parentheses, for example https://openfga.dev or $response
     */
    private function isDestination(string $text): bool
    {
        return ! str_contains($text, '$') && 1 === preg_match('/[.\/#]/', $text);
    }

    /**
     * @throws RuntimeException When the report cannot be written
     */
    private function outputResults(): void
    {
        echo "\n📊 Link Validation Summary:\n";
        echo "  Total: {$this->stats['total_links']}\n";
        echo "  Valid: {$this->stats['valid_links']}\n";
        echo "  Broken: {$this->stats['broken_links']}\n";
        echo "  Skipped: {$this->stats['skipped_links']}\n";

        if (0 < $this->stats['broken_links']) {
            echo "\n💥 Broken Links:\n";

            foreach ($this->results as $result) {
                if ('broken' === $result['status']) {
                    fwrite(STDOUT, "  - {$result['link']} in {$result['file']} ({$result['message']})\n");
                }
            }
        }

        if (null !== $this->outputFile) {
            $this->writeReport($this->outputFile, $this->formatAsTable());
            fwrite(STDOUT, "\n📄 Report saved to: {$this->outputFile}\n");
        }
    }

    /**
     * @throws RuntimeException When the Markdown links of a file cannot be read
     */
    private function scanFiles(): void
    {
        foreach ($this->paths as $path) {
            if (is_file($path)) {
                $this->extractLinksFromFile($path);
            } elseif (is_dir($path)) {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
                $files = new RegexIterator($iterator, '/\.(md|php)$/');

                foreach ($files as $_) {
                    $realPath = $iterator->getRealPath();

                    if (false !== $realPath) {
                        $this->extractLinksFromFile($realPath);
                    }
                }
            }
        }

        if ('json' !== $this->outputFormat) {
            echo "📋 Found {$this->stats['total_links']} links to validate\n\n";
        }
    }

    private function shouldExclude(string $link): bool
    {
        foreach ($this->excludePatterns as $pattern) {
            if (fnmatch($pattern, $link)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Find the file a link names; a path that starts with / starts at the project root, as on GitHub.
     *
     * @param string $file The file that holds the link
     * @param string $path The decoded path of the link
     */
    private function targetPath(string $file, string $path): string
    {
        return str_starts_with($path, '/') ? '.' . $path : dirname($file) . '/' . $path;
    }

    /**
     * @param LinkResult $result
     *
     * @param-out LinkResult $result
     */
    private function validateAnchorLink(array &$result): void
    {
        if ($this->hasUnencodedSpace($result)) {
            return;
        }

        $link = $this->decodedPath($result['link']);
        [$filePart, $anchor] = explode('#', $link, 2) + [1 => ''];

        $targetFile = '' === $filePart ? $result['file'] : $this->targetPath($result['file'], $filePart);

        if (! file_exists($targetFile)) {
            $result['status'] = 'broken';
            $result['message'] = 'Target file not found';
            $this->stats['broken_links']++;

            return;
        }

        if ($this->hasAnchor($targetFile, $anchor)) {
            $result['status'] = 'valid';
            $this->stats['valid_links']++;
        } else {
            $result['status'] = 'broken';
            $result['message'] = 'Anchor not found';
            $this->stats['broken_links']++;
        }
    }

    /**
     * @param LinkResult $result
     *
     * @param-out LinkResult $result
     */
    private function validateExternalLink(array &$result): void
    {
        $context = stream_context_create([
            'http' => [
                'timeout' => $this->timeout,
                'user_agent' => $this->userAgent,
                'method' => 'HEAD',
                'ignore_errors' => true,
            ],
        ]);

        $headers = @get_headers($result['link'], false, $context);

        if (false === $headers) {
            $result['status'] = 'broken';
            $result['message'] = 'Failed to retrieve headers';
            $this->stats['broken_links']++;
        } else {
            $statusCode = $this->finalStatusCode($headers);

            if (200 <= $statusCode && 400 > $statusCode) {
                $result['status'] = 'valid';
                $this->stats['valid_links']++;
            } else {
                $result['status'] = 'broken';
                $result['message'] = "HTTP {$statusCode}";
                $this->stats['broken_links']++;
            }
        }
    }

    /**
     * @param LinkResult $result
     *
     * @param-out LinkResult $result
     */
    private function validateInternalLink(array &$result): void
    {
        if ($this->hasUnencodedSpace($result)) {
            return;
        }

        if (file_exists($this->targetPath($result['file'], $this->decodedPath($result['link'])))) {
            $result['status'] = 'valid';
            $this->stats['valid_links']++;
        } else {
            $result['status'] = 'broken';
            $result['message'] = 'File not found';
            $this->stats['broken_links']++;
        }
    }

    private function validateLinks(): void
    {
        foreach ($this->results as &$result) {
            switch ($result['type']) {
                case 'external':
                    if ($this->checkExternal) {
                        $this->validateExternalLink($result);
                    } else {
                        $result['status'] = 'skipped';
                        $result['message'] = 'External link checking disabled';
                        $this->stats['skipped_links']++;
                    }

                    break;

                case 'internal':
                    $this->validateInternalLink($result);

                    break;

                case 'anchor':
                    $this->validateAnchorLink($result);

                    break;

                default:
                    $result['status'] = 'unknown';
                    $result['message'] = 'Unknown link type';
                    $this->stats['skipped_links']++;
            }
        }
    }

    /**
     * @param string $file
     * @param string $report
     *
     * @throws RuntimeException When the report cannot be written
     */
    private function writeReport(string $file, string $report): void
    {
        if (false === @file_put_contents($file, $report)) {
            throw new RuntimeException("Could not write the report to {$file}");
        }
    }
}

// CLI execution
if (isset($argv[0]) && 'link-checker.php' === basename($argv[0])) {
    try {
        $commandLine = CommandLine::parse(array_slice($argv, 1), LinkChecker::OPTIONS);

        if (isset($commandLine['options']['help'])) {
            fwrite(STDOUT, <<<'HELP'
                Usage: php tools/link-checker.php [options] [paths...]

                Checks the links of the Markdown and PHP files in docs/, src/ and README.md, or in the files and
                directories you name: that a file exists, and that it has the anchor. It leaves out code, and skips
                external links without --external. Run it from the project root.

                Options:
                  --external           Request every external link too, which is slower
                  --timeout=30         Seconds to wait for an external link (default: 30)
                  --user-agent=name    User-Agent header to request external links with
                  --exclude=pattern    Leave out the links that match the pattern, such as 'https://example.com*',
                                       instead of those to example.com, placeholder.com and localhost
                  --format=json|table  Output format (default: table)
                  --output=file        Write the report to a file

                Exit codes: 0 when every checked link is valid, 1 when one is broken, 2 for an unknown option, a
                path that doesn't exist or a report that can't be written.

                HELP);

            exit(0);
        }

        exit((new LinkChecker($commandLine['options'], $commandLine['paths']))->check());
    } catch (Exception $e) {
        fwrite(STDOUT, '❌ Error: ' . $e->getMessage() . "\n");

        exit(2);
    }
}
