<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Network\RequestRedactor;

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

    expect((string) RequestRedactor::withoutBody($request, $factory)->getBody())->toBe('');
    expect((string) $request->getBody())->toContain('SECRET-VALUE');
});

test('shows a URL without its user info, query or fragment', function (): void {
    $uri = (new Psr17Factory)->createUri(
        'https://user:pw@fga.example.test/stores?continuation_token=TOKEN&page_size=1#x',
    );

    expect(RequestRedactor::url($uri))->toBe('https://fga.example.test/stores');
});
