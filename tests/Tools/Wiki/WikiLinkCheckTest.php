<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tools\Wiki\WikiLinkCheck;

require_once __DIR__ . '/../../../tools/wiki/load.php';

describe('WikiLinkCheck', function (): void {
    beforeEach(function (): void {
        $this->directory = WikiFixture::repository([
            'Home.md' => "[Intro](Introduction) [Anchor](Introduction#quickstart)\n"
                . "[Here](#top) [Web](https://openfga.dev)\n"
                . "[Gone](Gone) [Spaced](Getting Started/Introduction) [Image](logo.png) [Old](Introduction.md)\n"
                . "```\n[Code](Nowhere)\n```\n",
            'Introduction.md' => "[Home](<Home>) [Encoded](Home%20Page)\n",
            '_Sidebar.md' => "- **[Helpers](API-Helpers)**\n- **[Home](Home)**\n",
        ]);
    });

    afterEach(function (): void {
        WikiFixture::remove($this->directory);
    });

    it('reports every relative link that does not name a built page', function (): void {
        $result = WikiLinkCheck::check($this->directory);

        expect($result['pages'])->toBe(3);
        expect($result['links'])->toBe(10);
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
        WikiFixture::remove($this->directory);
        $this->directory = WikiFixture::repository([
            'Home.md' => "See [the store][store].\n\n[store]: Store.md\n[site]: https://openfga.dev\n"
                . "<a href=\"Introduction\">Intro</a> <img src='logo.png' /> <a href=\"#top\">Top</a>\n"
                . "<img src=\"https://openfga.dev/logo.png\" />\n"
                . "```html\n<a href=\"Nowhere\">x</a>\n[code]: Nowhere\n```\n"
                . "Use `<a href=\"Nowhere\">` here.\n",
            'Introduction.md' => "Intro\n",
        ]);

        expect(WikiLinkCheck::check($this->directory)['broken'])->toBe([
            'Home.md: [store]: Store.md is a reference-style link; write it inline',
            'Home.md: href="Introduction" is an HTML link; write it in Markdown',
            'Home.md: src="logo.png" is an HTML link; write it in Markdown',
        ]);
    });

    it('passes a directory whose links all resolve', function (): void {
        WikiFixture::remove($this->directory);
        $this->directory = WikiFixture::repository([
            'Home.md' => "[Intro](Introduction#quickstart)\n",
            'Introduction.md' => "[Home](Home)\n",
        ]);

        expect(WikiLinkCheck::check($this->directory)['broken'])->toBe([]);
    });
});
