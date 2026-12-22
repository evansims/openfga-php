<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Authentication\{ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Client;
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, NetworkError, NetworkException};

use function bin2hex;
use function random_bytes;

describe('pre-shared key', function (): void {
    test('a bare key authenticates', function (): void {
        $client = new Client(
            url: getPresharedOpenFgaUrl(),
            authentication: new TokenAuthentication('integration-test-key'),
        );

        $result = $client->listStores();

        expect($result->succeeded())->toBeTrue();
    });

    test('a key that already has the scheme authenticates', function (): void {
        $client = new Client(
            url: getPresharedOpenFgaUrl(),
            authentication: new TokenAuthentication('Bearer integration-test-key'),
        );

        $result = $client->listStores();

        expect($result->succeeded())->toBeTrue();
    });

    test('a wrong key is refused by the server', function (): void {
        $client = new Client(
            url: getPresharedOpenFgaUrl(),
            authentication: new TokenAuthentication('not-the-integration-test-key'),
        );

        $result = $client->listStores();

        expect($result->failed())->toBeTrue()
            ->and($result->err())->toBeInstanceOf(NetworkException::class)
            ->and($result->err()->kind())->toBe(NetworkError::Unauthenticated);
    });

    test('a wrong key fails the streamed list before it returns', function (): void {
        $client = new Client(
            url: getPresharedOpenFgaUrl(),
            authentication: new TokenAuthentication('not-the-integration-test-key'),
        );

        $result = $client->streamedListObjects(
            store: '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            model: '01ARZ3NDEKTSV4RRFFQ69G5FAW',
            type: 'document',
            relation: 'viewer',
            user: 'user:anne',
        );

        expect($result->failed())->toBeTrue()
            ->and($result->err())->toBeInstanceOf(NetworkException::class)
            ->and($result->err()->kind())->toBe(NetworkError::Unauthenticated);
    });

    test('no authentication is refused by the server', function (): void {
        $client = new Client(url: getPresharedOpenFgaUrl());

        $result = $client->listStores();

        expect($result->failed())->toBeTrue()
            ->and($result->err())->toBeInstanceOf(NetworkException::class)
            ->and($result->err()->kind())->toBe(NetworkError::Unauthenticated);
    });
});

describe('client credentials', function (): void {
    test('a fetched token authenticates', function (): void {
        $client = new Client(
            url: getOidcOpenFgaUrl(),
            authentication: new ClientCredentialAuthentication(
                clientId: 'openfga-php-tests',
                clientSecret: 'integration-secret',
                audience: 'openfga-integration',
                issuer: getTokenIssuerUrl(),
            ),
        );

        $created = $client->createStore(name: 'client-credentials-' . bin2hex(random_bytes(5)));

        expect($created->succeeded())->toBeTrue();

        $deleted = $client->deleteStore(store: $created->unwrap()->getId());

        expect($deleted->succeeded())->toBeTrue();
    });

    test('the token request carries the scope', function (): void {
        $authentication = new ClientCredentialAuthentication(
            clientId: 'openfga-php-tests',
            clientSecret: 'integration-secret',
            audience: 'openfga-integration',
            issuer: getTokenIssuerUrl(),
            scope: 'openfga.read openfga.write',
        );
        $client = new Client(url: getOidcOpenFgaUrl(), authentication: $authentication);

        expect($client->listStores()->succeeded())->toBeTrue();
        expect($authentication->getToken()?->getScope())->toBe('openfga.read openfga.write');
    });

    test('a token for another audience is refused by the server and the error is returned', function (): void {
        $client = new Client(
            url: getOidcOpenFgaUrl(),
            authentication: new ClientCredentialAuthentication(
                clientId: 'openfga-php-tests',
                clientSecret: 'integration-secret',
                audience: 'somewhere-else',
                issuer: getTokenIssuerUrl(),
            ),
        );

        $result = $client->listStores();

        expect($result->failed())->toBeTrue()
            ->and($result->err())->toBeInstanceOf(NetworkException::class)
            ->and($result->err()->kind())->toBe(NetworkError::Unauthenticated);
    });

    test('an unreachable issuer fails the call', function (): void {
        $client = new Client(
            url: getOidcOpenFgaUrl(),
            authentication: new ClientCredentialAuthentication(
                clientId: 'openfga-php-tests',
                clientSecret: 'integration-secret',
                audience: 'openfga-integration',
                issuer: 'http://127.0.0.1:9/default/token',
            ),
        );

        $result = $client->listStores();

        expect($result->failed())->toBeTrue()
            ->and($result->err())->toBeInstanceOf(AuthenticationException::class)
            ->and($result->err()->kind())->toBe(AuthenticationError::TokenRequestFailed);
    });
});
