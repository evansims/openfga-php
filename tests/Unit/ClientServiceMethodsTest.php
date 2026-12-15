<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use DateTimeImmutable;
use OpenFGA\{Client, ClientInterface, Messages};
use OpenFGA\Exceptions\{ClientError, ClientException, NetworkError, NetworkException};
use OpenFGA\Models\{Assertion, AssertionTupleKey, AuthorizationModel, Condition, Store};
use OpenFGA\Models\Collections\{Assertions, TypeDefinitions};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Results\{FailureInterface, SuccessInterface};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use ReflectionMethod;
use stdClass;

use function OpenFGA\tuple;

function clientServiceMethodsReadAnswer(array $tuples, string $continuationToken = ''): ResponseInterface
{
    return RecordingHttpClient::json(200, json_encode([
        'tuples' => array_map(
            static fn (array $key): array => [
                'key' => ['user' => $key[0], 'relation' => $key[1], 'object' => $key[2]],
                'timestamp' => '2026-12-15T00:00:00Z',
            ],
            $tuples,
        ),
        'continuation_token' => $continuationToken,
    ], JSON_THROW_ON_ERROR));
}

function clientServiceMethodsBody(RequestInterface $request): array
{
    return json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
}

function clientServiceMethodsAssertionsAnswer(array $assertions): ResponseInterface
{
    return RecordingHttpClient::json(200, json_encode([
        'authorization_model_id' => 'model-1',
        'assertions' => array_map(
            static fn (array $assertion): array => [
                'tuple_key' => ['user' => $assertion[0], 'relation' => $assertion[1], 'object' => $assertion[2]],
                'expectation' => $assertion[3],
                ...(isset($assertion[4]) ? ['context' => $assertion[4]] : []),
            ],
            $assertions,
        ),
    ], JSON_THROW_ON_ERROR));
}

function clientServiceMethodsBatchCheckAnswer(array $results): ResponseInterface
{
    return RecordingHttpClient::json(200, json_encode(['result' => $results], JSON_THROW_ON_ERROR));
}

function clientServiceMethodsModelAnswer(): ResponseInterface
{
    $relations = array_fill_keys(['owner', 'editor', 'viewer'], ['this' => new stdClass]);

    return RecordingHttpClient::json(200, json_encode([
        'authorization_model' => [
            'id' => 'model-1',
            'schema_version' => '1.1',
            'type_definitions' => [
                ['type' => 'user'],
                ['type' => 'document', 'relations' => $relations],
            ],
        ],
    ], JSON_THROW_ON_ERROR));
}

function clientServiceMethodsCheckIds(RequestInterface $request): array
{
    return array_column(clientServiceMethodsBody($request)['checks'], 'correlation_id');
}

