<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tests\Tools\TemporaryDirectories;
use OpenFGA\Tools\Wiki\{LinkConverter, WikiPages};
use RuntimeException;

require_once __DIR__ . '/../../../tools/wiki/load.php';

/**
 * Converts the links of a docs page for the wiki, in a repository with a few guides, API pages and other files.
 *
 * @param string $markdown The page content, such as '[Store](./Store.md)'
 * @param string $source   The page path relative to docs/, such as 'API/Models/README.md'
 *
 * @throws RuntimeException When a link cannot be converted
 *
 * @return string The page with its links converted
 */
function convertLinks(string $markdown, string $source): string
{
    $root = TemporaryDirectories::withFiles([
        'docs/README.md' => "# Docs\n",
        'docs/Getting Started/Introduction.md' => "# Introduction\n",
        'docs/Getting Started/Installation.md' => "# Installation\n",
        'docs/Features/Retries.md' => "# Retries\n",
        'docs/Features/Notes_(draft).md' => "# Notes\n",
        'docs/API/README.md' => "# API\n",
        'docs/API/Client.md' => "# Client\n",
        'docs/API/Models/README.md' => "# Models\n",
        'docs/API/Models/Store.md' => "# Store\n",
        'docs/API/Models/StoreInterface.md' => "# StoreInterface\n",
        'docs/API/Models/Collections/README.md' => "# Collections\n",
        'docs/API/AuthZen/AuthZen.md' => "# AuthZen\n",
        'docs/API/AuthZen/AuthZenInterface.md' => "# AuthZenInterface\n",
        'examples/README.md' => "# Examples\n",
        'examples/snippets/check.php' => "<?php\n",
        'src/Client.php' => "<?php\n",
        'CHANGELOG.md' => "# Changelog\n",
        '.github/openfga.png' => 'png',
    ]);
    $pages = WikiPages::names(WikiFixture::docsPaths($root));

    return (new LinkConverter($root, $pages, '1.7.0'))->convert($markdown, $source);
}

