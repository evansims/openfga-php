<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tests\Tools\TemporaryDirectories;
use OpenFGA\Tools\Wiki\WikiBuilder;
use RuntimeException;

use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function scandir;

require_once __DIR__ . '/../../../tools/wiki/load.php';

/**
 * Creates a small repository, its wiki navigation and a builder for them.
 *
 * @return array{root: string, output: string, builder: WikiBuilder} The repository root, the output path the build may
 *                                                                   create and the builder
 */
function wikiSite(): array
{
    $root = TemporaryDirectories::withFiles([
        'docs/README.md' => "<div>Docs</div>\n\n- [Introduction](Getting%20Started/Introduction.md)\n",
        'docs/Getting Started/Introduction.md' => "# Introduction\n\nRead [the API](../API/README.md).\n\n"
            . "## Quickstart\n\n[Snippet](../../examples/snippets/hello.php)\n",
        'docs/API/README.md' => "# API\n\n- [Store](./Models/Store.md)\n\n---\n\n[Home](../README.md)\n",
        'docs/API/Models/Store.md' => "# Store\n\n## Methods\n\n[Index](../README.md)\n",
        'examples/snippets/hello.php' => "<?php\necho 'hello';\n",
    ]);
    $navigation = TemporaryDirectories::withFiles(['_Sidebar.md' => "- [Home](Home)\n- [Store](API-Models-Store)\n"]);

    return [
        'root' => $root,
        'output' => TemporaryDirectories::create() . '/wiki',
        'builder' => new WikiBuilder($root, $navigation, '1.7.0'),
    ];
}

describe('WikiBuilder', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('writes one flat page per docs file, plus the navigation pages', function (): void {
        ['output' => $output, 'builder' => $builder] = wikiSite();

        expect($builder->build($output))->toBe(5);
        expect(scandir($output))
            ->toBe(['.', '..', 'API-Models-Store.md', 'API-README.md', 'Home.md', 'Introduction.md', '_Sidebar.md']);
    });

    it('converts links, expands snippets, drops titles and spaces headers', function (): void {
        ['output' => $output, 'builder' => $builder] = wikiSite();

        $builder->build($output);

        expect(file_get_contents($output . '/Home.md'))
            ->toBe("<div>Docs</div>\n\n- [Introduction](Introduction)\n");
        expect(file_get_contents($output . '/Introduction.md'))->toBe(
            "\nRead [the API](API-README).\n\n\n<p><br /></p>\n\n## Quickstart\n\n```php\n<?php\necho 'hello';\n```\n",
        );
        expect(file_get_contents($output . '/API-Models-Store.md'))
            ->toBe("\n\n<p><br /></p>\n\n## Methods\n\n[Index](API-README)\n");
        expect(file_get_contents($output . '/_Sidebar.md'))
            ->toBe("- [Home](Home)\n- [Store](API-Models-Store)\n");
    });

    it('keeps the end of a page after a horizontal rule', function (): void {
        ['output' => $output, 'builder' => $builder] = wikiSite();

        $builder->build($output);

        expect(file_get_contents($output . '/API-README.md'))
            ->toBe("\n- [Store](API-Models-Store)\n\n---\n\n[Home](Home)\n");
    });

    it('refuses an output directory that is not empty', function (): void {
        ['output' => $output, 'builder' => $builder] = wikiSite();

        mkdir($output, 0o777, true);
        file_put_contents($output . '/Stale.md', 'stale');

        $builder->build($output);
    })->throws(RuntimeException::class, 'is not empty');

    it('refuses an output path that is a file', function (): void {
        ['output' => $output, 'builder' => $builder] = wikiSite();

        file_put_contents($output, 'file');

        $builder->build($output);
    })->throws(RuntimeException::class, 'is a file');

    it('refuses two docs files that become one page', function (): void {
        ['root' => $root, 'output' => $output, 'builder' => $builder] = wikiSite();

        mkdir($root . '/docs/Features');
        file_put_contents($root . '/docs/Features/Introduction.md', "# Again\n");

        $builder->build($output);
    })->throws(RuntimeException::class, 'both become the wiki page Introduction');

    it('refuses a docs link to a page that does not exist', function (): void {
        ['root' => $root, 'output' => $output, 'builder' => $builder] = wikiSite();

        file_put_contents($root . '/docs/API/Models/Store.md', "[Gone](./Gone.md)\n");

        $builder->build($output);
    })->throws(
        RuntimeException::class,
        'docs/API/Models/Store.md links to docs/API/Models/Gone.md, which does not exist',
    );

    it('stops the build when a page has a line too long to read for links', function (): void {
        ['root' => $root, 'output' => $output, 'builder' => $builder] = wikiSite();
        $destination = '(' . str_repeat('(', 100000) . str_repeat(')', 100000) . ')';
        file_put_contents($root . '/docs/Long.md', "# Long\n\n[Long]{$destination}\n");

        expect(fn (): int => $builder->build($output))
            ->toThrow(RuntimeException::class, 'docs/Long.md: Could not read the links of a line (');
        expect($output)->not->toBeDirectory();
    });
});
