<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tools\Wiki\WikiAnchors;

require_once __DIR__ . '/../../../tools/wiki/load.php';

describe('WikiAnchors', function (): void {
    it('lowercases a heading, keeps word characters, hyphens and spaces, and hyphenates spaces', function (): void {
        $markdown = "# Overview\n## What's retried\n### Authentication & Security\n## CI/CD integration\n"
            . "### Client credentials (OIDC)\n#### Retry-After waits\n## Café ✅ ready\n## Support &amp; Community\n";

        expect(array_keys(WikiAnchors::of($markdown)))->toBe([
            'overview',
            'whats-retried',
            'authentication--security',
            'cicd-integration',
            'client-credentials-oidc',
            'retry-after-waits',
            'café--ready',
            'support--community',
        ]);
    });

    it('reads a heading as rendered text: code as written, links as text, no emphasis or tags', function (): void {
        $markdown = "### `yaml.invalid_syntax_missing_value`\n## The `check()` method\n"
            . "## [Store](Store) basics\n"
            . "## The *only* _real_ **way**\n## snake_case name\n## \\_private\\_ field\n"
            . "## <code>listObjects</code> limits\n## Closing hashes ##\n";

        expect(array_keys(WikiAnchors::of($markdown)))->toBe([
            'yamlinvalid_syntax_missing_value',
            'the-check-method',
            'store-basics',
            'the-only-real-way',
            'snake_case-name',
            '_private_-field',
            'listobjects-limits',
            'closing-hashes',
        ]);
    });

    it('removes emphasis underscores and keeps every other underscore', function (): void {
        $markdown = "## \$_ENV and \$_SERVER\n## _leading underscore\n## Foo_ bar\n## a__b__c\n"
            . "## snake_case_with_*emphasis*\n## __init__ method\n## _emphasis_ and __strong__\n";

        expect(array_keys(WikiAnchors::of($markdown)))->toBe([
            '_env-and-_server',
            '_leading-underscore',
            'foo_-bar',
            'a__b__c',
            'snake_case_with_emphasis',
            'init-method',
            'emphasis-and-strong',
        ]);
    });

    it('numbers repeated headings from 1', function (): void {
        $markdown = "## Methods\n### Methods\n## methods\n## Constants\n";

        expect(array_keys(WikiAnchors::of($markdown)))->toBe(['methods', 'methods-1', 'methods-2', 'constants']);
    });

    it('skips a numbered ID an earlier heading already took', function (): void {
        $markdown = "## Foo\n## Foo\n## Foo 1\n## Foo\n";

        expect(array_keys(WikiAnchors::of($markdown)))->toBe(['foo', 'foo-1', 'foo-1-1', 'foo-2']);
    });

    it('reads headings inside block quotes and list items, and the text of autolinks', function (): void {
        $markdown = "> ## Quoted heading\n- ## Listed heading\n1. ## Numbered heading\n> - ## Deep heading\n"
            . "## See <https://openfga.dev>\n## Write to <team@example.com>\n";

        expect(array_keys(WikiAnchors::of($markdown)))->toBe([
            'quoted-heading',
            'listed-heading',
            'numbered-heading',
            'deep-heading',
            'see-httpsopenfgadev',
            'write-to-teamexamplecom',
        ]);
    });

    it('reads HTML headings as headings, in page order', function (): void {
        $markdown = "<div align=\"center\">\n  <h1>OpenFGA PHP SDK</h1>\n</div>\n\n## Methods\n"
            . "<h2 class=\"api\">Methods &amp; <code>more</code></h2>\n<h3>Methods</h3>\n";

        expect(array_keys(WikiAnchors::of($markdown)))
            ->toBe(['openfga-php-sdk', 'methods', 'methods--more', 'methods-1']);
    });

    it('counts explicit HTML anchors and skips what is not a heading', function (): void {
        $markdown = "<a id=\"custom\"></a>\nText <a name='legacy'>here</a>.\n"
            . "<a data-id=\"data\" class=\"x\"></a> <a data-name=\"other\" name=\"named\"></a>\n"
            . "```php\n# config/services.yaml\n<a id=\"in-code\"></a>\n```\n"
            . "#hashtag\n####### Seven\n    # Indented code\n   ## Indented heading\n";

        expect(array_keys(WikiAnchors::of($markdown)))->toBe(['indented-heading', 'custom', 'legacy', 'named']);
    });
});
