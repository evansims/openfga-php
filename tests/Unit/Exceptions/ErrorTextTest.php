<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Exceptions;

use OpenFGA\Exceptions\ErrorText;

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

    test('shows control characters percent-encoded', function (string $text, string $shown): void {
        expect(ErrorText::cut($text))->toBe($shown);
        expect(ErrorText::escape($text))->toBe($shown);
        expect(ErrorText::cut($shown))->toBe($shown);
    })->with([
        'line breaks and a tab' => ["bad\r\n\tforged", 'bad%0D%0A%09forged'],
        'a terminal escape' => ["\x1B[31mred", '%1B[31mred'],
        'NUL and DEL' => ["a\0b\x7F", 'a%00b%7F'],
        'C1 as UTF-8' => ["a\u{80}\u{9B}31m\u{9F}", 'a%C2%80%C2%9B31m%C2%9F'],
        'C1 as a lone byte' => ["a\x9B31m", 'a%9B31m'],
        'C1 as an overlong sequence' => ["\xC0\x9B\xE0\x80\x9B", "\xC0%9B\xE0%80%9B"],
        'characters whose bytes fall in the C1 range' => ["À€\u{A0}日本\u{1F600}", "À€\u{A0}日本\u{1F600}"],
        'spaces and percent signs' => ['100% of %0A', '100% of %0A'],
    ]);

    test('escaped text stays within 8 KiB and never ends in part of an escape', function (
        string $text,
        int $expectedBytes,
        string $end,
    ): void {
        $cut = ErrorText::cut($text);

        expect(strlen($cut))->toBe($expectedBytes);
        expect(str_ends_with($cut, $end))->toBeTrue();
        expect(mb_check_encoding($cut, 'UTF-8'))->toBeTrue();
    })->with([
        'only line breaks' => [str_repeat("\n", 9_000), 8_190, '%0A%0A'],
        'an escape that ends on the limit' => ['aa' . str_repeat("\n", 9_000), 8_192, '%0A%0A'],
        'an escape cut after its first digit' => [str_repeat("\n", 5_000), 8_190, '%0A%0A'],
        'an escape cut after its percent sign' => ['a' . str_repeat("\n", 5_000), 8_191, '%0A%0A'],
        'a two-byte escape cut after its last percent sign' => [str_repeat('a', 4) . str_repeat("\u{9B}", 4_000), 8_188, '%C2%9B'],
        'a two-byte escape cut between its halves' => [str_repeat('a', 5) . str_repeat("\u{9B}", 4_000), 8_189, '%C2%9B'],
        'a two-byte escape cut inside its last byte' => [str_repeat('a', 3) . str_repeat("\u{9B}", 4_000), 8_187, '%C2%9B'],
        'a two-byte escape cut inside its first byte' => [str_repeat('a', 0) . str_repeat("\u{9B}", 4_000), 8_190, '%C2%9B'],
        'text that fits until it is escaped' => [str_repeat('a', 8_190) . "\n\n", 8_190, 'aa'],
        'a character pushed over the limit' => ["\n" . str_repeat('€', 2_730), 8_190, '€€'],
    ]);

    test('takes no more memory for a 16 MiB text than for a short one', function (): void {
        $text = str_repeat("\x1B", 16_777_216);
        memory_reset_peak_usage();
        $before = memory_get_usage();

        expect(strlen(ErrorText::cut($text)))->toBe(8_190);
        expect(memory_get_peak_usage() - $before)->toBeLessThan(2_097_152);
    });

    test('the limit is 8 KiB', function (): void {
        expect(ErrorText::MAX_BYTES)->toBe(8_192);
    });
});
