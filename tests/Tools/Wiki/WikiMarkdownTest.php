<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tools\Wiki\WikiMarkdown;

require_once __DIR__ . '/../../../tools/wiki/load.php';

describe('WikiMarkdown', function (): void {
    it('strips front matter that opens the file', function (): void {
        expect(WikiMarkdown::withoutFrontMatter("---\ntitle: Store\n---\n# Store\n"))->toBe("# Store\n");
    });

    it('keeps a horizontal rule and everything after it', function (): void {
        $markdown = "# Models\n\n| a |\n\n---\n\n[Back](../README.md)\n";

        expect(WikiMarkdown::withoutFrontMatter($markdown))->toBe($markdown);
    });

    it('keeps a file that opens with a rule it never closes', function (): void {
        $markdown = "---\n\nText\n";

        expect(WikiMarkdown::withoutFrontMatter($markdown))->toBe($markdown);
    });

    it('drops a title on the first line only', function (): void {
        expect(WikiMarkdown::withoutLeadingTitle("# Store\n\nBody\n# Other\n"))->toBe("\nBody\n# Other\n");
        expect(WikiMarkdown::withoutLeadingTitle("Intro\n# Title\n"))->toBe("Intro\n# Title\n");
        expect(WikiMarkdown::withoutLeadingTitle("## Section\n"))->toBe("## Section\n");
    });

    it('spaces out headers the way the wiki has always shown them', function (): void {
        expect(WikiMarkdown::withHeaderSpacing("Intro\n## A\nText\n### B\n#### C\nText\n##### D\n"))
            ->toBe("Intro\n\n<p><br /></p>\n\n## A\nText\n\n<br />\n\n### B\n#### C\nText\n\n<br />\n\n##### D\n");
    });

    it('treats a header after blank lines as following the header before them', function (): void {
        expect(WikiMarkdown::withHeaderSpacing("## A\n\n## B\n"))->toBe("\n<p><br /></p>\n\n## A\n\n## B\n");
    });

    it('leaves a page whose only line is a second-level header alone', function (): void {
        expect(WikiMarkdown::withHeaderSpacing("\n## Only\n\n"))->toBe("\n## Only\n\n");
    });

    it('does not count a title or a header without a space as a header', function (): void {
        expect(WikiMarkdown::withHeaderSpacing("# Title\n##NoSpace\n"))->toBe("# Title\n##NoSpace\n");
    });
});
