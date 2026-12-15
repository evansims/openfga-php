<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Language;
use OpenFGA\Network\ContinuationTokens;

use function json_encode;

describe('ContinuationTokens', function (): void {
    test('a token seen for the first time is not a repeat', function (): void {
        expect((new ContinuationTokens)->repeated('a'))->toBeFalse();
    });

    test('a token seen for the second time is a repeat', function (): void {
        $tokens = new ContinuationTokens;
        $tokens->repeated('a');
        $tokens->repeated('b');

        expect($tokens->repeated('a'))->toBeTrue();
        expect($tokens->repeated('b'))->toBeTrue();
    });

    test('tokens that differ only as numbers are not confused', function (string $first, string $second): void {
        $tokens = new ContinuationTokens;
        $tokens->repeated($first);

        expect($tokens->repeated($second))->toBeFalse();
    })->with([
        ['1', '01'],
        ['1', '1.0'],
        ['01', '1'],
        ['0', ''],
    ]);

    test('the exception is an unexpected network error with the translated message', function (): void {
        $message = 'The server returned a continuation token it had already returned, so the listing cannot finish';
        $exception = ContinuationTokens::repeatedTokenException();

        expect($exception)->toBeInstanceOf(NetworkException::class);
        expect($exception->kind())->toBe(NetworkError::Unexpected);
        expect($exception->getMessage())->toBe($message);
        expect($exception->context())->toBe(['message' => $message]);
    });

    test('the exception is translated into the language asked for', function (): void {
        $exception = ContinuationTokens::repeatedTokenException(Language::German);

        expect($exception->getMessage())->toContain('Fortsetzungstoken');
    });

    test('the exception does not carry the token', function (): void {
        $tokens = new ContinuationTokens;
        $tokens->repeated('tok-7f3a');

        expect($tokens->repeated('tok-7f3a'))->toBeTrue();

        $exception = ContinuationTokens::repeatedTokenException();

        expect($exception->getMessage())->not->toContain('tok-7f3a');
        expect((string) json_encode($exception->context()))->not->toContain('tok-7f3a');
    });
});
