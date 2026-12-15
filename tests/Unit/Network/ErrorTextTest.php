<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use OpenFGA\Network\ErrorText;

use function strlen;

describe('ErrorText', function (): void {
    test('cuts long text to 8 KiB without splitting a character', function (string $text, int $expectedBytes): void {
        $cut = ErrorText::cut($text);

        expect(strlen($cut))->toBe($expectedBytes);
        expect(mb_check_encoding($cut, 'UTF-8'))->toBeTrue();
        expect(str_starts_with($text, $cut))->toBeTrue();
    })->with([
        'two-byte characters ending on the limit' => [str_repeat('é', 9_000), 8_192],
        'two-byte characters cut inside one' => ['a' . str_repeat('é', 9_000), 8_191],
        'three-byte characters cut inside one' => [str_repeat('€', 9_000), 8_190],
        'four-byte characters cut inside one' => ['a' . str_repeat("\u{1F600}", 3_000), 8_189],
        'plain ASCII' => [str_repeat('a', 9_000), 8_192],
    ]);

    test('returns short text unchanged', function (string $text): void {
        expect(ErrorText::cut($text))->toBe($text);
    })->with([
        'empty' => [''],
        'a short message' => ['deadline exceeded'],
        'exactly 8 KiB' => [str_repeat('é', 4_096)],
    ]);

    test('the limit is 8 KiB', function (): void {
        expect(ErrorText::MAX_BYTES)->toBe(8_192);
    });
});
