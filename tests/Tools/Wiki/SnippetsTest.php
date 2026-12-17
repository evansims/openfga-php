<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tools\Wiki\Snippets;
use RuntimeException;

require_once __DIR__ . '/../../../tools/wiki/load.php';

describe('Snippets', function (): void {
    beforeEach(function (): void {
        $this->root = WikiFixture::repository([
            'check.php' => "<?php\nuse X;\n// example: helper\n\$a = 1;\n\$b = 2;\n// end-example: helper\n"
                . "# example: client\n\$c = 3;\n# end-example: client\n",
            'model.fga' => "model\n  schema 1.1\n",
        ]);
        $this->expand = fn (string $markdown): string => (new Snippets($this->root))->expand($markdown);
    });

    afterEach(function (): void {
        WikiFixture::remove($this->root);
    });

    it('replaces a snippet link with the whole file in a code block', function (): void {
        expect(($this->expand)("Before\n[Snippet](../../examples/snippets/model.fga)\nAfter\n"))
            ->toBe("Before\n```fga\nmodel\n  schema 1.1\n```\nAfter\n");
    });

    it('takes a region of the file', function (): void {
        expect(($this->expand)("[Snippet](../../examples/snippets/check.php#helper)\n"))
            ->toBe("```php\n\$a = 1;\n\$b = 2;\n```\n");
        expect(($this->expand)("[Snippet](../../examples/snippets/check.php#client)\n"))
            ->toBe("```php\n\$c = 3;\n```\n");
    });

    it('takes the lines before the first region as the intro', function (): void {
        expect(($this->expand)("[Snippet](../../examples/snippets/check.php#intro)\n"))
            ->toBe("```php\n<?php\nuse X;\n```\n");
    });

    it('takes a line range of the file or of a region', function (string $reference, string $code): void {
        expect(($this->expand)("[Snippet](../../examples/snippets/{$reference})\n"))->toBe("```php\n{$code}```\n");
    })->with([
        'from and to' => ['check.php:1-2', "<?php\nuse X;\n"],
        'from to the end' => ['check.php:8-', "\$c = 3;\n# end-example: client\n"],
        'up to' => ['check.php:-1', "<?php\n"],
        'one line' => ['check.php:2', "use X;\n"],
        'one line of a region' => ['check.php#helper:2', "\$b = 2;\n"],
    ]);

    it('reads the comment form of a snippet and turns a spacer into a break', function (): void {
        $markdown = "<!-- snippet: check.php#client -->\n  <!-- snippet: check.php:2 -->\n<!-- spacer -->\n";

        expect(($this->expand)($markdown))
            ->toBe("```php\n\$c = 3;\n```\n```php\nuse X;\n```\n<p><br /></p>\n");
    });

    it('leaves other lines alone, including a snippet link inside a sentence', function (): void {
        $markdown = "See [Snippet](../../examples/snippets/check.php) here.\n\n- [Snippet](x)\n";

        expect(($this->expand)($markdown))->toBe($markdown);
    });

    it('refuses a snippet file that does not exist', function (): void {
        ($this->expand)("[Snippet](../../examples/snippets/missing.php)\n");
    })->throws(RuntimeException::class, 'examples/snippets/missing.php does not exist');

    it('refuses a region the file does not have', function (): void {
        ($this->expand)("[Snippet](../../examples/snippets/check.php#nowhere)\n");
    })->throws(RuntimeException::class, 'examples/snippets/check.php has no region nowhere');
});
