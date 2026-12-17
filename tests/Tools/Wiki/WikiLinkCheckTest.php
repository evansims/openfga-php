<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tests\Tools\TemporaryDirectories;
use OpenFGA\Tools\Wiki\WikiLinkCheck;
use RuntimeException;

require_once __DIR__ . '/../../../tools/wiki/load.php';

describe('WikiLinkCheck', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('reports every relative link that does not name a built page', function (): void {
        $directory = TemporaryDirectories::withFiles([
            'Home.md' => "[Intro](Introduction) [Anchor](Introduction#quickstart)\n"
                . "[Here](#top) [Web](https://openfga.dev)\n"
                . "[Gone](Gone) [Spaced](Getting Started/Introduction) [Image](logo.png) [Old](Introduction.md)\n"
                . "```\n[Code](Nowhere)\n```\n",
            'Introduction.md' => "## Quickstart\n\n[Home](<Home>) [Encoded](Home%20Page)\n",
            '_Sidebar.md' => "- **[Helpers](API-Helpers)**\n- **[Home](Home)**\n",
        ]);

        $result = WikiLinkCheck::check($directory);

        expect($result['pages'])->toBe(3);
        expect($result['links'])->toBe(11);
        expect($result['broken'])->toBe([
            'Home.md: Gone does not name a page',
            'Home.md: Getting Started/Introduction has a space; write it as %20',
            'Home.md: logo.png does not name a page',
            'Home.md: Introduction.md does not name a page',
            'Introduction.md: Home%20Page does not name a page',
            '_Sidebar.md: API-Helpers does not name a page',
        ]);
    });

    it('rejects relative reference-style definitions and HTML links, which it does not convert', function (): void {
        $directory = TemporaryDirectories::withFiles([
            'Home.md' => "See [the store][store].\n\n[store]: Store.md\n[site]: https://openfga.dev\n"
                . "<a href=\"Introduction\">Intro</a> <img src='logo.png' /> <a href=\"#top\">Top</a>\n"
                . "<img src=\"https://openfga.dev/logo.png\" />\n"
                . "```html\n<a href=\"Nowhere\">x</a>\n[code]: Nowhere\n```\n"
                . "Use `<a href=\"Nowhere\">` here.\n",
            'Introduction.md' => "Intro\n",
        ]);

        expect(WikiLinkCheck::check($directory)['broken'])->toBe([
            'Home.md: [store]: Store.md is a reference-style link; write it inline',
            'Home.md: href="Introduction" is an HTML link; write it in Markdown',
            'Home.md: src="logo.png" is an HTML link; write it in Markdown',
        ]);
    });

    it('passes a directory whose links all resolve', function (): void {
        $directory = TemporaryDirectories::withFiles([
            'Home.md' => "[Intro](Introduction#quickstart)\n",
            'Introduction.md' => "## Quickstart\n\n[Home](Home)\n",
        ]);

        expect(WikiLinkCheck::check($directory)['broken'])->toBe([]);
    });

    it('reports an anchor that names no heading or HTML anchor of its page', function (): void {
        $directory = TemporaryDirectories::withFiles([
            'Home.md' => "## Local\n\n[Here](#local) [Top](#top) [Gone](#gone) [Page](Introduction#)\n"
                . "[Intro](Introduction#quickstart) [Again](Introduction#quickstart-1)\n"
                . "[Café](Introduction#caf%C3%A9)\n"
                . "[Custom](<Introduction#custom>) [Missing](Introduction#missing) [Case](Introduction#Quickstart)\n"
                . "[Code](Introduction#in-code)\n",
            'Introduction.md' => "## Quickstart\n\n## Quickstart\n\n## Café\n\n<a id=\"custom\"></a>\n"
                . "```\n## In code\n```\n",
        ]);

        $result = WikiLinkCheck::check($directory);

        expect($result['links'])->toBe(11);
        expect($result['broken'])->toBe([
            'Home.md: #gone names no heading or anchor on Home',
            'Home.md: Introduction#missing names no heading or anchor on Introduction',
            'Home.md: Introduction#Quickstart names no heading or anchor on Introduction',
            'Home.md: Introduction#in-code names no heading or anchor on Introduction',
        ]);
    });

    it('stops when a page has a line too long to read for links', function (): void {
        $destination = '(' . str_repeat('(', 100000) . str_repeat(')', 100000) . ')';
        $directory = TemporaryDirectories::withFiles([
            'Home.md' => "[Intro](Introduction)\n[Long]{$destination}\n",
            'Introduction.md' => "Intro\n",
        ]);

        expect(fn (): array => WikiLinkCheck::check($directory))
            ->toThrow(RuntimeException::class, 'Home.md: Could not read the links of a line (');
    });
});
