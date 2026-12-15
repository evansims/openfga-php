<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Client;
use OpenFGA\Exceptions\SerializationException;
use OpenFGA\Models\AuthorizationModelInterface;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use RuntimeException;

use function OpenFGA\dsl;
use function strlen;

function limitsDslClient(): Client
{
    $http = new RecordingHttpClient(static fn () => throw new RuntimeException('the DSL parser sent a request'));

    return $http->client();
}

function limitsDslModel(string $expression, string $eol = "\n"): string
{
    return implode($eol, [
        'model',
        '  schema 1.1',
        'type user',
        'type document',
        '  relations',
        '    define editor: [user]',
        '    define viewer: ' . $expression,
    ]);
}

function limitsDslNested(int $depth): string
{
    return limitsDslModel(str_repeat('(', $depth) . 'editor' . str_repeat(')', $depth));
}

function limitsDslPadded(int $bytes): string
{
    $dsl = limitsDslModel('editor') . "\n# ";

    return $dsl . str_repeat('x', $bytes - strlen($dsl));
}

function limitsDslWithoutId(AuthorizationModelInterface $model): array
{
    $serialized = $model->jsonSerialize();
    unset($serialized['id']);

    return $serialized;
}

function limitsDslOutcome(string $expression): array | string
{
    $result = limitsDslClient()->dsl(limitsDslModel($expression));

    return $result->succeeded() ? limitsDslWithoutId($result->unwrap()) : $result->err()->context()['message'];
}

function limitsDslSeconds(callable $callback): float
{
    $start = hrtime(true);
    $callback();

    return (hrtime(true) - $start) / 1e9;
}

test('parentheses nested deeper than 100 levels are rejected', function (): void {
    $result = limitsDslClient()->dsl(limitsDslNested(101));

    expect($result->failed())->toBeTrue();
    expect($result->err())->toBeInstanceOf(SerializationException::class);
    expect($result->err()->context()['message'])->toContain('100');
    expect($result->err()->context()['message'])->toContain('nests parentheses');
});

test('parentheses nested 100 levels deep still parse', function (): void {
    $result = limitsDslClient()->dsl(limitsDslNested(100));

    expect($result->succeeded())->toBeTrue();
    expect(limitsDslWithoutId($result->unwrap()))
        ->toEqual(limitsDslWithoutId(limitsDslClient()->dsl(limitsDslModel('editor'))->unwrap()));
});

test('parentheses nested 6,000 levels deep fail quickly', function (): void {
    $result = null;

    $seconds = limitsDslSeconds(static function () use (&$result): void {
        $result = limitsDslClient()->dsl(limitsDslNested(6000));
    });

    expect($result->failed())->toBeTrue();
    expect($seconds)->toBeLessThan(2.0);
});

test('a DSL input over 262,144 bytes is rejected', function (): void {
    $dsl = limitsDslPadded(262_145);

    expect(strlen($dsl))->toBe(262_145);

    $result = limitsDslClient()->dsl($dsl);

    expect($result->failed())->toBeTrue();
    expect($result->err())->toBeInstanceOf(SerializationException::class);
    expect($result->err()->context()['message'])->toContain('262144');
});

test('a DSL input of exactly 262,144 bytes still parses', function (): void {
    $dsl = limitsDslPadded(262_144);

    expect(strlen($dsl))->toBe(262_144);
    expect(limitsDslClient()->dsl($dsl)->succeeded())->toBeTrue();
});

test('a 200,000 character identifier returns quickly', function (): void {
    $seconds = limitsDslSeconds(static fn () => limitsDslClient()->dsl(limitsDslModel(str_repeat('a', 200_000))));

    expect($seconds)->toBeLessThan(2.0);
});

test('a 200,000 character run of spaces before an operator returns quickly', function (): void {
    $expression = 'editor' . str_repeat(' ', 200_000) . 'or editor';

    $seconds = limitsDslSeconds(static fn () => limitsDslClient()->dsl(limitsDslModel($expression)));

    expect($seconds)->toBeLessThan(2.0);
});

test('a DSL input of 262,143 bytes of single-letter words returns quickly', function (): void {
    $base = limitsDslModel('');
    $expression = implode(' ', array_fill(0, intdiv(262_143 - strlen($base) + 1, 2), 'a'));
    $dsl = limitsDslModel($expression);
    $result = null;

    $seconds = limitsDslSeconds(static function () use ($dsl, &$result): void {
        $result = limitsDslClient()->dsl($dsl);
    });

    expect(strlen($dsl))->toBe(262_143);
    expect($result->failed())->toBeTrue();
    expect($result->err())->toBeInstanceOf(SerializationException::class);
    expect($result->err()->context()['message'])->toBe('Unrecognized DSL term: ' . $expression);
    expect($seconds)->toBeLessThan(0.5);
});

test('operators match the same whitespace in every locale', function (): void {
    $expressions = ['editor or owner', "editor\xA0or owner", "editor \xA0or owner", "editor or\xA0 owner"];
    $previous = setlocale(LC_CTYPE, '0');

    try {
        setlocale(LC_CTYPE, 'C');
        $inC = array_map(limitsDslOutcome(...), $expressions);

        if (false === setlocale(LC_CTYPE, 'en_US.UTF-8')) {
            $this->markTestSkipped('The en_US.UTF-8 locale is not installed');
        }

        $inUtf8 = array_map(limitsDslOutcome(...), $expressions);
    } finally {
        setlocale(LC_CTYPE, $previous);
    }

    expect($inUtf8[0]['type_definitions'][1]['relations']['viewer'])->toHaveKey('union');
    expect($inUtf8)->toEqual($inC);
});

test('tabs around an operator parse like spaces', function (): void {
    $tabs = limitsDslClient()->dsl(limitsDslModel("editor\tor\teditor"))->unwrap();
    $spaces = limitsDslClient()->dsl(limitsDslModel('editor or editor'))->unwrap();

    expect(limitsDslWithoutId($tabs))->toEqual(limitsDslWithoutId($spaces));
});

test('CRLF line endings parse like LF line endings', function (): void {
    $crlf = limitsDslClient()->dsl(limitsDslModel('editor or editor', "\r\n"))->unwrap();
    $lf = limitsDslClient()->dsl(limitsDslModel('editor or editor'))->unwrap();

    expect(limitsDslWithoutId($crlf))->toEqual(limitsDslWithoutId($lf));
});

test('the dsl() helper throws for parentheses nested too deep', function (): void {
    expect(static fn () => dsl(limitsDslNested(101), limitsDslClient()))
        ->toThrow(SerializationException::class);
});
