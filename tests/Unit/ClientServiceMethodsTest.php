<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use DateTimeImmutable;
use OpenFGA\{Client, ClientInterface};
use OpenFGA\Models\{Condition, Store};
use OpenFGA\Results\{FailureInterface, SuccessInterface};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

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

    test('tupleExists returns a Failure and sends nothing for a blank user, relation or object', function (
        string $user,
        string $relation,
        string $object,
    ): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsReadAnswer([]));

        $result = $http->client()->tupleExists(store: 'store-1', tuple: tuple($user, $relation, $object));

        expect($result)->toBeInstanceOf(FailureInterface::class);
        expect($http->requests)->toBe([]);
    })->with([
        'blank user' => ['', 'reader', 'document:roadmap'],
        'blank relation' => ['user:anne', '', 'document:roadmap'],
        'blank object' => ['user:anne', 'reader', ''],
    ]);

    test('tupleExists returns a Failure and sends nothing for an empty store ID', function (): void {
        $http = new RecordingHttpClient(static fn (): ResponseInterface => clientServiceMethodsReadAnswer([]));

        $result = $http->client()->tupleExists(
            store: '',
            tuple: tuple('user:anne', 'reader', 'document:roadmap'),
        );

        expect($result)->toBeInstanceOf(FailureInterface::class);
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

    test('the client declares both methods on its interface', function (string $method): void {
        expect(method_exists(ClientInterface::class, $method))->toBeTrue();
        expect(new Client(url: 'https://fga.example.test'))->toBeInstanceOf(ClientInterface::class);
    })->with(['tupleExists', 'getTupleStatistics']);
});
