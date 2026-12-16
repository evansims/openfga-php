<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use GuzzleHttp\Promise\Utils;
use OpenFGA\Client;
use OpenFGA\Models\Enums\{Consistency, OnDuplicateWrites};
use OpenFGA\Responses\WriteTuplesResponseInterface;
use Symfony\Component\HttpClient\{DecoratorTrait, HttpClient, HttplugClient};
use Symfony\Contracts\HttpClient\{HttpClientInterface, ResponseInterface};

use function array_filter;
use function array_slice;
use function class_exists;
use function count;
use function max;
use function OpenFGA\{tuple, tuples};
use function sort;
use function sprintf;

describe('Concurrent chunk writes', function (): void {
    test('writes every chunk through an async HTTP client and reads every tuple back', function (): void {
        expect(class_exists(Utils::class))->toBeTrue();

        $transport = new class(HttpClient::create()) implements HttpClientInterface {
            use DecoratorTrait;

            /**
             * @var list<int>
             */
            public array $unansweredAtSend = [];

            /**
             * @var list<ResponseInterface>
             */
            private array $responses = [];

            public function request(string $method, string $url, array $options = []): ResponseInterface
            {
                $this->unansweredAtSend[] = count(array_filter(
                    $this->responses,
                    static fn (ResponseInterface $response): bool => 0 === $response->getInfo('http_code'),
                ));

                return $this->responses[] = $this->client->request($method, $url, $options);
            }
        };

        $client = new Client(url: getOpenFgaUrl(), httpClient: new HttplugClient($transport));

        $storeId = $client->createStore(name: 'concurrent-writes-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        try {
            $model = $client->dsl(<<<'DSL'
                model
                  schema 1.1
                type user
                type document
                  relations
                    define viewer: [user]
                DSL)->rethrow()->unwrap();

            $modelId = $client->createAuthorizationModel(
                store: $storeId,
                typeDefinitions: $model->getTypeDefinitions(),
            )->rethrow()->unwrap()->getModel();

            $expected = [];
            $grants = [];

            for ($i = 0; 250 > $i; ++$i) {
                $user = sprintf('user:member-%03d', $i);
                $object = sprintf('document:handbook-%02d', $i % 25);
                $grants[] = tuple($user, 'viewer', $object);
                $expected[] = "{$user}#viewer@{$object}";
            }

            $write = static fn (?OnDuplicateWrites $onDuplicateWrites): WriteTuplesResponseInterface => $client->writeTuples(
                store: $storeId,
                model: $modelId,
                writes: tuples(...$grants),
                transactional: false,
                maxParallelRequests: 5,
                maxTuplesPerChunk: 20,
                onDuplicateWrites: $onDuplicateWrites,
            )->rethrow()->unwrap();

            $sentBefore = count($transport->unansweredAtSend);
            $first = $write(null);

            expect(max(array_slice($transport->unansweredAtSend, $sentBefore)))->toBeGreaterThan(0);
            expect($first->getTotalChunks())->toBe(13)
                ->and($first->getSuccessfulChunks())->toBe(13)
                ->and($first->getFailedChunks())->toBe(0)
                ->and($first->getErrors())->toBe([]);

            $stored = [];
            $continuationToken = null;

            do {
                $page = $client->readTuples(
                    store: $storeId,
                    continuationToken: $continuationToken,
                    pageSize: 100,
                    consistency: Consistency::HIGHER_CONSISTENCY,
                )->rethrow()->unwrap();

                foreach ($page->getTuples() as $storedTuple) {
                    $key = $storedTuple->getKey();
                    $stored[] = "{$key->getUser()}#{$key->getRelation()}@{$key->getObject()}";
                }

                $continuationToken = $page->getContinuationToken();
            } while (null !== $continuationToken && '' !== $continuationToken);

            sort($expected);
            sort($stored);

            expect($stored)->toBe($expected);

            $second = $write(OnDuplicateWrites::IGNORE);

            expect($second->getTotalChunks())->toBe(13)
                ->and($second->getSuccessfulChunks())->toBe(13)
                ->and($second->getFailedChunks())->toBe(0);
        } finally {
            $client->deleteStore(store: $storeId);
        }
    });
});
