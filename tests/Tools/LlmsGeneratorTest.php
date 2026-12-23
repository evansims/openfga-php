<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use FilesystemIterator;
use OpenFGA\Tools\Wiki\WikiPages;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function array_diff;
use function array_diff_key;
use function array_filter;
use function array_unique;
use function array_values;
use function basename;
use function count;
use function dirname;
use function file_get_contents;
use function file_put_contents;
use function glob;
use function preg_match;
use function preg_match_all;
use function str_ends_with;
use function str_replace;
use function str_starts_with;

require_once __DIR__ . '/../../tools/wiki/load.php';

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
 * Create a project holding the repository's generator, its libraries, docs/README.md, every PHP snippet and a few API pages.
 *
 * @param  array<string, string> $replacements The contents of files to replace, keyed by their path in the project
 * @param  array<string, true>   $without      The paths of files to leave out
 * @return string                The project's root
 */
function llmsProject(array $replacements = [], array $without = []): string
{
    $repository = dirname(__DIR__, 2);
    $contents = "<details>\n<summary>Contents</summary>\n</details>\n";
    $files = [
        'vendor/autoload.php' => "<?php\n",
        'docs/API/README.md' => "# OpenFGA SDK\n\nEvery namespace.\n\n**Total Components:** 1\n",
        'docs/API/Client.md' => "# Client\n\nAsks for R&amp;D's v1.1 answers, e.g. checks. Build it once.\n\n{$contents}",
        'docs/API/Gadgets/README.md' => "# Gadgets\n\n[API Documentation](../README.md) > Gadgets\n\nThe gadgets.\n",
        'docs/API/Gadgets/Alarm.md' => "# Alarm\n\nSounds an alarm\n\n{$contents}",
        'docs/API/Models/Store.md' => "# Store\n\nHolds tuples.\n\n{$contents}",
    ];
    $paths = ['tools/CommandLine.php', 'tools/llms-generator.php', 'tools/release/ReleaseFiles.php', 'docs/README.md'];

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

describe('llms.txt', function (): void {
    it('links every API page, and only pages the wiki has', function (): void {
        $repository = dirname(__DIR__, 2);
        $paths = [];
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($repository . '/docs', FilesystemIterator::SKIP_DOTS),
        );

        foreach ($files as $_) {
            if (str_ends_with($files->getSubPathname(), '.md')) {
                $paths[] = $files->getSubPathname();
            }
        }

        $pages = array_values(WikiPages::names($paths));
        preg_match_all(
            '~\]\(https://github\.com/evansims/openfga-php/wiki/([^)#]+)~',
            (string) file_get_contents($repository . '/llms.txt'),
            $links,
        );
        $linked = $links[1] ?? [];
        $apiPages = array_filter($pages, static fn (string $page): bool => str_starts_with($page, 'API-'));

        expect(array_values(array_diff($linked, $pages)))->toBe([]);
        expect(array_values(array_diff($apiPages, $linked)))->toBe([]);
        expect($linked)->toHaveCount(count(array_unique($linked)));
    });
});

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

    it('refuses arguments, and prints its usage with --help, without writing llms.txt', function (): void {
        $root = llmsProject();

        $unknown = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php', '--check'], $root);
        $path = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php', 'docs/'], $root);
        $help = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php', '--help'], $root);

        expect($unknown['exitCode'])->toBe(1)
            ->and($unknown['output'])->toContain('--check is not an option of this tool')
            ->and($path['exitCode'])->toBe(1)
            ->and($path['output'])->toContain('This tool takes no path')
            ->and($help['exitCode'])->toBe(0)
            ->and($help['output'])->toStartWith('Usage: php tools/llms-generator.php')
            ->and($root . '/llms.txt')->not->toBeFile();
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

    it('lists what applications use first and every other namespace under Optional, last', function (): void {
        $root = llmsProject();
        ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);
        $wiki = 'https://github.com/evansims/openfga-php/wiki';

        expect((string) file_get_contents($root . '/llms.txt'))->toEndWith(<<<MD
            ### OpenFGA

            - [Overview]({$wiki}/API-README): Every namespace.
            - [Client]({$wiki}/API-Client): Asks for R&D's v1.1 answers, e.g. checks.

            ### OpenFGA\\Models

            - [Store]({$wiki}/API-Models-Store): Holds tuples.

            ## Optional

            ### OpenFGA\\Gadgets

            - [Overview]({$wiki}/API-Gadgets-README): The gadgets.
            - [Alarm]({$wiki}/API-Gadgets-Alarm): Sounds an alarm

            MD);
    });

    it('links the guides as lists, without the HTML of docs/README.md', function (): void {
        $root = llmsProject([
            'docs/README.md' => "<h1>SDK</h1>\n\n## Start\n\n- [Stores](Getting%20Started/Stores.md#ids)<br />\n  Keep apart.\n"
                . "- [API](API/Client.md)<br />\n  Look up.\n- [Site](https://openfga.dev/a.md)\n",
        ]);
        ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);
        $wiki = 'https://github.com/evansims/openfga-php/wiki';

        expect((string) file_get_contents($root . '/llms.txt'))->toContain(
            "## Guides\n\n### Start\n\n- [Stores]({$wiki}/Stores#ids): Keep apart.\n"
                . "- [API]({$wiki}/API-Client): Look up.\n- [Site](https://openfga.dev/a.md)\n\n## Quick",
        );
    });

    it('fails without writing llms.txt when an API page has no description', function (): void {
        $root = llmsProject(['docs/API/Models/Store.md' => "# Store\n\n<details>\n</details>\n\nNot a description.\n"]);

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('docs/API/Models/Store.md has no description.');
        expect($root . '/llms.txt')->not->toBeFile();
    });

    it('fails without writing llms.txt when the API reference is missing', function (): void {
        $root = llmsProject(without: [
            'docs/API/README.md' => true,
            'docs/API/Client.md' => true,
            'docs/API/Gadgets/README.md' => true,
            'docs/API/Gadgets/Alarm.md' => true,
            'docs/API/Models/Store.md' => true,
        ]);

        $result = ToolProcess::run([PHP_BINARY, $root . '/tools/llms-generator.php'], $root);

        expect($result['exitCode'])->toBe(1);
        expect($result['output'])->toContain('docs/API holds no page. Run: php tools/docs/generate.php');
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
