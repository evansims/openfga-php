<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools;

use OpenFGA\Tools\PhpBlocks;

require_once __DIR__ . '/../../tools/PhpBlocks.php';

describe('PhpBlocks', function (): void {
    afterEach(function (): void {
        TemporaryDirectories::removeAll();
    });

    it('checks every PHP block of README.md and the guides, and nothing else', function (): void {
        $root = TemporaryDirectories::withFiles([
            'README.md' => "```php\nfunction greet(): void {}\n```\n\n```bash\necho (\n```\n",
            'docs/A.md' => "- Item\n\n    ```php\n    function greet(): void {}\n    ```\n",
            'docs/API/Client.md' => "```php\npublic function check()\n```\n",
            'docs/notes.txt' => "```php\n(\n```\n",
        ]);

        expect(PhpBlocks::check($root))->toBe(['blocks' => 2, 'fragments' => 0, 'errors' => []]);
    });

    it('names the page and the line of every block that does not parse', function (): void {
        $root = TemporaryDirectories::withFiles([
            'README.md' => "```php\n<?php\n\n\$a = ;\n```\n\n```php\nclass A { const B = 1; const B = 2; }\n```\n",
        ]);

        expect(PhpBlocks::check($root))->toBe(['blocks' => 2, 'fragments' => 0, 'errors' => [
            'README.md, block starting at line 1: Parse error: syntax error, unexpected token ";" on line 4',
            'README.md, block starting at line 7: Fatal error: Cannot redefine class constant A::B on line 8',
        ]]);
    });

    it('leaves out a block marked as a fragment, and only that block', function (): void {
        $root = TemporaryDirectories::withFiles([
            'docs/A.md' => "<!-- fragment -->\n\n```php\npublic function a()\n```\n\n```php\necho 1;\n```\n",
        ]);

        expect(PhpBlocks::check($root))->toBe(['blocks' => 1, 'fragments' => 1, 'errors' => []]);
    });

    it('finds nothing in a project without documentation', function (): void {
        expect(PhpBlocks::check(TemporaryDirectories::create()))
            ->toBe(['blocks' => 0, 'fragments' => 0, 'errors' => []]);
    });
});
