<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use OpenFGA\Authentication\{AccessToken, AuthenticationInterface, ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Network\RequestContext;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamFactoryInterface};
use RuntimeException;

function authenticationTelemetryEvents(MockTelemetry $telemetry, string $name): array
{
    return array_values(array_filter(
        $telemetry->authenticationEvents,
        static fn (array $event): bool => $name === $event['event'],
    ));
}

function authenticationTelemetryIssuer(int $status): RecordingHttpClient
{
    return new RecordingHttpClient(static function (RequestInterface $request) use ($status): ResponseInterface {
        if ('issuer.example.test' === $request->getUri()->getHost()) {
            return RecordingHttpClient::json($status, '{"access_token":"tok-1","expires_in":3600}');
        }

        return RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}');
    });
}

test('a failure before the token request records auth_failure once', function (
    AuthenticationInterface $authentication,
    string $strategy,
    string $error,
): void {
    $telemetry = new MockTelemetry;
    $http = authenticationTelemetryIssuer(200);

    $result = $http->client($authentication, ['telemetry' => $telemetry])->listStores();

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toBe([]);
    expect($telemetry->authenticationEvents)->toHaveCount(1);
    expect($telemetry->authenticationEvents[0]['event'])->toBe('auth_failure');
    expect($telemetry->authenticationEvents[0]['success'])->toBeFalse();
    expect($telemetry->authenticationEvents[0]['attributes'])->toBe([
        'strategy' => $strategy,
        'error' => $error,
    ]);
    expect(implode('', $telemetry->authenticationEvents[0]['attributes']))->not->toContain("\0");
})->with([
    'client credentials with a blank secret' => [
        fn (): AuthenticationInterface => new ClientCredentialAuthentication('id', '  ', 'aud', 'issuer.example.test'),
        ClientCredentialAuthentication::class,
        'token_request_failed',
    ],
    'client credentials with an issuer that is not a URL' => [
        fn (): AuthenticationInterface => new ClientCredentialAuthentication('id', 'secret', 'aud', 'not a url'),
        ClientCredentialAuthentication::class,
        'token_request_failed',
    ],
    'a TokenAuthentication holding an expired AccessToken' => [
        fn (): AuthenticationInterface => new TokenAuthentication(new AccessToken('abc', time() - 1)),
        TokenAuthentication::class,
        'token_expired',
    ],
    'a custom strategy whose getAuthorizationHeader() throws' => [
        fn (): AuthenticationInterface => new class implements AuthenticationInterface {
            public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
            {
                return null;
            }

            public function getAuthorizationHeader(): ?string
            {
                throw new RuntimeException('vault unreachable with key SECRET-VALUE');
            }

            public function handleAuthenticationResponse(ResponseInterface $response): void
            {
            }

            public function requiresAuthentication(): bool
            {
                return true;
            }
        },
        AuthenticationInterface::class . '@anonymous',
        RuntimeException::class,
    ],
    'a custom strategy whose getAuthorizationHeader() throws an anonymous exception' => [
        fn (): AuthenticationInterface => new class implements AuthenticationInterface {
            public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
            {
                return null;
            }

            public function getAuthorizationHeader(): ?string
            {
                throw new class('vault unreachable') extends RuntimeException {
                };
            }

            public function handleAuthenticationResponse(ResponseInterface $response): void
            {
            }

            public function requiresAuthentication(): bool
            {
                return true;
            }
        },
        AuthenticationInterface::class . '@anonymous',
        RuntimeException::class . '@anonymous',
    ],
]);

test('a failed token request still records one auth_failure', function (): void {
    $telemetry = new MockTelemetry;
    $http = authenticationTelemetryIssuer(500);
    $authentication = new ClientCredentialAuthentication('id', 'secret', 'aud', 'issuer.example.test');

    $result = $http->client($authentication, ['telemetry' => $telemetry])->listStores();

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);

    $events = $telemetry->authenticationEvents;

    expect(array_column($events, 'event'))->toBe(['auth_failure']);
    expect($events[0]['success'])->toBeFalse();
    expect($events[0]['attributes'])->toBe([
        'strategy' => ClientCredentialAuthentication::class,
        'error' => 'token_request_failed',
    ]);
});

test('a static token records nothing', function (): void {
    $telemetry = new MockTelemetry;
    $http = authenticationTelemetryIssuer(200);

    $result = $http->client(new TokenAuthentication('key1'), ['telemetry' => $telemetry])->listStores();

    expect($result->succeeded())->toBeTrue();
    expect($telemetry->authenticationEvents)->toBe([]);
});

test('a successful token request records token_request', function (): void {
    $telemetry = new MockTelemetry;
    $http = authenticationTelemetryIssuer(200);
    $authentication = new ClientCredentialAuthentication('id', 'secret', 'aud', 'issuer.example.test');

    $result = $http->client($authentication, ['telemetry' => $telemetry])->listStores();

    expect($result->succeeded())->toBeTrue();
    expect(authenticationTelemetryEvents($telemetry, 'auth_failure'))->toBe([]);

    $requests = authenticationTelemetryEvents($telemetry, 'token_request');

    expect($requests)->toHaveCount(1);
    expect($requests[0]['success'])->toBeTrue();
    expect($requests[0]['attributes'])->toBe(['strategy' => 'client_credentials']);
});
