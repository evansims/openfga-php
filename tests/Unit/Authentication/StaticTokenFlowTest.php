<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use OpenFGA\Authentication\{AccessToken, TokenAuthentication};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\ResponseInterface;

beforeEach(function (): void {
    $this->http = new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}'));
});

test('a pre-shared key is sent with the Bearer scheme', function (string $token): void {
    $this->http->client(new TokenAuthentication($token))->listStores()->unwrap();

    expect($this->http->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer key1');
})->with(['key1', 'Bearer key1']);

test('an expired token fails the call before anything is sent', function (): void {
    $result = $this->http->client(new TokenAuthentication(new AccessToken('abc', time() - 1)))->listStores();

    expect($result->err())->toBeInstanceOf(AuthenticationException::class);
    expect($result->err()->kind())->toBe(AuthenticationError::TokenExpired);
    expect($this->http->requests)->toBe([]);
});

test('a blank token fails the call before anything is sent', function (string $token): void {
    $result = $this->http->client(new TokenAuthentication($token))->listStores();

    expect($result->err())->toBeInstanceOf(AuthenticationException::class);
    expect($result->err()->kind())->toBe(AuthenticationError::TokenInvalid);
    expect($this->http->requests)->toBe([]);
})->with(['', '   ', 'Bearer', 'Bearer ', 'bearer   ']);
