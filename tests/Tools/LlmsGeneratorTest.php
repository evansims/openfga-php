<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use function array_diff_key;
use function basename;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function preg_match;
use function preg_match_all;
use function str_replace;

/**
 * Read the generator's source.
 *
 * @return string The contents of tools/llms-generator.php
 */
function llmsGeneratorSource(): string
{
    return (string) file_get_contents(dirname(__DIR__, 2) . '/tools/llms-generator.php');
}

/**
 * Create a project holding the repository's generator, its libraries, docs/README.md and every PHP snippet.
 *
 * @param  array<string, string> $replacements The contents of files to replace, keyed by their path in the project
 * @param  array<string, true>   $without      The paths of files to leave out
 * @return string                The project's root
 */
function llmsProject(array $replacements = [], array $without = []): string
{
    $repository = dirname(__DIR__, 2);
    $files = ['vendor/autoload.php' => "<?php\n"];
    $paths = ['tools/llms-generator.php', 'tools/release/ReleaseFiles.php', 'docs/README.md'];

    foreach (['tools/wiki', 'examples/snippets'] as $directory) {
        foreach ((array) glob("{$repository}/{$directory}/*.php") as $path) {
            $paths[] = $directory . '/' . basename((string) $path);
        }
    }

    foreach ($paths as $path) {
        $files[$path] = (string) file_get_contents("{$repository}/{$path}");
    }

    return TemporaryDirectories::withFiles(array_diff_key([...$files, ...$replacements], $without));
}

describe('llms.txt generator', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('fails when the project dependencies are not installed, so a release stops', function (): void {
        $root = TemporaryDirectories::withFiles([
            'tools/llms-generator.php' => llmsGeneratorSource(),
        ]);

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain("Run 'composer install' in the project root first.");
        expect($root . '/llms.txt')->not->toBeFile();
    });

    it('takes its examples from snippet files and regions that exist', function (): void {
        $root = llmsProject();

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);

        expect($result['output'])->toContain('LLMs.txt generation completed successfully!');
        expect($result['exitCode'])->toBe(0);

        $references = preg_match_all('/^\h*\[Snippet\]\(/m', llmsGeneratorSource());
        $llms = (string) file_get_contents($root . '/llms.txt');

        expect($references)->toBeGreaterThan(0);
        expect($llms)->not->toContain('[Snippet](');
        expect($llms)->not->toMatch('/^```php\n\s*```$/m');
        expect(preg_match_all('/^```php$/m', $llms))->toBe((int) $references + 1);
    });

    it('fails without writing llms.txt when a snippet file is missing', function (): void {
        $root = llmsProject(without: ['examples/snippets/queries-check.php' => true]);

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('examples/snippets/queries-check.php does not exist.');
        expect($root . '/llms.txt')->not->toBeFile();
    });

    it('fails without writing llms.txt when a snippet has lost its region', function (): void {
        $snippet = (string) file_get_contents(dirname(__DIR__, 2) . '/examples/snippets/queries-check.php');
        $root = llmsProject([
            'examples/snippets/queries-check.php' => str_replace('example: helper', 'example: renamed', $snippet),
        ]);

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('examples/snippets/queries-check.php has no region helper.');
        expect($root . '/llms.txt')->not->toBeFile();
    });

    it('fails without writing llms.txt when docs/README.md is missing', function (): void {
        $root = llmsProject(without: ['docs/README.md' => true]);

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('Failed to read docs/README.md');
        expect($root . '/llms.txt')->not->toBeFile();
    });

    it('hard-codes no PHP example but the Laravel one, whose syntax is valid', function (): void {
        $source = llmsGeneratorSource();

        expect(preg_match_all('/(?:`{3,}|~{3,})\h*php/i', $source))->toBe(1);
        expect(preg_match('/^\h*```php\n(.*?)^\h*```$/ms', $source, $block))->toBe(1);

        $code = $block[1] ?? '';
        expect($code)->toContain('$this->app->singleton(ClientInterface::class');

        $path = TemporaryDirectories::create() . '/laravel.php';
        file_put_contents($path, "<?php\n" . $code);
        $result = ToolProcess::run([PHP_BINARY, '-l', $path]);

        expect($result['output'])->toContain('No syntax errors detected');
        expect($result['exitCode'])->toBe(0);
    });
});