describe('LinkConverter', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('resolves an API link to a page in the same folder', function (): void {
        expect(convertLinks('[Store](./Store.md)', 'API/Models/README.md'))->toBe('[Store](API-Models-Store)');
        expect(convertLinks('[AuthZenInterface](AuthZenInterface.md)', 'API/AuthZen/AuthZen.md'))
            ->toBe('[AuthZenInterface](API-AuthZen-AuthZenInterface)');
    });

    it('resolves an API link to a parent folder', function (): void {
        expect(convertLinks('[Back](../README.md)', 'API/Models/Collections/README.md'))
            ->toBe('[Back](API-Models-README)');
        expect(convertLinks('[Client](../Client.md)', 'API/Models/Store.md'))->toBe('[Client](API-Client)');
        expect(convertLinks('[Store](../../Models/Store.md#methods)', 'API/Models/Collections/README.md'))
            ->toBe('[Store](API-Models-Store#methods)');
    });

    it('resolves an API link to a subfolder', function (): void {
        expect(convertLinks('[Collections](Collections/README.md)', 'API/Models/README.md'))
            ->toBe('[Collections](API-Models-Collections-README)');
        expect(convertLinks('[Store](./Models/Store.md)', 'API/README.md'))->toBe('[Store](API-Models-Store)');
    });

    it('resolves a guide link to another section and keeps its anchor', function (): void {
        $markdown = 'See [limits](../Features/Retries.md#limiting-the-number-of-retries).';

        expect(convertLinks($markdown, 'Getting Started/Installation.md'))
            ->toBe('See [limits](Retries#limiting-the-number-of-retries).');
        expect(convertLinks('[Store](../API/Models/Store.md)', 'Features/Retries.md'))
            ->toBe('[Store](API-Models-Store)');
    });

    it('resolves the home page links, written with %20 or in angle brackets', function (): void {
        expect(convertLinks('- [Introduction](Getting%20Started/Introduction.md)<br />', 'README.md'))
            ->toBe('- [Introduction](Introduction)<br />');
        expect(convertLinks('[Installation](<Getting Started/Installation.md>)', 'README.md'))
            ->toBe('[Installation](Installation)');
        expect(convertLinks('[Back](../README.md)', 'Features/Retries.md'))->toBe('[Back](Home)');
    });

    it('resolves a destination whose parentheses are escaped with a backslash', function (): void {
        expect(convertLinks('[Notes](Notes_\\(draft\\).md)', 'Features/Retries.md'))->toBe('[Notes](Notes_(draft))');
        expect(convertLinks('[Notes](../Features/Notes_\\(draft\\).md#top)', 'Getting Started/Installation.md'))
            ->toBe('[Notes](Notes_(draft)#top)');
    });

    it('links a repository file outside docs to GitHub at the release tag', function (): void {
        expect(convertLinks('[changes](../../CHANGELOG.md)', 'Features/Retries.md'))
            ->toBe('[changes](https://github.com/evansims/openfga-php/blob/v1.7.0/CHANGELOG.md)');
        expect(convertLinks('[source](../../src/Client.php#L10)', 'Features/Retries.md'))
            ->toBe('[source](https://github.com/evansims/openfga-php/blob/v1.7.0/src/Client.php#L10)');
        expect(convertLinks('[snippet](../../examples/snippets/check.php)', 'Getting Started/Introduction.md'))
            ->toBe('[snippet](https://github.com/evansims/openfga-php/blob/v1.7.0/examples/snippets/check.php)');
    });

    it('links a repository directory with the tree form', function (): void {
        expect(convertLinks('[examples](../../examples/)', 'Features/Retries.md'))
            ->toBe('[examples](https://github.com/evansims/openfga-php/tree/v1.7.0/examples)');
        expect(convertLinks('[examples](../../examples)', 'Features/Retries.md'))
            ->toBe('[examples](https://github.com/evansims/openfga-php/tree/v1.7.0/examples)');
    });

    it('links an image to the raw file', function (): void {
        expect(convertLinks('![logo](../.github/openfga.png "OpenFGA")', 'README.md'))
            ->toBe('![logo](https://github.com/evansims/openfga-php/raw/v1.7.0/.github/openfga.png "OpenFGA")');
    });

    it('resolves a link inside an image link and the image inside it', function (): void {
        expect(convertLinks('[![logo](../.github/openfga.png)](Features/Retries.md)', 'README.md'))
            ->toBe('[![logo](https://github.com/evansims/openfga-php/raw/v1.7.0/.github/openfga.png)](Retries)');
    });

    it('keeps links whose text holds inline code', function (): void {
        $markdown = 'Returns [`Store`](Store.md) or [`StoreInterface`](./StoreInterface.md).';

        expect(convertLinks($markdown, 'API/Models/README.md'))
            ->toBe('Returns [`Store`](API-Models-Store) or [`StoreInterface`](API-Models-StoreInterface).');
    });

    it('leaves absolute URLs, mail links and anchors alone', function (): void {
        $markdown = "[docs](https://openfga.dev/docs) [mail](mailto:a@example.com)\n"
            . "[up](#methods) [web](//example.com/a.md)\n";

        expect(convertLinks($markdown, 'API/Models/Store.md'))->toBe($markdown);
    });

    it('leaves fenced code blocks and inline code alone', function (): void {
        $markdown = "Text\n\n```markdown\n[Store](./Store.md)\n[Missing](Missing.md)\n```\n\n"
            . "~~~\n[x](y.md)\n~~~\n\nUse `[Store](Store.md)` here.\n";

        expect(convertLinks($markdown, 'API/Models/README.md'))->toBe($markdown);
    });

    it('refuses a link to a docs page that does not exist', function (): void {
        convertLinks("Line\n[Gone](./Gone.md#top)\n", 'API/Models/README.md');
    })->throws(
        RuntimeException::class,
        'docs/API/Models/README.md links to docs/API/Models/Gone.md, which does not exist',
    );

    it('refuses a link to a repository path that does not exist', function (): void {
        convertLinks('[gone](../../src/Gone.php)', 'Features/Retries.md');
    })->throws(RuntimeException::class, 'docs/Features/Retries.md links to src/Gone.php, which does not exist');

    it('refuses a link that leaves the repository', function (): void {
        convertLinks('[out](../../../outside.md)', 'Features/Retries.md');
    })->throws(RuntimeException::class, 'outside the repository');

    it('refuses a destination with an unencoded space', function (): void {
        convertLinks('[Introduction](Getting Started/Introduction.md)', 'README.md');
    })->throws(RuntimeException::class, 'Getting Started/Introduction.md has a space');

    it('reports every problem in a page at once', function (): void {
        expect(fn (): string => convertLinks("[a](A.md)\n[b](B.md)\n", 'Features/Retries.md'))
            ->toThrow(RuntimeException::class, 'docs/Features/A.md')
            ->toThrow(RuntimeException::class, 'docs/Features/B.md');
    });
});