describe('Client service methods', function (): void {
    test('tupleExists is true when the server returns that tuple', function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => clientServiceMethodsReadAnswer([
                ['user:anne', 'reader', 'document:roadmap'],
            ]),
        );

        $result = $http->client()->tupleExists(
            store: 'store-1',
            tuple: tuple('user:anne', 'reader', 'document:roadmap'),
        );

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($result->unwrap())->toBeTrue();
        expect($http->requests)->toHaveCount(1);
        expect($http->requests[0]->getMethod())->toBe('POST');
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-1/read');
        expect(clientServiceMethodsBody($http->requests[0]))->toBe([
            'tuple_key' => ['user' => 'user:anne', 'relation' => 'reader', 'object' => 'document:roadmap'],
            'page_size' => 1,
        ]);
    });

    test('tupleExists is false when the server returns no tuple', function (): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsReadAnswer([]));

        $result = $http->client()->tupleExists(
            store: 'store-1',
            tuple: tuple('user:anne', 'reader', 'document:roadmap'),
        );

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($result->unwrap())->toBeFalse();
        expect($http->requests)->toHaveCount(1);
    });

    test('tupleExists is false when the server returns a different tuple', function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => clientServiceMethodsReadAnswer([
                ['user:bob', 'reader', 'document:roadmap'],
            ]),
        );

        $result = $http->client()->tupleExists(
            store: 'store-1',
            tuple: tuple('user:anne', 'reader', 'document:roadmap'),
        );

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($result->unwrap())->toBeFalse();
    });

    test('tupleExists neither sends nor compares a condition on the key', function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => clientServiceMethodsReadAnswer([
                ['user:anne', 'reader', 'document:roadmap'],
            ]),
        );

        $result = $http->client()->tupleExists(
            store: 'store-1',
            tuple: tuple(
                'user:anne',
                'reader',
                'document:roadmap',
                new Condition(name: 'inRegion', expression: 'params.region == "us"'),
            ),
        );

        expect($result->unwrap())->toBeTrue();
        expect($http->requests)->toHaveCount(1);
        expect(clientServiceMethodsBody($http->requests[0])['tuple_key'])->not->toHaveKey('condition');
    });

    test('tupleExists returns a validation Failure and sends nothing for a blank user, relation or object', function (
        string $user,
        string $relation,
        string $object,
        Messages $message,
    ): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsReadAnswer([]));

        $result = $http->client()->tupleExists(store: 'store-1', tuple: tuple($user, $relation, $object));

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(trans($message));
        expect($http->requests)->toBe([]);
    })->with([
        'blank user' => ['', 'reader', 'document:roadmap', Messages::REQUEST_USER_EMPTY],
        'blank relation' => ['user:anne', '', 'document:roadmap', Messages::REQUEST_RELATION_EMPTY],
        'blank object' => ['user:anne', 'reader', '', Messages::REQUEST_OBJECT_EMPTY],
    ]);

    test('tupleExists returns a validation Failure and sends nothing for an empty store ID', function (): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsReadAnswer([]));

        $result = $http->client()->tupleExists(
            store: '',
            tuple: tuple('user:anne', 'reader', 'document:roadmap'),
        );

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
        expect($http->requests)->toBe([]);
    });

    test("tupleExists returns the server's failure", function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => RecordingHttpClient::json(
                500,
                '{"code":"internal_error","message":"Internal Server Error"}',
            ),
        );

        $result = $http->client()->tupleExists(
            store: 'store-1',
            tuple: tuple('user:anne', 'reader', 'document:roadmap'),
        );

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err())->toBeInstanceOf(NetworkException::class);
        expect($result->err()->kind())->toBe(NetworkError::Server);
        expect($result->err()->response()?->getStatusCode())->toBe(500);
        expect($http->requests)->toHaveCount(1);
    });

    test('tupleExists accepts a Store', function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => clientServiceMethodsReadAnswer([
                ['user:anne', 'reader', 'document:roadmap'],
            ]),
        );
        $store = new Store('store-2', 'Roadmaps', new DateTimeImmutable, new DateTimeImmutable);

        $result = $http->client()->tupleExists(
            store: $store,
            tuple: tuple('user:anne', 'reader', 'document:roadmap'),
        );

        expect($result->unwrap())->toBeTrue();
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-2/read');
    });

    test('getTupleStatistics counts the tuples the server returns', function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => clientServiceMethodsReadAnswer([
                ['user:anne', 'owner', 'document:roadmap'],
                ['user:bob', 'reader', 'document:roadmap'],
                ['organization:acme#member', 'reader', 'folder:plans'],
            ]),
        );

        $result = $http->client()->getTupleStatistics(store: 'store-1');

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($result->unwrap())->toBe([
            'total_tuples' => 3,
            'types' => ['document' => 2, 'folder' => 1],
            'relations' => ['document#owner' => 1, 'document#reader' => 1, 'folder#reader' => 1],
            'users' => ['organization' => 1, 'user' => 2],
            'complete' => true,
        ]);
        expect($http->requests)->toHaveCount(1);
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-1/read');
    });

    test('getTupleStatistics passes maxItems on', function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => clientServiceMethodsReadAnswer(
                [['user:anne', 'owner', 'document:roadmap']],
                'next-page',
            ),
        );

        $result = $http->client()->getTupleStatistics(store: 'store-1', maxItems: 1);

        expect($http->requests)->toHaveCount(1);
        expect(clientServiceMethodsBody($http->requests[0])['page_size'])->toBe(1);
        expect($result->unwrap()['total_tuples'])->toBe(1);
        expect($result->unwrap()['complete'])->toBeFalse();
    });

    test('getTupleStatistics returns a Failure and sends nothing for an empty store ID', function (): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsReadAnswer([]));

        $result = $http->client()->getTupleStatistics(store: '');

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($http->requests)->toBe([]);
    });

    test('getTupleStatistics fails an empty store ID the same way whatever maxItems is', function (
        ?int $maxItems,
    ): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsReadAnswer([]));

        $error = $http->client()->getTupleStatistics(store: '', maxItems: $maxItems)->err();

        expect($error)->toBeInstanceOf(ClientException::class);
        expect($error->kind())->toBe(ClientError::Validation);
        expect($error->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
        expect($http->requests)->toBe([]);
    })->with([
        'no maxItems' => [null],
        'zero' => [0],
        'a negative number' => [-5],
    ]);

    test('getTupleStatistics reads nothing and counts nothing for a maxItems below 1', function (int $maxItems): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsReadAnswer([]));

        $result = $http->client()->getTupleStatistics(store: 'store-1', maxItems: $maxItems);

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($result->unwrap()['total_tuples'])->toBe(0);
        expect($result->unwrap()['complete'])->toBeFalse();
        expect($http->requests)->toBe([]);
    })->with([
        'zero' => [0],
        'a negative number' => [-5],
    ]);

    test('executeAssertions checks the assertions it is given', function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => clientServiceMethodsBatchCheckAnswer([
                'assertion_0' => ['allowed' => true],
            ]),
        );

        $result = $http->client()->executeAssertions(
            store: 'store-1',
            model: 'model-1',
            assertions: new Assertions([
                new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true),
            ]),
        );

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($result->unwrap()['total'])->toBe(1);
        expect($result->unwrap()['passed'])->toBe(1);
        expect($result->unwrap()['failed'])->toBe(0);
        expect($http->requests)->toHaveCount(1);
        expect($http->requests[0]->getMethod())->toBe('POST');
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-1/batch-check');
        expect(clientServiceMethodsBody($http->requests[0])['authorization_model_id'])->toBe('model-1');
        expect(clientServiceMethodsCheckIds($http->requests[0]))->toBe(['assertion_0']);
    });

    test('executeAssertions runs the stored assertions when given none', function (): void {
        $http = new RecordingHttpClient(
            static fn (RequestInterface $request, int $number): ResponseInterface => 1 === $number
                ? clientServiceMethodsAssertionsAnswer([
                    ['user:anne', 'viewer', 'document:roadmap', true],
                    ['user:bob', 'owner', 'document:roadmap', false],
                ])
                : clientServiceMethodsBatchCheckAnswer([
                    'assertion_0' => ['allowed' => true],
                    'assertion_1' => ['allowed' => false],
                ]),
        );

        $result = $http->client()->executeAssertions(store: 'store-1', model: 'model-1');

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($result->unwrap()['total'])->toBe(2);
        expect($result->unwrap()['passed'])->toBe(2);
        expect($http->requests)->toHaveCount(2);
        expect($http->requests[0]->getMethod())->toBe('GET');
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-1/assertions/model-1');
        expect($http->requests[1]->getMethod())->toBe('POST');
        expect($http->requests[1]->getUri()->getPath())->toBe('/stores/store-1/batch-check');
        expect(clientServiceMethodsCheckIds($http->requests[1]))->toBe(['assertion_0', 'assertion_1']);
    });

    test('executeAssertions sends the context each stored assertion carries', function (): void {
        $context = ['view_count' => 100, 'region' => 'us', 'tags' => ['a', 'b']];
        $http = new RecordingHttpClient(
            static fn (RequestInterface $request, int $number): ResponseInterface => 1 === $number
                ? clientServiceMethodsAssertionsAnswer([
                    ['user:anne', 'viewer', 'document:roadmap', true, $context],
                    ['user:bob', 'viewer', 'document:roadmap', false],
                ])
                : clientServiceMethodsBatchCheckAnswer([
                    'assertion_0' => ['allowed' => true],
                    'assertion_1' => ['allowed' => false],
                ]),
        );

        $result = $http->client()->executeAssertions(store: 'store-1', model: 'model-1');

        expect($result->unwrap()['passed'])->toBe(2);
        expect($http->requests)->toHaveCount(2);

        $checks = clientServiceMethodsBody($http->requests[1])['checks'];

        expect($checks[0]['context'])->toBe($context);
        expect($checks[1])->not->toHaveKey('context');
    });

    test('executeAssertions fails without checking when the model has no stored assertions', function (): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsAssertionsAnswer([]));

        $result = $http->client()->executeAssertions(store: 'store-1', model: 'model-1');

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(trans(Messages::ASSERTIONS_NONE_STORED, ['model_id' => 'model-1']));
        expect($http->requests)->toHaveCount(1);
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-1/assertions/model-1');
    });

    test('executeAssertions returns a failed read', function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => RecordingHttpClient::json(
                500,
                '{"code":"internal_error","message":"Internal Server Error"}',
            ),
        );

        $result = $http->client()->executeAssertions(store: 'store-1', model: 'model-1');

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err())->toBeInstanceOf(NetworkException::class);
        expect($result->err()->kind())->toBe(NetworkError::Server);
        expect($result->err()->response()?->getStatusCode())->toBe(500);
        expect($http->requests)->toHaveCount(1);
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-1/assertions/model-1');
    });

    test("executeAssertions reports the server's error for an assertion", function (): void {
        $http = new RecordingHttpClient(
            static fn (): ResponseInterface => clientServiceMethodsBatchCheckAnswer([
                'assertion_0' => [
                    'error' => [
                        'input_error' => 'validation_error',
                        'message' => 'relation document#approver not found',
                    ],
                ],
            ]),
        );

        $result = $http->client()->executeAssertions(
            store: 'store-1',
            model: 'model-1',
            assertions: new Assertions([
                new Assertion(new AssertionTupleKey('user:anne', 'approver', 'document:roadmap'), true),
            ]),
        );

        $assertion = $result->unwrap()['results']['assertion_0'];

        expect($assertion['error'])->toBe('relation document#approver not found');
        expect($assertion['passed'])->toBeFalse();
        expect($result->unwrap()['failed'])->toBe(1);
    });

    test('executeAssertions returns a Failure and sends nothing for an empty store ID', function (
        ?Assertions $assertions,
    ): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsAssertionsAnswer([]));

        $result = $http->client()->executeAssertions(store: '', model: 'model-1', assertions: $assertions);

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err()->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
        expect($http->requests)->toBe([]);
    })->with([
        'given assertions' => fn (): Assertions => new Assertions([
            new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true),
        ]),
        'stored assertions' => [null],
    ]);

    test('executeAssertions accepts a Store and an AuthorizationModel', function (): void {
        $http = new RecordingHttpClient(
            static fn (RequestInterface $request, int $number): ResponseInterface => 1 === $number
                ? clientServiceMethodsAssertionsAnswer([['user:anne', 'viewer', 'document:roadmap', true]])
                : clientServiceMethodsBatchCheckAnswer(['assertion_0' => ['allowed' => true]]),
        );
        $store = new Store('store-2', 'Roadmaps', new DateTimeImmutable, new DateTimeImmutable);
        $model = new AuthorizationModel('model-2', SchemaVersion::V1_1, new TypeDefinitions([]));

        $result = $http->client()->executeAssertions(store: $store, model: $model);

        expect($result->unwrap()['passed'])->toBe(1);
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-2/assertions/model-2');
        expect($http->requests[1]->getUri()->getPath())->toBe('/stores/store-2/batch-check');
        expect(clientServiceMethodsBody($http->requests[1])['authorization_model_id'])->toBe('model-2');
    });

    test('getAssertionStatistics reports what the stored assertions cover', function (): void {
        $http = new RecordingHttpClient(
            static fn (RequestInterface $request, int $number): ResponseInterface => 1 === $number
                ? clientServiceMethodsAssertionsAnswer([
                    ['user:anne', 'viewer', 'document:roadmap', true],
                    ['user:bob', 'viewer', 'document:plans', false],
                ])
                : clientServiceMethodsModelAnswer(),
        );

        $result = $http->client()->getAssertionStatistics(store: 'store-1', model: 'model-1');

        expect($result)->toBeInstanceOf(SuccessInterface::class);
        expect($result->unwrap()['total_assertions'])->toBe(2);
        expect($result->unwrap()['coverage_metrics'])->toBe([
            'types_covered' => ['document'],
            'relations_covered' => ['document#viewer'],
            'coverage_percentage' => 33.33,
        ]);
        expect($http->requests)->toHaveCount(2);
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-1/assertions/model-1');
        expect($http->requests[1]->getUri()->getPath())->toBe('/stores/store-1/authorization-models/model-1');
    });

    test('getAssertionStatistics accepts a Store and an AuthorizationModel', function (): void {
        $http = new RecordingHttpClient(
            static fn (RequestInterface $request, int $number): ResponseInterface => 1 === $number
                ? clientServiceMethodsAssertionsAnswer([['user:anne', 'viewer', 'document:roadmap', true]])
                : clientServiceMethodsModelAnswer(),
        );
        $store = new Store('store-2', 'Roadmaps', new DateTimeImmutable, new DateTimeImmutable);
        $model = new AuthorizationModel('model-2', SchemaVersion::V1_1, new TypeDefinitions([]));

        $result = $http->client()->getAssertionStatistics(store: $store, model: $model);

        expect($result->unwrap()['store_id'])->toBe('store-2');
        expect($result->unwrap()['model_id'])->toBe('model-2');
        expect($http->requests)->toHaveCount(2);
        expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-2/assertions/model-2');
        expect($http->requests[1]->getUri()->getPath())->toBe('/stores/store-2/authorization-models/model-2');
    });

    test('getAssertionStatistics returns a Failure and sends nothing for an empty store ID', function (): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsAssertionsAnswer([]));

        $result = $http->client()->getAssertionStatistics(store: '', model: 'model-1');

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($result->err()->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
        expect($http->requests)->toBe([]);
    });

    test('the client declares each new method on its interface', function (string $method): void {
        expect(method_exists(ClientInterface::class, $method))->toBeTrue();
        expect((new ReflectionMethod(Client::class, $method))->getPrototype()->class)->toBe(ClientInterface::class);
    })->with(['tupleExists', 'getTupleStatistics', 'executeAssertions', 'getAssertionStatistics']);
});
