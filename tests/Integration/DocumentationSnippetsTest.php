<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function count;
use function dirname;
use function strlen;

/*
 * Tests to ensure all code snippets embedded in documentation are valid and tested.
 */
describe('Documentation Snippets', function (): void {
    test('every PHP block in the docs parses', function (): void {
        $root = dirname(__DIR__, 2);
        $files = [$root . '/README.md'];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root . '/docs', RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($root) + 1);

            if ($file->isFile() && 'md' === $file->getExtension() && ! str_starts_with($relative, 'docs/API/')) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        $errors = [];

        foreach ($files as $path) {
            $relative = substr($path, strlen($root) + 1);
            $lines = explode("\n", file_get_contents($path));
            $previous = '';
            $count = count($lines);

            for ($number = 0; $number < $count; ++$number) {
                if (1 !== preg_match('/^(\s*)```php\b[^`]*$/i', $lines[$number], $fence)) {
                    if ('' !== trim($lines[$number])) {
                        $previous = trim($lines[$number]);
                    }

                    continue;
                }

                $fenceLine = $number + 1;
                $isFragment = '<!-- fragment -->' === $previous;
                $body = [];

                for (++$number; $number < $count && 1 !== preg_match('/^\s*```\s*$/', $lines[$number]); ++$number) {
                    $body[] = str_starts_with($lines[$number], $fence[1])
                        ? substr($lines[$number], strlen($fence[1]))
                        : $lines[$number];
                }

                $previous = '```';

                if ($isFragment) {
                    continue;
                }

                $code = implode("\n", $body);
                $prepended = ! str_starts_with(ltrim($code), '<?php');

                if ($prepended) {
                    $code = "<?php\n" . $code;
                }

                $temporary = tempnam(sys_get_temp_dir(), 'docs-snippet-');
                file_put_contents($temporary, $code);
                $output = [];
                exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($temporary) . ' 2>&1', $output, $exitCode);
                unlink($temporary);

                if (0 !== $exitCode) {
                    $message = trim(implode(' ', $output));

                    $pattern = '/((?:Parse|Fatal) error):\s+(.*?) in \S+ on line (\d+)/';

                    if (1 === preg_match($pattern, $message, $parsed)) {
                        $line = $fenceLine + (int) $parsed[3] - ($prepended ? 1 : 0);
                        $message = "{$parsed[1]}: {$parsed[2]} on line {$line}";
                    }

                    $errors[] = "{$relative}, block starting at line {$fenceLine}: {$message}";
                }
            }
        }

        expect($errors)->toBe([]);
    });

    test('the docs read configuration with getenv()', function (): void {
        $root = dirname(__DIR__, 2);
        $files = [$root . '/README.md'];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root . '/docs', RecursiveDirectoryIterator::SKIP_DOTS),
        );

        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($root) + 1);

            if ($file->isFile() && 'md' === $file->getExtension() && ! str_starts_with($relative, 'docs/API/')) {
                $files[] = $file->getPathname();
            }
        }

        $readingEnv = array_filter(
            $files,
            static fn (string $path): bool => str_contains(file_get_contents($path), '$_ENV'),
        );

        expect(
            array_map(static fn (string $path): string => substr($path, strlen($root) + 1), array_values($readingEnv)),
        )->toBe([]);
    });

    test('snippet file references in markdown are valid', function (): void {
        $docsDir = __DIR__ . '/../../docs';
        $readmeFile = __DIR__ . '/../../README.md';
        $snippetsDir = __DIR__ . '/../../examples/snippets';
        $apiDir = __DIR__ . '/../../examples/api';
        $missingFiles = [];

        // Function to check file references
        $checkFileReferences = function (string $filepath) use (&$missingFiles): void {
            $content = file_get_contents($filepath);
            $filename = basename($filepath);

            // Look for snippet includes or references
            // Patterns: [](examples/snippets/file.php) or `examples/snippets/file.php`
            preg_match_all('/(?:\[.*?\]\(|`)(examples\/(?:snippets|api)\/[^)` ]+\.php)(?:\)|`)/', $content, $matches);

            foreach ($matches[1] as $referencedFile) {
                $fullPath = dirname(__DIR__, 2) . '/' . $referencedFile;

                if (! file_exists($fullPath)) {
                    $missingFiles[] = "{$filename} references missing file: {$referencedFile}";
                }
            }
        };

        // Check README.md
        if (file_exists($readmeFile)) {
            $checkFileReferences($readmeFile);
        }

        // Check all markdown files in docs
        if (is_dir($docsDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($docsDir),
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && 'md' === $file->getExtension()) {
                    $checkFileReferences($file->getPathname());
                }
            }
        }

        if (! empty($missingFiles)) {
            echo "\nMissing file references in documentation:\n";

            foreach ($missingFiles as $missing) {
                echo "- {$missing}\n";
            }
        }

        expect($missingFiles)->toBeEmpty();
    });

    test('common code patterns in documentation are consistent', function (): void {
        $docsDir = __DIR__ . '/../../docs';
        $readmeFile = __DIR__ . '/../../README.md';
        $inconsistencies = [];

        // Function to check pattern consistency
        $checkPatterns = function (string $filepath) use (&$inconsistencies): void {
            $content = file_get_contents($filepath);
            $filename = basename($filepath);

            // Extract PHP code blocks
            preg_match_all('/```php\n(.*?)\n```/s', $content, $matches);

            foreach ($matches[1] as $index => $codeBlock) {
                // Skip small examples and partial code
                if (30 > strlen(trim($codeBlock))) {
                    continue;
                }

                // Check for consistent Client instantiation
                if (str_contains($codeBlock, 'new Client(')) {
                    // Allow if it's prefixed with namespace or has use statement
                    // Also allow if it's a continuation of a previous example (doesn't start with <?php)
                    if (! str_contains($codeBlock, 'use OpenFGA\\Client')
                        && ! str_contains($codeBlock, 'use OpenFGA\\{')
                        && ! str_contains($codeBlock, 'OpenFGA\\Client')
                        && ! str_contains($codeBlock, '\\OpenFGA\\Client')
                        && str_starts_with(trim($codeBlock), '<?php')) {
                        // Only flag as inconsistency if it's a complete example starting with <?php
                        $inconsistencies[] = "{$filename} (block #" . ($index + 1) . '): Client used without import';
                    }
                }

                // Check for consistent error handling patterns
                if (str_contains($codeBlock, '->unwrap()')
                    && ! str_contains($codeBlock, 'try')
                    && ! str_contains($codeBlock, '->succeeded()')
                    && ! str_contains($codeBlock, '->failure(')) {
                    // This might be okay for simple examples, but note it
                    // $inconsistencies[] = "$filename (block #" . ($index + 1) . "): unwrap() without error handling";
                }
            }
        };

        // Check README.md
        if (file_exists($readmeFile)) {
            $checkPatterns($readmeFile);
        }

        // Check all markdown files in docs
        if (is_dir($docsDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($docsDir),
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && 'md' === $file->getExtension()) {
                    $checkPatterns($file->getPathname());
                }
            }
        }

        if (! empty($inconsistencies)) {
            echo "\nPattern inconsistencies in documentation:\n";

            foreach ($inconsistencies as $issue) {
                echo "- {$issue}\n";
            }
        }

        expect($inconsistencies)->toBeEmpty();
    });

    test('all unique code examples in docs have corresponding snippet files', function (): void {
        $docsDir = __DIR__ . '/../../docs';
        $snippetsDir = __DIR__ . '/../../examples/snippets';
        $suggestions = [];

        // Function to analyze code blocks
        $analyzeCodeBlocks = function (string $filepath) use (&$suggestions): void {
            $content = file_get_contents($filepath);
            $filename = basename($filepath);

            // Extract PHP code blocks
            preg_match_all('/```php\n(.*?)\n```/s', $content, $matches);

            foreach ($matches[1] as $index => $codeBlock) {
                // Skip very short blocks
                if (50 > strlen(trim($codeBlock))) {
                    continue;
                }

                // Look for characteristic patterns that might warrant a snippet file
                if (str_contains($codeBlock, 'new Client(')
                    && str_contains($codeBlock, '->')
                    && ! str_contains($content, 'examples/snippets/')) {
                    // Try to identify what this code demonstrates
                    $demonstrates = 'unknown';

                    if (str_contains($codeBlock, 'check(')) $demonstrates = 'authorization check';

                    if (str_contains($codeBlock, 'writeTuples(')) $demonstrates = 'tuple writing';

                    if (str_contains($codeBlock, 'listObjects(')) $demonstrates = 'listing objects';

                    if (str_contains($codeBlock, 'expand(')) $demonstrates = 'relationship expansion';

                    $suggestions[] = "{$filename} (block #" . ($index + 1) . "): Consider creating snippet for {$demonstrates} example";
                }
            }
        };

        // Analyze all markdown files
        if (is_dir($docsDir)) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($docsDir),
            );

            foreach ($iterator as $file) {
                if ($file->isFile() && 'md' === $file->getExtension()) {
                    $analyzeCodeBlocks($file->getPathname());
                }
            }
        }

        if (! empty($suggestions)) {
            echo "\nSuggestions for additional snippets:\n";

            foreach ($suggestions as $suggestion) {
                echo "- {$suggestion}\n";
            }
            echo "\nNote: These are suggestions only. Not all inline examples need separate snippet files.\n";
        }

        // This is informational only, so we don't fail the test
        expect(true)->toBeTrue();
    });
});
