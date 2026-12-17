<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tools\Wiki\WikiBuilder;
use RuntimeException;

use function dirname;
use function file_get_contents;
use function file_put_contents;
use function mkdir;
use function scandir;

require_once __DIR__ . '/../../../tools/wiki/load.php';

describe('WikiBuilder', function (): void {
    beforeEach(function (): void {
        $this->root = WikiFixture::repository([
            'docs/README.md' => "<div>Docs</div>\n\n- [Introduction](Getting%20Started/Introduction.md)\n",
            'docs/Getting Started/Introduction.md' => "# Introduction\n\nRead [the API](../API/README.md).\n\n"
                . "## Quickstart\n\n[Snippet](../../examples/snippets/hello.php)\n",
            'docs/API/README.md' => "# API\n\n- [Store](./Models/Store.md)\n\n---\n\n[Home](../README.md)\n",
            'docs/API/Models/Store.md' => "# Store\n\n## Methods\n\n[Index](../README.md)\n",
            'examples/snippets/hello.php' => "<?php\necho 'hello';\n",
        ]);
        $this->navigation = WikiFixture::repository(['_Sidebar.md' => "- [Home](Home)\n- [Store](API-Models-Store)\n"]);
        $this->output = WikiFixture::directory() . '/wiki';
        $this->builder = new WikiBuilder($this->root, $this->navigation, '1.7.0');
    });

    afterEach(function (): void {
        WikiFixture::remove($this->root);
        WikiFixture::remove($this->navigation);
        WikiFixture::remove(dirname($this->output));
    });

    it('writes one flat page per docs file, plus the navigation pages', function (): void {
        expect($this->builder->build($this->output))->toBe(5);
        expect(scandir($this->output))
            ->toBe(['.', '..', 'API-Models-Store.md', 'API-README.md', 'Home.md', 'Introduction.md', '_Sidebar.md']);
    });

    it('converts links, expands snippets, drops titles and spaces headers', function (): void {
        $this->builder->build($this->output);

        expect(file_get_contents($this->output . '/Home.md'))
            ->toBe("<div>Docs</div>\n\n- [Introduction](Introduction)\n");
        expect(file_get_contents($this->output . '/Introduction.md'))->toBe(
            "\nRead [the API](API-README).\n\n\n<p><br /></p>\n\n## Quickstart\n\n```php\n<?php\necho 'hello';\n```\n",
        );
        expect(file_get_contents($this->output . '/API-Models-Store.md'))
            ->toBe("\n\n<p><br /></p>\n\n## Methods\n\n[Index](API-README)\n");
        expect(file_get_contents($this->output . '/_Sidebar.md'))
            ->toBe("- [Home](Home)\n- [Store](API-Models-Store)\n");
    });

    it('keeps the end of a page after a horizontal rule', function (): void {
        $this->builder->build($this->output);

        expect(file_get_contents($this->output . '/API-README.md'))
            ->toBe("\n- [Store](API-Models-Store)\n\n---\n\n[Home](Home)\n");
    });

    it('refuses an output directory that is not empty', function (): void {
        mkdir($this->output, 0o777, true);
        file_put_contents($this->output . '/Stale.md', 'stale');

        $this->builder->build($this->output);
    })->throws(RuntimeException::class, 'is not empty');

    it('refuses an output path that is a file', function (): void {
        file_put_contents($this->output, 'file');

        $this->builder->build($this->output);
    })->throws(RuntimeException::class, 'is a file');

    it('refuses two docs files that become one page', function (): void {
        mkdir($this->root . '/docs/Features');
        file_put_contents($this->root . '/docs/Features/Introduction.md', "# Again\n");

        $this->builder->build($this->output);
    })->throws(RuntimeException::class, 'both become the wiki page Introduction');

    it('refuses a docs link to a page that does not exist', function (): void {
        file_put_contents($this->root . '/docs/API/Models/Store.md', "[Gone](./Gone.md)\n");

        $this->builder->build($this->output);
    })->throws(
        RuntimeException::class,
        'docs/API/Models/Store.md links to docs/API/Models/Gone.md, which does not exist',
    );
});
