<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use OpenFGA\Network\HttpUrl;

test('parses an http or https URL with a host', function (string $url): void {
    expect(HttpUrl::parse($url))->toBeArray()->toHaveKeys(['scheme', 'host']);
})->with([
    'http://localhost:8080', 'https://api.fga.example', 'https://api.fga.example/', 'https://api.fga.example/fga/v1',
    'HTTPS://API.FGA.EXAMPLE', 'http://[::1]:8080', 'http://127.0.0.1:8080', 'https://user:pw@api.fga.example',
    'https://api.fga.example?x=1', 'https://api.fga.example/#frag',
]);

test('rejects a URL without an http or https scheme and a host, or with whitespace or a control byte', function (string $url): void {
    expect(HttpUrl::parse($url))->toBeNull();
})->with([
    'localhost:8080', 'api.fga.example', '//api.fga.example', 'ftp://api.fga.example', 'https://',
    "https://api.fga.example\n", ' https://api.fga.example', 'https://api fga.example', "https://api.fga.example\x7F",
    "https://api.fga.example\x00",
]);

test('shows a URL with its user info as [redacted]', function (string $url, string $shown): void {
    expect(HttpUrl::withoutUserInfo($url))->toBe($shown);
})->with([
    'user and password' => ['https://user:pw@issuer.example.test/x', 'https://[redacted]@issuer.example.test/x'],
    'slash in the password' => ['https://user:p/w@host', 'https://[redacted]@host'],
    'no scheme before the authority' => ['//user:pw@host', '[redacted]@host'],
    'no scheme at all' => ['user:pw@api.fga.example', '[redacted]@api.fga.example'],
    'no credentials' => ['https://issuer.example.test/x', 'https://issuer.example.test/x'],
]);

test('reads the scheme prefix of a URL', function (string $url, string $prefix): void {
    expect(HttpUrl::schemePrefix($url))->toBe($prefix);
})->with([
    ['https://api.fga.example', 'https://'],
    ['HTTP://api.fga.example', 'HTTP://'],
    ['//api.fga.example', ''],
    ['user:pw@api.fga.example', ''],
    [' https://api.fga.example', ''],
]);

test('shows a configured URL without its user info, query or control characters', function (string $url, string $shown): void {
    expect(HttpUrl::shown($url))->toBe($shown);
})->with([
    'a plain URL' => ['https://issuer.example.test/x', 'https://issuer.example.test/x'],
    'a query and a fragment' => ['https://issuer.example.test/x?key=pw#pw', 'https://issuer.example.test/x'],
    'user info and a query' => ['https://user:pw@issuer.example.test?key=pw', 'https://[redacted]@issuer.example.test'],
    'an @ after the first question mark' => ['https://user:p?w@issuer.example.test', 'https://[redacted]'],
    'a space and control characters' => ["https://a b\n\u{9B}", 'https://a%20b%0A%C2%9B'],
    'nothing but a query' => ['?key=pw', '[redacted]'],
]);
