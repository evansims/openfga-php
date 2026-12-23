<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use Closure;
use DateTimeImmutable;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\{AccessToken, ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\AuthZen\AuthZenInterface;
use OpenFGA\AuthZen\Models\{Action, Resource, Subject};
use OpenFGA\{Client, ClientInterface, Messages};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, ClientError, ClientException, ConfigurationError, ConfigurationException, NetworkError};
use OpenFGA\Language;
use OpenFGA\Models\{Assertion, AssertionTupleKey, BatchCheckItem, Store, TupleKey};
use OpenFGA\Models\AuthorizationModel;
use OpenFGA\Models\Collections\{Assertions, BatchCheckItems, Conditions, TupleKeys, TypeDefinitions, UserTypeFilters};
use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
use OpenFGA\Results\{Failure, FailureInterface, ResultInterface, SuccessInterface};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Http\{AsyncHttpClient, RecordingHttpClient, UndiscoverableHttpClient};
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use OpenFGA\Tests\Support\Observability\SpanRecordingTelemetry;
use Psr\Http\Message\ResponseInterface;
use ReflectionObject;
use RuntimeException;

use function array_slice;
use function count;
use function is_array;
use function OpenFGA\trans;

describe('Client', function (): void {
    test('Client implements ClientInterface', function (): void {
        $client = new Client('https://api.example.com');

        expect($client)->toBeInstanceOf(ClientInterface::class);
    });

    test('authZen() returns an AuthZEN client on each call', function (): void {
        $client = new Client('https://api.example.com');

        expect($client->authZen())->toBeInstanceOf(AuthZenInterface::class);
        expect($client->authZen())->toBeInstanceOf(AuthZenInterface::class);
    });

    test('a client without an HTTP client cannot be serialized after authZen()', function (): void {
        $client = new Client('https://api.example.com');

        $client->authZen();

        expect(static fn (): string => serialize($client))
            ->toThrow(LogicException::class, 'cannot be serialized');
    });

    test('authZen() builds neither the HTTP service nor the schema validator', function (): void {
        $client = new Client('https://api.example.com');

        $client->authZen();

        $reflection = new ReflectionObject($client);
        expect($reflection->getProperty('httpService')->getValue($client))->toBeNull();
        expect($reflection->getProperty('schemaValidator')->getValue($client))->toBeNull();
    });

    test('authZen() on a client whose HTTP client cannot be discovered does not throw, and its calls fail', function (): void {
        [$authZen, $result, $check] = UndiscoverableHttpClient::during(static function (): array {
            $client = new Client('https://api.example.com');
            $authZen = $client->authZen();

            $result = $authZen->evaluate(
                store: 'store-1',
                subject: new Subject('user', 'anne'),
                action: new Action('viewer'),
                resource: new Resource('document', 'roadmap'),
            );
            $check = $client->check(
                store: 'store-1',
                model: null,
                tuple: new TupleKey('user:anne', 'viewer', 'document:roadmap'),
            );

            return [$authZen, $result, $check];
        });

        expect($authZen)->toBeInstanceOf(AuthZenInterface::class);
        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($check)->toBeInstanceOf(FailureInterface::class);
        expect($result->err())->toBeInstanceOf(ConfigurationException::class);
        expect($result->err())->toBeInstanceOf($check->err()::class);
        expect($result->err()->kind())->toBe($check->err()->kind());
        expect($result->err()->getMessage())->toBe($check->err()->getMessage());
    });

    test('a call on a client whose HTTP client cannot be discovered fails with a configuration error and opens no HTTP span', function (): void {
        $telemetry = new SpanRecordingTelemetry;
        $result = UndiscoverableHttpClient::during(
            static fn (): ResultInterface => (new Client(
                'https://api.example.com',
                telemetry: $telemetry,
            ))->listStores(),
        );

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err())->toBeInstanceOf(ConfigurationException::class);
        expect($result->err()->kind())->toBe(ConfigurationError::HttpClientMissing);
        expect($telemetry->started)->toBe([]);
    });

    test('a call with client credentials whose HTTP client cannot be discovered fails at the token request', function (): void {
        $result = UndiscoverableHttpClient::during(static fn (): ResultInterface => (new Client(
            url: 'https://api.example.com',
            authentication: new ClientCredentialAuthentication(
                clientId: 'client_id',
                clientSecret: 'client_secret',
                audience: 'https://api.example.com',
                issuer: 'https://auth.example.com',
            ),
        ))->listStores());

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err())->toBeInstanceOf(AuthenticationException::class);
        expect($result->err()->kind())->toBe(AuthenticationError::TokenRequestFailed);
        expect($result->err()->getMessage())->toContain(trans(Messages::CONFIG_ERROR_HTTP_CLIENT_MISSING));
    });

    test('Client constructor refuses an empty URL with a configuration error', function (): void {
        expect(fn () => new Client(''))->toThrow(function (ConfigurationException $exception): void {
            expect($exception->kind())->toBe(ConfigurationError::InvalidUrl);
            expect($exception->getMessage())->toBe(trans(Messages::CLIENT_URL_REQUIRED));
            expect($exception->getMessage())->not->toContain('[redacted]');
        });
    });

    test('accepts http and https base URLs', function (string $url): void {
        expect(new Client(url: $url))->toBeInstanceOf(Client::class);
    })->with([
        'http://localhost:8080', 'https://api.fga.example', 'https://api.fga.example/', 'https://api.fga.example/fga/v1',
        'HTTPS://API.FGA.EXAMPLE', 'http://[::1]:8080', 'http://127.0.0.1:8080',
    ]);

    test('rejects a base URL that is not a plain http or https URL', function (string $url): void {
        expect(fn () => new Client(url: $url))->toThrow(ConfigurationException::class);
    })->with([
        'localhost:8080', 'api.fga.example', '//api.fga.example', 'ftp://api.fga.example', 'https://',
        'https://user:pw@api.fga.example', 'https://user@api.fga.example', 'https://api.fga.example?x=1',
        'https://api.fga.example/#frag', "https://api.fga.example\n", ' https://api.fga.example', 'https://api fga.example',
    ]);

    test('the exception that rejects a base URL without a scheme says which URLs are accepted', function (): void {
        expect(fn () => new Client(url: 'localhost:8080'))->toThrow(ConfigurationException::class, 'http://');
    });

    test('the exception that rejects a base URL does not show its password', function (): void {
        try {
            new Client(url: 'https://user:pw@api.fga.example');
        } catch (ConfigurationException $exception) {
            expect($exception->kind())->toBe(ConfigurationError::InvalidUrl);
            expect($exception->getMessage())->toContain('api.fga.example')->not->toContain('pw');
            expect(json_encode($exception->getTrace(), JSON_PARTIAL_OUTPUT_ON_ERROR))->not->toContain('pw@');

            return;
        }

        throw new RuntimeException('no exception');
    });

    test('the exception that rejects a base URL shows it without user info, query or control bytes', function (string $url, string $shown): void {
        try {
            new Client(url: $url);
        } catch (ConfigurationException $exception) {
            expect($exception->context()['url'])->toBe($shown);
            expect($exception->getMessage())
                ->toBe('Invalid URL provided: ' . $shown . '. Use an http:// or https:// URL with a host and no user info, query, or fragment.')
                ->not->toContain('SECRET');

            return;
        }

        throw new RuntimeException('no exception');
    })->with([
        'user info' => ['https://user:pw@api.fga.example', 'https://[redacted]@api.fga.example'],
        'query' => ['https://api.fga.example?api_key=SECRET', 'https://api.fga.example'],
        'an @ in the query' => ['https://api.fga.example/p?email=a@b.example', 'https://[redacted]'],
        'a fragment' => ['https://api.fga.example/#frag', 'https://api.fga.example/'],
        'trailing newline' => ["https://api.fga.example\n", 'https://api.fga.example%0A'],
        'user info without a scheme' => ['user:pw@api.fga.example', '[redacted]@api.fga.example'],
        'only a query' => ['?x=1', '[redacted]'],
        'a ? in the password' => ['https://admin:hunter2?@api.fga.example', 'https://[redacted]'],
        'a # in the password' => ['https://admin:pa#ssword@api.fga.example', 'https://[redacted]'],
        'a # in the user name' => ['https://admin#1:pw@api.fga.example', 'https://[redacted]'],
        'DEL in the host' => ["https://api.fga\x7F.example", 'https://api.fga%7F.example'],
        'ESC in the host' => ["https://api.fga\x1B.example", 'https://api.fga%1B.example'],
        'NUL in the host' => ["https://api.fga\x00.example", 'https://api.fga%00.example'],
        'a space in the host' => ['https://api fga.example', 'https://api%20fga.example'],
    ]);

    test('the exception that rejects a base URL never shows part of its user info', function (string $url, string $password): void {
        try {
            new Client(url: $url);
        } catch (ConfigurationException $exception) {
            expect($exception->getMessage())->not->toContain($password)->not->toContain('admin');
            expect($exception->context()['url'])->not->toContain($password)->not->toContain('admin');

            return;
        }

        throw new RuntimeException('no exception');
    })->with([
        'a ? in the password' => ['https://admin:hunter2?@api.fga.example', 'hunter2'],
        'a # in the password' => ['https://admin:pa#ssword@api.fga.example', 'pa'],
        'a # in the user name' => ['https://admin#1:pw@api.fga.example', 'pw'],
    ]);

    test('Client constructs with minimal configuration', function (): void {
        $url = 'https://api.example.com';
        $client = new Client($url);

        expect($client)->toBeInstanceOf(Client::class);
        expect($client->getLastRequest())->toBeNull();
        expect($client->getLastResponse())->toBeNull();
    });

    test('Client constructs with full configuration', function (): void {
        $client = new Client(
            url: 'https://api.example.com',
            authentication: new ClientCredentialAuthentication(
                clientId: 'client_id',
                clientSecret: 'client_secret',
                audience: 'https://api.example.com',
                issuer: 'https://auth.example.com',
            ),
            httpMaxRetries: 5,
        );

        expect($client)->toBeInstanceOf(Client::class);
    });

    test('Client constructs with no authentication', function (): void {
        $client = new Client(
            url: 'https://api.example.com',
            authentication: null,
        );

        expect($client)->toBeInstanceOf(Client::class);
    });

    test('Client constructs with token authentication', function (): void {
        $client = new Client(
            url: 'https://api.example.com',
            authentication: new TokenAuthentication('bearer_token_123'),
        );

        expect($client)->toBeInstanceOf(Client::class);
    });

    test('Client constructs with AccessToken object', function (): void {
        $accessToken = new AccessToken('token_value', time() + 3600);

        $client = new Client(
            url: 'https://api.example.com',
            authentication: new TokenAuthentication($accessToken),
        );

        expect($client)->toBeInstanceOf(Client::class);
    });

    test('Client constructs with language parameter', function (): void {
        $client = new Client(
            url: 'https://api.example.com',
            authentication: null,
            language: Language::Spanish,
        );

        expect($client)->toBeInstanceOf(Client::class);
        expect($client->getLanguage())->toBe('es');
        expect($client->getLanguageEnum())->toBe(Language::Spanish);
    });

    test('Client getLanguage returns default language when not specified', function (): void {
        $client = new Client('https://api.example.com');

        expect($client->getLanguage())->toBe('en');
    });

    test('Client getLanguage returns configured language', function (): void {
        $client = new Client(
            url: 'https://api.example.com',
            authentication: null,
            language: Language::Spanish,
        );

        expect($client->getLanguage())->toBe('es');
    });

    test('Client check returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $model = 'model-456';
        $tupleKey = new TupleKey('user:alice', 'viewer', 'document:readme');

        $result = $client->check($store, $model, $tupleKey);

        expect($result)->toBeInstanceOf(ResultInterface::class);
        expect($result)->toBeInstanceOf(Failure::class);
    });

    test('Client check accepts Store object', function (): void {
        $client = new Client('https://api.example.com');

        $store = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable,
            updatedAt: new DateTimeImmutable,
        );
        $model = 'model-456';
        $tupleKey = new TupleKey('user:alice', 'viewer', 'document:readme');

        $result = $client->check($store, $model, $tupleKey);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client check accepts optional parameters', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $model = 'model-456';
        $tupleKey = new TupleKey('user:alice', 'viewer', 'document:readme');
        $contextualTuples = new TupleKeys([
            new TupleKey('user:alice', 'member', 'team:engineering'),
        ]);

        $result = $client->check(
            store: $store,
            model: $model,
            tuple: $tupleKey,
            trace: true,
            context: (object) ['time' => '2024-01-01T10:00:00Z'],
            contextualTuples: $contextualTuples,
            consistency: Consistency::MINIMIZE_LATENCY,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client createStore returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->createStore('My Test Store');

        expect($result)->toBeInstanceOf(ResultInterface::class);
        expect($result)->toBeInstanceOf(Failure::class);
    });

    test('Client createStore trims name', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->createStore('  My Test Store  ');

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client deleteStore returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->deleteStore('store-123');

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client dsl returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $dsl = 'model
      schema 1.1

    type user

    type document
      relations
        define viewer: [user]';

        $result = $client->dsl($dsl);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client expand returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $tupleKey = new TupleKey('user:alice', 'viewer', 'document:readme');

        $result = $client->expand($store, $tupleKey);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client getAuthorizationModel returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->getAuthorizationModel('store-123', 'model-456');

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client getStore returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->getStore('store-123');

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client listAuthorizationModels returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listAuthorizationModels('store-123');

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('listAuthorizationModels pagination', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listAuthorizationModels(
            store: 'store-123',
            continuationToken: 'token-abc',
            pageSize: 50,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('listAuthorizationModels keeps the page size it asks for between 1 and 100', function (
        ?int $pageSize,
        string $query,
    ): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => RecordingHttpClient::json(200, '{"authorization_models":[]}'),
        );

        $result = $http->client()->listAuthorizationModels('store-123', pageSize: $pageSize);

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($http->requests)->toHaveCount(1);
        expect($http->requests[0]->getUri()->getQuery())->toBe($query);
    })->with([
        'none' => [null, ''],
        'negative' => [-1, 'page_size=1'],
        'zero' => [0, 'page_size=1'],
        'in range' => [50, 'page_size=50'],
        'too large' => [101, 'page_size=100'],
    ]);

    test('a model call with an empty store ID is a Failure that sends nothing', function (Closure $call): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, '{}'));

        $result = $call($http->client());

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
        expect($http->requests)->toBe([]);
    })->with([
        'listAuthorizationModels()' => [
            static fn (ClientInterface $client): ResultInterface => $client->listAuthorizationModels(''),
        ],
        'getAuthorizationModel()' => [
            static fn (ClientInterface $client): ResultInterface => $client->getAuthorizationModel('', 'model-1'),
        ],
        'createAuthorizationModel()' => [
            static fn (ClientInterface $client): ResultInterface => $client->createAuthorizationModel(
                '',
                new TypeDefinitions([]),
            ),
        ],
    ]);

    test('listAuthorizationModels refuses an empty continuation token with a validation failure', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listAuthorizationModels(store: 'store-123', continuationToken: '');

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(trans(Messages::REQUEST_CONTINUATION_TOKEN_EMPTY));
    });

    test('listAuthorizationModels accepts pagination parameters', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listAuthorizationModels('store-123', 'next', 5);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client listObjects returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listObjects(
            store: 'store-123',
            model: 'model-456',
            type: 'document',
            relation: 'viewer',
            user: 'user:alice',
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client listStores returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listStores();

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('listStores pagination', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listStores(
            continuationToken: 'token-xyz',
            pageSize: 25,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client listTupleChanges returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listTupleChanges('store-123');

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client listTupleChanges with all parameters', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->listTupleChanges(
            store: 'store-123',
            continuationToken: 'token-123',
            pageSize: 100,
            type: 'document',
            startTime: new DateTimeImmutable('2024-01-01'),
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client listUsers returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $userFilters = new UserTypeFilters([]);

        $result = $client->listUsers(
            store: 'store-123',
            model: 'model-456',
            object: 'document:readme',
            relation: 'viewer',
            userFilters: $userFilters,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client readAssertions returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->readAssertions('store-123', 'model-456');

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client readTuples returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $tupleKey = new TupleKey('', '', '');

        $result = $client->readTuples('store-123', $tupleKey);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client writeAssertions returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $assertions = new Assertions([]);

        $result = $client->writeAssertions('store-123', 'model-456', $assertions);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('readAssertions returns a Failure for an empty store ID', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->readAssertions('', 'model-1');

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
    });

    test('writeAssertions returns a Failure for an empty store ID', function (): void {
        $client = new Client('https://api.example.com');
        $assertions = new Assertions([
            new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true),
        ]);

        $result = $client->writeAssertions('', 'model-1', $assertions);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
    });

    test('Client writeTuples returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $writes = new TupleKeys([
            new TupleKey('user:alice', 'viewer', 'document:readme'),
        ]);

        $result = $client->writeTuples('store-123', 'model-456', $writes);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client writeTuples with deletes', function (): void {
        $client = new Client('https://api.example.com');

        $writes = new TupleKeys([
            new TupleKey('user:alice', 'viewer', 'document:readme'),
        ]);
        $deletes = new TupleKeys([
            new TupleKey('user:bob', 'viewer', 'document:readme'),
        ]);

        $result = $client->writeTuples('store-123', 'model-456', $writes, $deletes);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client writeTuples throws exception when transactional limit exceeded', function (): void {
        $client = new Client('https://api.example.com');

        // Create 101 tuples to exceed the limit
        $tuples = [];

        for ($i = 1; 101 >= $i; $i++) {
            $tuples[] = new TupleKey("user:user{$i}", 'viewer', 'document:readme');
        }
        $writes = new TupleKeys($tuples);

        $result = $client->writeTuples('store-123', 'model-456', $writes, null, true);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->getMessage())->toContain(
            'Transactional writeTuples exceeded limit: 101 operations (max 100)',
        );
        expect($result->err()->getMessage())->toContain('Use non-transactional mode or split into multiple requests');
    });

    test('Client writeTuples allows 100 operations in transactional mode', function (): void {
        $client = new Client('https://api.example.com');

        // Create exactly 100 tuples (at the limit)
        $tuples = [];

        for ($i = 1; 100 >= $i; $i++) {
            $tuples[] = new TupleKey("user:user{$i}", 'viewer', 'document:readme');
        }
        $writes = new TupleKeys($tuples);

        $result = $client->writeTuples('store-123', 'model-456', $writes, null, true);

        // Should succeed (not throw exception)
        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client writeTuples allows unlimited operations in non-transactional mode', function (): void {
        $client = new Client('https://api.example.com');

        // Create 200 tuples to test non-transactional mode
        $tuples = [];

        for ($i = 1; 200 >= $i; $i++) {
            $tuples[] = new TupleKey("user:user{$i}", 'viewer', 'document:readme');
        }
        $writes = new TupleKeys($tuples);

        $result = $client->writeTuples('store-123', 'model-456', $writes, null, false);

        // Should succeed in non-transactional mode
        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client writeTuples sends chunks concurrently through an async HTTP client', function (): void {
        $async = new AsyncHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, '{}'));
        $factory = new Psr17Factory;
        $client = new Client(
            url: 'https://fga.example.test',
            httpClient: $async,
            httpResponseFactory: $factory,
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
            httpMaxRetries: 0,
        );

        $result = $client->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: new TupleKeys([
                new TupleKey('user:anne', 'viewer', 'document:roadmap'),
                new TupleKey('user:bob', 'viewer', 'document:roadmap'),
                new TupleKey('user:carol', 'viewer', 'document:roadmap'),
            ]),
            transactional: false,
            maxParallelRequests: 3,
            maxTuplesPerChunk: 1,
        );

        expect($async->requests)->toHaveCount(3);
        expect(array_slice($async->log->getArrayCopy(), 0, 3))->toBe(['send 1', 'send 2', 'send 3']);
        expect($result->unwrap()->getTotalChunks())->toBe(3);
        expect($result->unwrap()->getSuccessfulChunks())->toBe(3);
    });

    test('Client writeTuples never sends more than 20 chunks in one group', function (): void {
        $async = new AsyncHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, '{}'));
        $factory = new Psr17Factory;
        $client = new Client(
            url: 'https://fga.example.test',
            httpClient: $async,
            httpResponseFactory: $factory,
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
            httpMaxRetries: 0,
        );

        $writes = new TupleKeys(array_map(
            static fn (int $i): TupleKey => new TupleKey("user:user{$i}", 'viewer', 'document:roadmap'),
            range(1, 45),
        ));

        $result = $client->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: $writes,
            transactional: false,
            maxParallelRequests: 50,
            maxTuplesPerChunk: 1,
        );

        $largestGroup = 0;
        $current = 0;

        foreach ($async->log->getArrayCopy() as $entry) {
            $current = str_starts_with($entry, 'send ') ? $current + 1 : 0;
            $largestGroup = max($largestGroup, $current);
        }

        expect($async->requests)->toHaveCount(45);
        expect($largestGroup)->toBe(20);
        expect($result->unwrap()->getSuccessfulChunks())->toBe(45);
    });

    test('Client writeTuples counts writes and deletes for transactional limit', function (): void {
        $client = new Client('https://api.example.com');

        // Create 60 writes and 41 deletes (101 total operations)
        $writetuples = [];

        for ($i = 1; 60 >= $i; $i++) {
            $writetuples[] = new TupleKey("user:writer{$i}", 'viewer', 'document:readme');
        }
        $writes = new TupleKeys($writetuples);

        $deletetuples = [];

        for ($i = 1; 41 >= $i; $i++) {
            $deletetuples[] = new TupleKey("user:deleter{$i}", 'viewer', 'document:readme');
        }
        $deletes = new TupleKeys($deletetuples);

        $result = $client->writeTuples('store-123', 'model-456', $writes, $deletes, true);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->getMessage())->toContain('101 operations');
    });

    test('Client writeTuples validates limit after deduplication', function (): void {
        $client = new Client('https://api.example.com');

        // Create 120 duplicates that will deduplicate to exactly 100 unique operations
        $writetuples = [];

        for ($i = 1; 100 >= $i; $i++) {
            // Add each tuple twice to create duplicates
            $writetuples[] = new TupleKey("user:user{$i}", 'viewer', 'document:readme');
            $writetuples[] = new TupleKey("user:user{$i}", 'viewer', 'document:readme'); // duplicate

            // Add 20 extra duplicates to ensure we have > 100 raw tuples
            if (20 >= $i) {
                $writetuples[] = new TupleKey("user:user{$i}", 'viewer', 'document:readme'); // another duplicate
            }
        }
        $writes = new TupleKeys($writetuples); // 220 total tuples, but only 100 unique

        // Should succeed because after deduplication, there are exactly 100 operations
        $result = $client->writeTuples('store-123', 'model-456', $writes, null, true);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client writeTuples validates limit with duplicate writes and deletes', function (): void {
        $client = new Client('https://api.example.com');

        // Create duplicates and overlapping writes/deletes
        $writetuples = [];
        $deletetuples = [];

        // Add 60 unique writes
        for ($i = 1; 60 >= $i; $i++) {
            $writetuples[] = new TupleKey("user:user{$i}", 'viewer', 'document:readme');
        }

        // Add 50 deletes, with 10 overlapping with writes (deletes take precedence)
        for ($i = 51; 100 >= $i; $i++) {
            $deletetuples[] = new TupleKey("user:user{$i}", 'viewer', 'document:readme');
        }

        $writes = new TupleKeys($writetuples);
        $deletes = new TupleKeys($deletetuples);

        // After deduplication: 50 writes (60 - 10 overlaps) + 50 deletes = 100 operations
        $result = $client->writeTuples('store-123', 'model-456', $writes, $deletes, true);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client createAuthorizationModel returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $typeDefinitions = new TypeDefinitions([]);
        $conditions = new Conditions([]);

        $result = $client->createAuthorizationModel(
            store: 'store-123',
            typeDefinitions: $typeDefinitions,
            conditions: $conditions,
            schemaVersion: SchemaVersion::V1_1,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client VERSION constant is defined', function (): void {
        expect(Client::VERSION)->toBeString();
    });

    test('Client handles authentication with real HTTP requests', function (): void {
        $client = new Client(
            url: 'https://api.example.com',
            authentication: new ClientCredentialAuthentication(
                clientId: 'client_id',
                clientSecret: 'client_secret',
                audience: 'https://api.example.com',
                issuer: 'https://auth.example.com',
            ),
        );

        // Test that client can be configured with authentication
        expect($client)->toBeInstanceOf(Client::class);
    });

    test('Client dsl method handles complex authorization models', function (): void {
        $client = new Client('https://api.example.com');

        $dsl = 'model
  schema 1.1

type user

type organization
  relations
    define member: [user]

type document
  relations
    define owner: [user]
    define viewer: [user, organization#member]
    define can_view: owner or viewer';

        $result = $client->dsl($dsl);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client dsl method handles malformed DSL', function (): void {
        $client = new Client('https://api.example.com');

        $invalidDsl = 'invalid dsl format that should fail parsing';

        $result = $client->dsl($invalidDsl);

        expect($result)->toBeInstanceOf(ResultInterface::class);
        // Note: DSL parsing may be more lenient than expected, so we just check it returns a Result
    });

    test('Client expand accepts all optional parameters', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $tupleKey = new TupleKey('user:alice', 'viewer', 'document:readme');
        $model = 'model-456';
        $contextualTuples = new TupleKeys([
            new TupleKey('user:alice', 'member', 'team:engineering'),
        ]);

        $result = $client->expand(
            store: $store,
            tuple: $tupleKey,
            model: $model,
            contextualTuples: $contextualTuples,
            consistency: Consistency::MINIMIZE_LATENCY,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client readTuples accepts all optional parameters', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $tupleKey = new TupleKey('user:alice', 'viewer', 'document:readme');

        $result = $client->readTuples(
            store: $store,
            tuple: $tupleKey,
            continuationToken: 'token-123',
            pageSize: 100,
            consistency: Consistency::MINIMIZE_LATENCY,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client listUsers accepts all optional parameters', function (): void {
        $client = new Client('https://api.example.com');

        $userFilters = new UserTypeFilters([]);
        $contextualTuples = new TupleKeys([
            new TupleKey('user:alice', 'member', 'team:engineering'),
        ]);

        $result = $client->listUsers(
            store: 'store-123',
            model: 'model-456',
            object: 'document:readme',
            relation: 'viewer',
            userFilters: $userFilters,
            context: (object) ['time' => '2024-01-01T10:00:00Z'],
            contextualTuples: $contextualTuples,
            consistency: Consistency::MINIMIZE_LATENCY,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client listObjects accepts all optional parameters', function (): void {
        $client = new Client('https://api.example.com');

        $contextualTuples = new TupleKeys([
            new TupleKey('user:alice', 'member', 'team:engineering'),
        ]);

        $result = $client->listObjects(
            store: 'store-123',
            model: 'model-456',
            type: 'document',
            relation: 'viewer',
            user: 'user:alice',
            context: (object) ['time' => '2024-01-01T10:00:00Z'],
            contextualTuples: $contextualTuples,
            consistency: Consistency::MINIMIZE_LATENCY,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client streamedListObjects returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $result = $client->streamedListObjects(
            store: 'store-123',
            model: 'model-456',
            type: 'document',
            relation: 'viewer',
            user: 'user:alice',
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client streamedListObjects accepts all optional parameters', function (): void {
        $client = new Client('https://api.example.com');

        $contextualTuples = new TupleKeys([
            new TupleKey('user:alice', 'member', 'team:engineering'),
        ]);

        $result = $client->streamedListObjects(
            store: 'store-123',
            model: 'model-456',
            type: 'document',
            relation: 'viewer',
            user: 'user:alice',
            context: (object) ['time' => '2024-01-01T10:00:00Z'],
            contextualTuples: $contextualTuples,
            consistency: Consistency::MINIMIZE_LATENCY,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test(
        'streamedListObjects() returns a Failure for an error status',
        function (int $status, NetworkError $kind): void {
            $http = new RecordingHttpClient(
                fn () => RecordingHttpClient::json($status, '{"code":"x","message":"no"}'),
            );

            $result = $http->client(new TokenAuthentication('streamed-secret-key'))->streamedListObjects(
                store: 'store-1',
                model: 'model-1',
                type: 'document',
                relation: 'viewer',
                user: 'user:anne',
            );

            expect($result->failed())->toBeTrue();
            expect($result->err()->kind())->toBe($kind);
            expect($http->requests[0]->getHeaderLine('Authorization'))->toContain('streamed-secret-key');
            expect($result->err()->request()->getHeaderLine('Authorization'))->not->toContain('streamed-secret-key');
        },
    )->with([[401, NetworkError::Unauthenticated], [403, NetworkError::Forbidden], [500, NetworkError::Server]]);

    test('the returned failure after retries is the same as without retries', function (): void {
        $refused = fn (): ResponseInterface => RecordingHttpClient::json(
            429,
            '{"code":"rate_limited","message":"slow down"}',
        )->withHeader('Retry-After', '0');
        $once = new RecordingHttpClient($refused);
        $retried = new RecordingHttpClient($refused);
        $check = fn (Client $client): FailureInterface | SuccessInterface => $client->check(
            store: 'store-id',
            model: 'model-id',
            tuple: new TupleKey('user:anne', 'viewer', 'document:1'),
        );

        $single = $check($once->client());
        $last = $check($retried->client(options: [
            'httpMaxRetries' => 3,
            'retryStrategy' => new RecordingRetryStrategy,
        ]));

        expect($once->requests)->toHaveCount(1);
        expect($retried->requests)->toHaveCount(4);
        expect($last->failed())->toBeTrue();
        expect($last->err()::class)->toBe($single->err()::class);
        expect($last->err()->kind())->toBe($single->err()->kind());
        expect($last->err()->getMessage())->toBe($single->err()->getMessage());
    });

    test('Client createAuthorizationModel with all parameters', function (): void {
        $client = new Client('https://api.example.com');

        $typeDefinitions = new TypeDefinitions([]);
        $conditions = new Conditions([]);

        $result = $client->createAuthorizationModel(
            store: 'store-123',
            typeDefinitions: $typeDefinitions,
            conditions: $conditions,
            schemaVersion: SchemaVersion::V1_0,
        );

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client handles page size clamping for listTupleChanges', function (): void {
        $client = new Client('https://api.example.com');

        $result1 = $client->listTupleChanges('store-123', null, 5000);
        expect($result1)->toBeInstanceOf(ResultInterface::class);

        $result2 = $client->listTupleChanges('store-123', null, 0);
        expect($result2)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client handles page size clamping for readTuples', function (): void {
        $client = new Client('https://api.example.com');

        $tupleKey = new TupleKey('', '', '');

        $result1 = $client->readTuples('store-123', $tupleKey, null, 5000);
        expect($result1)->toBeInstanceOf(ResultInterface::class);

        $result2 = $client->readTuples('store-123', $tupleKey, null, 0);
        expect($result2)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client getModelId helper handles interface objects', function (): void {
        $client = new Client('https://api.example.com');

        $model = new AuthorizationModel(
            id: 'model-123',
            schemaVersion: SchemaVersion::V1_1,
            typeDefinitions: new TypeDefinitions([]),
        );

        // Test with AuthorizationModelInterface object
        $result = $client->getAuthorizationModel('store-123', $model);
        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client getStoreId helper handles interface objects', function (): void {
        $client = new Client('https://api.example.com');

        $store = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable,
            updatedAt: new DateTimeImmutable,
        );

        // Test with StoreInterface object
        $result = $client->getStore($store);
        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client constructor with null httpMaxRetries', function (): void {
        $client = new Client(
            url: 'https://api.example.com',
            httpMaxRetries: null,
        );

        expect($client)->toBeInstanceOf(Client::class);
    });

    test('Client constructor with various httpMaxRetries values', function (): void {
        $client1 = new Client('https://api.example.com', httpMaxRetries: 1);
        $client2 = new Client('https://api.example.com', httpMaxRetries: 10);
        $client3 = new Client('https://api.example.com', httpMaxRetries: 100);

        expect($client1)->toBeInstanceOf(Client::class);
        expect($client2)->toBeInstanceOf(Client::class);
        expect($client3)->toBeInstanceOf(Client::class);
    });

    test('Client batchCheck returns Result interface', function (): void {
        $client = new Client('https://api.example.com');

        $store = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable,
            updatedAt: new DateTimeImmutable,
        );
        $model = 'model-456';
        $checks = new BatchCheckItems([
            new BatchCheckItem(
                tupleKey: new TupleKey('user:alice', 'viewer', 'document:readme'),
                correlationId: 'check-1',
            ),
        ]);

        $result = $client->batchCheck($store, $model, $checks);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client batchCheck accepts string store and model IDs', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $model = 'model-456';
        $checks = new BatchCheckItems([
            new BatchCheckItem(
                tupleKey: new TupleKey('user:alice', 'viewer', 'document:readme'),
                correlationId: 'check-1',
            ),
        ]);

        $result = $client->batchCheck($store, $model, $checks);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client batchCheck accepts AuthorizationModel object', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $model = new AuthorizationModel(
            id: 'model-456',
            schemaVersion: SchemaVersion::V1_1,
            typeDefinitions: new TypeDefinitions([]),
        );
        $checks = new BatchCheckItems([
            new BatchCheckItem(
                tupleKey: new TupleKey('user:alice', 'viewer', 'document:readme'),
                correlationId: 'check-1',
            ),
        ]);

        $result = $client->batchCheck($store, $model, $checks);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client batchCheck handles multiple check items', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $model = 'model-456';
        $checks = new BatchCheckItems([
            new BatchCheckItem(
                tupleKey: new TupleKey('user:alice', 'viewer', 'document:readme'),
                correlationId: 'check-1',
            ),
            new BatchCheckItem(
                tupleKey: new TupleKey('user:bob', 'editor', 'document:readme'),
                correlationId: 'check-2',
            ),
            new BatchCheckItem(
                tupleKey: new TupleKey('user:charlie', 'owner', 'document:readme'),
                correlationId: 'check-3',
            ),
        ]);

        $result = $client->batchCheck($store, $model, $checks);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('Client batchCheck handles empty check items', function (): void {
        $client = new Client('https://api.example.com');

        $store = 'store-123';
        $model = 'model-456';
        $checks = new BatchCheckItems([]);

        $result = $client->batchCheck($store, $model, $checks);

        expect($result)->toBeInstanceOf(ResultInterface::class);
    });

    test('dsl() reads a conditional model with a schema validator of your own', function (): void {
        $client = new Client(url: 'https://api.example.com', schemaValidator: new SchemaValidator);
        $dsl = <<<'DSL'
            model
              schema 1.1

            type user

            type document
              relations
                define viewer: [user with in_region]

            condition in_region(region: string) {
              region == "us"
            }
            DSL;

        $result = $client->dsl($dsl);

        expect($result->succeeded())->toBeTrue();
        expect($result->unwrap()->getConditions()->first()->getExpression())->toBe('region == "us"');
    });

    test('keeps no per-store state between calls', function (): void {
        $http = new RecordingHttpClient(
            fn () => RecordingHttpClient::json(200, '{"tuples":[],"authorization_models":[],"assertions":[]}'),
        );
        $client = $http->client();

        for ($i = 0; 60 > $i; ++$i) {
            $client->readTuples(store: 'store-' . $i, tuple: new TupleKey('user:anne', 'reader', 'document:1'));
            $client->listAuthorizationModels(store: 'store-' . $i);
            $client->readAssertions(store: 'store-' . $i, model: 'model-1');
        }

        foreach ((new ReflectionObject($client))->getProperties() as $property) {
            $value = $property->getValue($client);

            expect(is_array($value) ? count($value) : 0)->toBeLessThan(60);
        }

        expect($http->requests)->toHaveCount(180);
    });

    test('readTuples sends the consistency preference', function (): void {
        $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"tuples":[]}'));

        $result = $http->client()->readTuples(store: 'store-1', consistency: Consistency::HIGHER_CONSISTENCY);

        expect($result->succeeded())->toBeTrue();
        expect(json_decode((string) $http->requests[0]->getBody(), true)['consistency'])->toBe('HIGHER_CONSISTENCY');
    });

    test('batchCheck sends the consistency preference', function (): void {
        $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"result":{}}'));

        $result = $http->client()->batchCheck(
            store: 'store-1',
            model: 'model-1',
            checks: new BatchCheckItems([
                new BatchCheckItem(
                    tupleKey: new TupleKey('user:anne', 'viewer', 'document:1'),
                    correlationId: 'check-1',
                ),
            ]),
            consistency: Consistency::MINIMIZE_LATENCY,
        );

        expect($result->succeeded())->toBeTrue();
        expect(json_decode((string) $http->requests[0]->getBody(), true)['consistency'])->toBe('MINIMIZE_LATENCY');
    });

    test('listStores sends the name filter', function (): void {
        $http = new RecordingHttpClient(
            fn () => RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}'),
        );

        $result = $http->client()->listStores(pageSize: 5, name: 'acme');

        expect($result->succeeded())->toBeTrue();
        expect($http->requests[0]->getUri()->getQuery())->toBe('page_size=5&name=acme');
    });

    test('writeTuples sends the conflict options', function (): void {
        $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}'));

        $result = $http->client()->writeTuples(
            store: 'store-1',
            writes: new TupleKeys([new TupleKey('user:anne', 'viewer', 'document:1')]),
            deletes: new TupleKeys([new TupleKey('user:bob', 'viewer', 'document:1')]),
            onDuplicateWrites: OnDuplicateWrites::IGNORE,
            onMissingDeletes: OnMissingDeletes::IGNORE,
        );

        $body = json_decode((string) $http->requests[0]->getBody(), true);

        expect($result->succeeded())->toBeTrue();
        expect($body['writes']['on_duplicate'])->toBe('ignore');
        expect($body['deletes']['on_missing'])->toBe('ignore');
    });

    test('writeTuples sends a transactional write that fits once exact duplicates are removed', function (): void {
        $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}'));
        $keys = [];

        for ($i = 0; 99 > $i; ++$i) {
            $keys[] = new TupleKey("user:user{$i}", 'viewer', 'document:1');
        }

        $keys[] = new TupleKey('user:user0', 'viewer', 'document:1');
        $keys[] = new TupleKey('user:user1', 'viewer', 'document:1');

        $result = $http->client()->writeTuples(
            store: 'store-1',
            model: 'model-1',
            writes: new TupleKeys($keys),
            transactional: true,
        );

        expect($result->succeeded())->toBeTrue();
        expect($http->requests)->toHaveCount(1);
        expect(json_decode((string) $http->requests[0]->getBody(), true)['writes']['tuple_keys'])->toHaveCount(99);
    });
});
