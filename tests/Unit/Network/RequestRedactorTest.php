<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Network\RequestRedactor;

use function strlen;

test('replaces credential header values and keeps the header names', function (string $name): void {
    $request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores')
        ->withHeader($name, ['SECRET-VALUE', 'SECOND-SECRET'])
        ->withHeader('Content-Type', 'application/json');

    $redacted = RequestRedactor::request($request);

    expect($redacted->getHeader($name))->toBe(['[redacted]']);
    expect(array_keys($redacted->getHeaders()))->toBe(array_keys($request->getHeaders()));
    expect($redacted->getHeaderLine('Content-Type'))->toBe('application/json');
    expect($request->getHeader($name))->toBe(['SECRET-VALUE', 'SECOND-SECRET']);
})->with(['Authorization', 'authorization', 'AUTHORIZATION', 'Proxy-Authorization', 'Cookie']);

test('returns the same request when it has no credential header', function (): void {
    $request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores');

    expect(RequestRedactor::request($request))->toBe($request);
});

test('drops the body of a token request', function (): void {
    $factory = new Psr17Factory;
    $request = $factory->createRequest('POST', 'https://issuer.example.test/oauth/token')
        ->withBody($factory->createStream('{"client_secret":"SECRET-VALUE"}'));

    expect((string) RequestRedactor::withoutBody($request, $factory, $factory)->getBody())->toBe('');
    expect((string) $request->getBody())->toContain('SECRET-VALUE');
});

test('shows a URL without its user info, query or fragment', function (): void {
    $uri = (new Psr17Factory)->createUri(
        'https://user:pw@fga.example.test/stores?continuation_token=TOKEN&page_size=1#x',
    );

    expect(RequestRedactor::url($uri))->toBe('https://fga.example.test/stores');
});

test('shows a URL held as a string without its user info, query or fragment', function (string $url, string $shown): void {
    expect(RequestRedactor::urlString($url))->toBe($shown);
})->with([
    'every part' => ['https://user:pw@auth.example:8443/token?key=pw#x', 'https://auth.example:8443/token'],
    'no path' => ['https://auth.example?key=pw', 'https://auth.example'],
    'an @ in the query' => ['https://auth.example/token?mail=a@b', 'https://auth.example/token'],
    'a bare path' => ['/oauth/token?key=pw', '/oauth/token'],
    'user info that cannot be told apart' => ['https://user:p?w@auth.example', 'https://[redacted]'],
]);

test('shows the request URL in a failure message without its secrets', function (
    string $message,
    string $url,
    string $shown,
): void {
    expect(RequestRedactor::failureText($message, $url))->toBe($shown);
})->with([
    'the URL in quotes' => [
        'Could not resolve host for "https://auth.example/token?key=QKEY".',
        'https://auth.example/token?key=QKEY',
        'Could not resolve host for "https://auth.example/token".',
    ],
    'the URL in single quotes' => [
        "Failed: 'https://auth.example/token?key=QKEY#f'.",
        'https://auth.example/token?key=QKEY#f',
        "Failed: 'https://auth.example/token'.",
    ],
    'the URL without its fragment' => [
        'Failed: https://auth.example/token?key=QKEY (timeout)',
        'https://auth.example/token?key=QKEY#f',
        'Failed: https://auth.example/token (timeout)',
    ],
    'the URL with its query encoded another way' => [
        'Failed: https://AUTH.example:443/token?key=Q%5BKEY timeout',
        'https://auth.example/token?key=Q[KEY',
        'Failed: https://AUTH.example:443/token timeout',
    ],
    'user info' => [
        'Failed: https://user:***@auth.example/token timeout',
        'https://user:QKEY@auth.example/token',
        'Failed: https://auth.example/token timeout',
    ],
    'the path and query alone' => [
        'POST /token?key=QKEY failed',
        'https://auth.example/token?key=QKEY',
        'POST /token failed',
    ],
    'a URL that cannot be parsed' => [
        'Unable to parse URI: https://user:Q?KEY@auth.example',
        'https://user:Q?KEY@auth.example',
        'Unable to parse URI: https://[redacted]',
    ],
    'another host' => [
        'See https://curl.se/libcurl/c/libcurl-errors.html?x=1',
        'https://auth.example/token?key=QKEY',
        'See https://curl.se/libcurl/c/libcurl-errors.html?x=1',
    ],
    'an empty query and fragment' => [
        'Is https://auth.example/token? up? See issue #1',
        'https://auth.example/token?#',
        'Is https://auth.example/token up? See issue #1',
    ],
    'control characters' => ["reset\nforged", 'https://auth.example/token', 'reset%0Aforged'],
]);

test('a URL that runs past the cut leaves no part of its query', function (): void {
    $url = 'https://auth.example/token?key=' . str_repeat('QKEY', 20_000);
    $shown = RequestRedactor::failureText(str_repeat('x', 8_100) . ' ' . $url, $url);

    expect(strlen($shown))->toBeLessThanOrEqual(8_192);
    expect($shown)->toEndWith(' https://auth.example/token')->not->toContain('QKEY');
});
