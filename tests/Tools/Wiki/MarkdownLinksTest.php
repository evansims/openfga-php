<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Tools\Wiki;

use OpenFGA\Tools\Wiki\MarkdownLinks;
use RuntimeException;

use function count;

require_once __DIR__ . '/../../../tools/wiki/load.php';

/**
 * Lists the destinations MarkdownLinks finds in a page, and the page with each one replaced by its position.
 *
 * @param string $markdown The page, such as '[Store](Store.md)'
 *
 * @throws RuntimeException When the links of a line cannot be read
 *
 * @return array{destinations: list<string>, replaced: string} Each destination as written, in order, and the page
 *                                                             with them replaced by link-1, link-2 and so on
 */
function markdownDestinations(string $markdown): array
{
    $destinations = [];
    $replaced = MarkdownLinks::replace(
        $markdown,
        static function (string $destination) use (&$destinations): string {
            $destinations[] = $destination;

            return 'link-' . count($destinations);
        },
    );

    return ['destinations' => $destinations, 'replaced' => $replaced];
}

describe('MarkdownLinks', function (): void {
    it('hands over plain, angle-bracket and parenthesised destinations with their titles kept', function (): void {
        expect(markdownDestinations("[a](Store.md) [b](<A B.md> 'B') [c](Notes_(draft).md \"C\")"))->toBe([
            'destinations' => ['Store.md', '<A B.md>', 'Notes_(draft).md'],
            'replaced' => "[a](link-1) [b](link-2 'B') [c](link-3 \"C\")",
        ]);
    });

    it('reads a destination with parentheses nested at any depth whole', function (): void {
        expect(markdownDestinations('[a](Notes_((draft)).md) [b](Notes_(((v2))).md#notes)'))->toBe([
            'destinations' => ['Notes_((draft)).md', 'Notes_(((v2))).md#notes'],
            'replaced' => '[a](link-1) [b](link-2)',
        ]);
    });

    it('reads a backslash-escaped parenthesis as part of the destination', function (): void {
        expect(markdownDestinations('[a](Notes\\)draft.md) [b](Notes\\(draft.md "Notes (draft)")'))->toBe([
            'destinations' => ['Notes\\)draft.md', 'Notes\\(draft.md'],
            'replaced' => '[a](link-1) [b](link-2 "Notes (draft)")',
        ]);
    });

    it('keeps a title written in parentheses apart from the destination', function (): void {
        expect(markdownDestinations('[a](Store.md (Store))'))->toBe([
            'destinations' => ['Store.md'],
            'replaced' => '[a](link-1 (Store))',
        ]);
    });

    it('hands over a destination with an unencoded space apart from a title holding parentheses', function (): void {
        $markdown = '[a](Getting Started/Intro.md "Intro (start)") [b](Getting Started/Intro.md (Intro))';

        expect(markdownDestinations($markdown))->toBe([
            'destinations' => ['Getting Started/Intro.md', 'Getting Started/Intro.md'],
            'replaced' => '[a](link-1 "Intro (start)") [b](link-2 (Intro))',
        ]);
    });

    it('refuses a line too long to read for links instead of dropping it', function (string $destination): void {
        expect(fn (): array => markdownDestinations("[Store](Store.md)\n[Long]{$destination}\n"))
            ->toThrow(RuntimeException::class, 'Could not read the links of a line (');
    })->with([
        'parentheses nested 100,000 deep' => ['(' . str_repeat('(', 100000) . str_repeat(')', 100000) . ')'],
        '100,000 words' => ['(' . str_repeat('w ', 100000) . ')'],
    ]);
});
