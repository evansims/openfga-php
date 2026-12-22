<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use Closure;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\{AuthenticationInterface, ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Client;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use PsrDiscovery\Implementations\Psr18\Clients;

use function get_debug_type;
use function serialize;
use function sprintf;
use function strlen;
use function unserialize;

const CLIENT_SERIALIZATION_MESSAGE = 'An OpenFGA\Client cannot be serialized or unserialized. '
    . 'Build the client where it is used, for example inside the queued job, from your configuration.';

/**
 * Build an HTTP client that hands out a token and answers every API call with an empty list of stores.
 *
 * @return RecordingHttpClient The recorder
 */
function serializationHttp(): RecordingHttpClient
{
    return new RecordingHttpClient(
        static fn (RequestInterface $request): ResponseInterface => 'issuer.example.test' === $request->getUri()->getHost()
            ? RecordingHttpClient::json(200, '{"access_token":"FETCHED-TOKEN","expires_in":3600}')
            : RecordingHttpClient::json(200, '{"stores":[]}'),
    );
}

/**
 * Build a client that discovers its HTTP client.
 *
 * @param  ?AuthenticationInterface $authentication The strategy to authenticate with
 * @return Client                   The client, given no HTTP client
 */
function discoveringClient(?AuthenticationInterface $authentication): Client
{
    $factory = new Psr17Factory;

    return new Client(
        url: 'https://fga.example.test',
        authentication: $authentication,
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
    );
}

dataset('client configurations', [
    'no HTTP client, before a call' => [
        static fn (?AuthenticationInterface $authentication): Client => discoveringClient($authentication),
    ],
    'an injected HTTP client' => [
        static fn (?AuthenticationInterface $authentication): Client => serializationHttp()->client($authentication),
    ],
    'no HTTP client, after a first call' => [
        static function (?AuthenticationInterface $authentication): Client {
            $using = Clients::using();
            Clients::use(serializationHttp());

            try {
                $client = discoveringClient($authentication);
                $client->listStores()->unwrap();

                return $client;
            } finally {
                Clients::use($using);
            }
        },
    ],
]);

dataset('client authentication', [
    'no authentication' => [static fn (): ?AuthenticationInterface => null],
    'a token' => [static fn (): AuthenticationInterface => new TokenAuthentication('SECRET-VALUE')],
    'client credentials' => [static fn (): AuthenticationInterface => new ClientCredentialAuthentication(
        clientId: 'client-id',
        clientSecret: 'SECRET-VALUE',
        audience: 'https://api.example.test',
        issuer: 'issuer.example.test',
    )],
]);

test('serializing a client always throws the same exception and shows no credential', function (
    Closure $client,
    Closure $authentication,
): void {
    $subject = $client($authentication());
    $written = null;
    $thrown = null;

    try {
        $written = serialize(['before' => 1, 'client' => $subject]);
    } catch (LogicException $exception) {
        $thrown = $exception;
    }

    expect($written)->toBeNull();
    expect(get_debug_type($thrown))->toBe(LogicException::class);
    expect($thrown->getMessage())->toBe(CLIENT_SERIALIZATION_MESSAGE);
    expect($thrown->getPrevious())->toBeNull();
    expect((string) $thrown)->not->toContain('SECRET-VALUE');
    expect((string) $thrown)->not->toContain('FETCHED-TOKEN');
})->with('client configurations')->with('client authentication');

test('unserializing a payload that names the client throws the same exception', function (string $payload): void {
    $payload = sprintf($payload, strlen(Client::class), Client::class);

    expect(static fn (): mixed => unserialize($payload))->toThrow(function (LogicException $exception): void {
        expect($exception::class)->toBe(LogicException::class);
        expect($exception->getMessage())->toBe(CLIENT_SERIALIZATION_MESSAGE);
        expect((string) $exception)->not->toContain('SECRET-VALUE');
    });
})->with([
    'no fields' => ['O:%d:"%s":0:{}'],
    'a field' => ['O:%d:"%s":1:{s:3:"url";s:12:"SECRET-VALUE";}'],
    'inside an array' => ['a:1:{i:0;O:%d:"%s":0:{}}'],
]);
