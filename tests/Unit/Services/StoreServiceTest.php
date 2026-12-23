<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use DateTimeImmutable;
use Exception;
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Models\Collections\Stores;
use OpenFGA\Models\Store;
use OpenFGA\Repositories\StoreRepositoryInterface;
use OpenFGA\Responses\ListStoresResponse;
use OpenFGA\Results\{Failure, Success};
use OpenFGA\Services\StoreService;

use function array_map;
use function count;

function storesNamed(string ...$ids): Stores
{
    $stores = new Stores;

    foreach ($ids as $id) {
        $stores->add(new Store(
            id: $id,
            name: $id,
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));
    }

    return $stores;
}

beforeEach(function (): void {
    $this->mockRepository = test()->createMock(StoreRepositoryInterface::class);
    $this->service = new StoreService($this->mockRepository);
});

describe('createStore', function (): void {
    it('validates store name is not empty', function (): void {
        $this->mockRepository->expects($this->never())->method($this->anything());

        $result = $this->service->createStore('');

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->unwrap(fn () => null))->toBeNull();
    });

    it('validates store name is not too long', function (): void {
        $this->mockRepository->expects($this->never())->method($this->anything());

        $longName = str_repeat('a', 257);

        $result = $this->service->createStore($longName);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->unwrap(fn () => null))->toBeNull();
    });

    it('trims whitespace from store name', function (): void {
        $store = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        );

        $this->mockRepository
            ->expects(test()->once())
            ->method('create')
            ->with('Test Store')
            ->willReturn(new Success($store));

        $result = $this->service->createStore('  Test Store  ');

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap()->getName())->toBe('Test Store');
    });

    it('creates store with valid name', function (): void {
        $store = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        );

        $this->mockRepository
            ->expects(test()->once())
            ->method('create')
            ->with('Test Store')
            ->willReturn(new Success($store));

        $result = $this->service->createStore('Test Store');

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap())->toBe($store);
    });
});

describe('findStore', function (): void {
    it('enhances 404 error messages', function (): void {
        $error = NetworkError::UndefinedEndpoint->exception(
            context: ['error' => 'Store ID not found', 'code' => 'store_id_not_found'],
        );

        $this->mockRepository
            ->expects(test()->once())
            ->method('get')
            ->with('store-123')
            ->willReturn(new Failure($error));

        $result = $this->service->findStore('store-123');

        expect($result)->toBeInstanceOf(Failure::class);

        $result->failure(function ($error): void {
            expect($error->getMessage())->toContain('store-123');
            expect($error->getMessage())->toContain('was not found');
        });
    });

    it('preserves other errors', function (): void {
        $error = new Exception('Network timeout');

        $this->mockRepository
            ->expects(test()->once())
            ->method('get')
            ->with('store-123')
            ->willReturn(new Failure($error));

        $result = $this->service->findStore('store-123');

        expect($result)->toBeInstanceOf(Failure::class);

        $result->failure(function ($error): void {
            expect($error->getMessage())->toBe('Network timeout');
        });
    });

    it('returns store when found', function (): void {
        $store = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        );

        $this->mockRepository
            ->expects(test()->once())
            ->method('get')
            ->with('store-123')
            ->willReturn(new Success($store));

        $result = $this->service->findStore('store-123');

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap())->toBe($store);
    });
});

describe('listAllStores', function (): void {
    it('handles paginated results', function (): void {
        $stores1 = new Stores;
        $stores1->add(new Store(
            id: 'store-1',
            name: 'Store 1',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));

        $response1 = new ListStoresResponse($stores1, 'token-1');

        $stores2 = new Stores;
        $stores2->add(new Store(
            id: 'store-2',
            name: 'Store 2',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));

        $response2 = new ListStoresResponse($stores2, null);

        $this->mockRepository
            ->expects(test()->exactly(2))
            ->method('list')
            ->willReturnOnConsecutiveCalls(
                new Success($response1),
                new Success($response2),
            );

        $result = $this->service->listAllStores();

        expect($result)->toBeInstanceOf(Success::class);

        $allStores = $result->unwrap();
        expect($allStores)->toHaveCount(2);
    });

    it('respects max items limit', function (): void {
        $stores = new Stores;

        for ($i = 1; 5 >= $i; $i++) {
            $stores->add(new Store(
                id: "store-{$i}",
                name: "Store {$i}",
                createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
                updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            ));
        }

        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null)
            ->willReturn(new Success(new ListStoresResponse($stores)));

        $result = $this->service->listAllStores(3);

        expect($result)->toBeInstanceOf(Success::class);

        $limitedStores = $result->unwrap();
        expect($limitedStores)->toHaveCount(3);
    });

    it('returns an empty collection and sends nothing for a limit below one', function (int $maxItems): void {
        $this->mockRepository->expects($this->never())->method($this->anything());

        $result = $this->service->listAllStores($maxItems);

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap())->toBeInstanceOf(Stores::class)->toHaveCount(0);
    })->with([
        'zero' => [0],
        'negative' => [-5],
    ]);

    it('asks each page only for the stores it still needs', function (int $maxItems, array $pageSizes): void {
        $sent = [];

        $this->mockRepository
            ->expects(test()->exactly(count($pageSizes)))
            ->method('list')
            ->willReturnCallback(static function (?string $token, ?int $pageSize) use (&$sent): Success {
                $sent[] = $pageSize;
                $page = count($sent);
                $ids = array_map(static fn (int $i): string => "store-{$page}-{$i}", range(1, $pageSize ?? 1));

                return new Success(new ListStoresResponse(storesNamed(...$ids), "token-{$page}"));
            });

        $result = $this->service->listAllStores($maxItems);

        expect($sent)->toBe($pageSizes);
        expect($result->unwrap())->toHaveCount($maxItems);
    })->with([
        'one store' => [1, [1]],
        'less than a page' => [3, [3]],
        'exactly a page' => [100, [100]],
        'more than a page' => [250, [100, 100, 50]],
    ]);

    it('asks for the rest when a page holds fewer stores than it asked for', function (): void {
        $sent = [];

        $this->mockRepository
            ->expects(test()->exactly(2))
            ->method('list')
            ->willReturnCallback(static function (?string $token, ?int $pageSize) use (&$sent): Success {
                $sent[] = [$token, $pageSize];

                return new Success(null === $token
                    ? new ListStoresResponse(storesNamed('store-1', 'store-2'), 'token-1')
                    : new ListStoresResponse(storesNamed('store-3'), null));
            });

        expect($this->service->listAllStores(5)->unwrap())->toHaveCount(3);
        expect($sent)->toBe([[null, 5], ['token-1', 3]]);
    });

    it('returns no more than the limit when the server sends more than it was asked for', function (
        ?string $token,
    ): void {
        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null, 2)
            ->willReturn(new Success(new ListStoresResponse(storesNamed('store-1', 'store-2', 'store-3'), $token)));

        $stores = $this->service->listAllStores(2)->unwrap();

        expect($stores)->toHaveCount(2);
        expect($stores->get(0)->getId())->toBe('store-1');
        expect($stores->get(1)->getId())->toBe('store-2');
    })->with([
        'a token' => ['token-1'],
        'no token' => [null],
    ]);

    it('sends no page size without a limit', function (): void {
        $sent = [];

        $this->mockRepository
            ->expects(test()->exactly(2))
            ->method('list')
            ->willReturnCallback(static function (
                ?string $token = null,
                ?int $pageSize = null,
                ?string $name = null,
            ) use (&$sent): Success {
                $sent[] = [$token, $pageSize, $name];

                return new Success(new ListStoresResponse(storesNamed('store-1'), null === $token ? 'token-1' : null));
            });

        expect($this->service->listAllStores()->unwrap())->toHaveCount(2);
        expect($sent)->toBe([[null, null, null], ['token-1', null, null]]);
    });

    it('returns a Failure when a token repeats', function (array $tokens, int $requests): void {
        $responses = array_map(
            static fn (string $token): Success => new Success(new ListStoresResponse(storesNamed('store-1'), $token)),
            $tokens,
        );

        $this->mockRepository
            ->expects(test()->exactly($requests))
            ->method('list')
            ->willReturnOnConsecutiveCalls(...$responses);

        $error = $this->service->listAllStores()->err();

        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->kind())->toBe(NetworkError::Unexpected);
        expect($error->getMessage())->toContain('already returned');
    })->with([
        'the same token twice' => [['a', 'a'], 2],
        'a cycle of two' => [['a', 'b', 'a'], 3],
        'a cycle after progress' => [['a', 'b', 'c', 'b'], 4],
    ]);

    it('returns a Failure at the 100th empty page in a row that carries a new token', function (callable $list): void {
        $page = 0;

        $this->mockRepository
            ->expects(test()->exactly(100))
            ->method('list')
            ->willReturnCallback(static function () use (&$page): Success {
                ++$page;

                return new Success(new ListStoresResponse(new Stores, "secret-{$page}"));
            });

        $error = $list($this->service)->err();

        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->kind())->toBe(NetworkError::Unexpected);
        expect($error->getMessage())->toContain('100 pages in a row')->not->toContain('secret');
    })->with([
        'listAllStores()' => [static fn (StoreService $service) => $service->listAllStores()],
        'listAllStores() with a limit' => [static fn (StoreService $service) => $service->listAllStores(maxItems: 5)],
        'findStoresByName()' => [static fn (StoreService $service) => $service->findStoresByName('budget')],
        'getOrCreateStore()' => [static fn (StoreService $service) => $service->getOrCreateStore('budget')],
    ]);

    it('returns the stores found when fewer than 100 empty pages come before them', function (): void {
        $page = 0;

        $this->mockRepository
            ->expects(test()->exactly(100))
            ->method('list')
            ->willReturnCallback(static function () use (&$page): Success {
                ++$page;

                return new Success(100 === $page
                    ? new ListStoresResponse(storesNamed('store-1'), null)
                    : new ListStoresResponse(new Stores, "token-{$page}"));
            });

        expect($this->service->listAllStores()->unwrap())->toHaveCount(1);
    });

    it('returns its one store when the first page fills the limit', function (?string $token): void {
        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null)
            ->willReturn(new Success(new ListStoresResponse(storesNamed('store-1'), $token)));

        $result = $this->service->listAllStores(maxItems: 1);

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap())->toHaveCount(1);
    })->with([
        'a token' => ['a'],
        'an empty token' => [''],
        'no token' => [null],
    ]);

    it('returns the stores that fill the limit when that page repeats a token', function (): void {
        $this->mockRepository
            ->expects(test()->exactly(2))
            ->method('list')
            ->willReturnOnConsecutiveCalls(
                new Success(new ListStoresResponse(storesNamed('store-1'), 'a')),
                new Success(new ListStoresResponse(storesNamed('store-2'), 'a')),
            );

        $result = $this->service->listAllStores(maxItems: 2);

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap())->toHaveCount(2);
    });

    it('asks each page for the token the page before it returned', function (): void {
        $sent = [];
        $pages = ['a', 'b', null];

        $this->mockRepository
            ->expects(test()->exactly(3))
            ->method('list')
            ->willReturnCallback(static function (?string $token) use (&$sent, $pages): Success {
                $sent[] = $token;
                $page = count($sent);

                return new Success(new ListStoresResponse(storesNamed('store-' . $page), $pages[$page - 1]));
            });

        $result = $this->service->listAllStores();

        expect($result->unwrap())->toHaveCount(3);
        expect($sent)->toBe([null, 'a', 'b']);
    });

    it('stops after one request when the continuation token is empty', function (): void {
        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null)
            ->willReturn(new Success(new ListStoresResponse(new Stores, '')));

        $result = $this->service->listAllStores();

        expect($result)->toBeInstanceOf(Success::class);
    });
});

describe('deleteStore', function (): void {
    it('confirms store exists before deletion when enabled', function (): void {
        $store = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        );

        $this->mockRepository
            ->expects(test()->once())
            ->method('get')
            ->with('store-123')
            ->willReturn(new Success($store));

        $this->mockRepository
            ->expects(test()->once())
            ->method('delete')
            ->with('store-123')
            ->willReturn(new Success(null));

        $result = $this->service->deleteStore('store-123', true);

        expect($result)->toBeInstanceOf(Success::class);
    });

    it('skips confirmation when disabled', function (): void {
        $this->mockRepository
            ->expects(test()->never())
            ->method('get');

        $this->mockRepository
            ->expects(test()->once())
            ->method('delete')
            ->with('store-123')
            ->willReturn(new Success(null));

        $result = $this->service->deleteStore('store-123', false);

        expect($result)->toBeInstanceOf(Success::class);
    });

    it('returns failure if store not found during confirmation', function (): void {
        $error = NetworkError::UndefinedEndpoint->exception(
            context: ['error' => 'Store ID not found', 'code' => 'store_id_not_found'],
        );

        $this->mockRepository
            ->expects(test()->once())
            ->method('get')
            ->with('store-123')
            ->willReturn(new Failure($error));

        $this->mockRepository
            ->expects(test()->never())
            ->method('delete');

        $result = $this->service->deleteStore('store-123', true);

        expect($result)->toBeInstanceOf(Failure::class);
        expect($result->err()->kind())->toBe(NetworkError::UndefinedEndpoint);
        expect($result->err()->getMessage())->toContain('store-123');
        expect($result->err()->getPrevious())->toBe($error);
    });
});

describe('getOrCreateStore', function (): void {
    it('returns existing store with matching name', function (): void {
        $existingStore = new Store(
            id: 'store-123',
            name: 'Test Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        );

        $stores = new Stores;
        $stores->add($existingStore);
        $stores->add(new Store(
            id: 'store-456',
            name: 'Other Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));

        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null)
            ->willReturn(new Success(new ListStoresResponse($stores)));

        $this->mockRepository
            ->expects(test()->never())
            ->method('create');

        $result = $this->service->getOrCreateStore('Test Store');

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap()->getId())->toBe('store-123');
    });

    it('creates new store if none match', function (): void {
        $stores = new Stores;
        $stores->add(new Store(
            id: 'store-456',
            name: 'Other Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));

        $newStore = new Store(
            id: 'store-789',
            name: 'Test Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        );

        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null)
            ->willReturn(new Success(new ListStoresResponse($stores)));

        $this->mockRepository
            ->expects(test()->once())
            ->method('create')
            ->with('Test Store')
            ->willReturn(new Success($newStore));

        $result = $this->service->getOrCreateStore('Test Store');

        expect($result)->toBeInstanceOf(Success::class);
        expect($result->unwrap()->getId())->toBe('store-789');
    });
});

describe('findStoresByName', function (): void {
    it('finds stores matching pattern', function (): void {
        $stores = new Stores;
        $stores->add(new Store(
            id: 'store-1',
            name: 'Test Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));
        $stores->add(new Store(
            id: 'store-2',
            name: 'Test Store 2',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));
        $stores->add(new Store(
            id: 'store-3',
            name: 'Production Store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));

        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null)
            ->willReturn(new Success(new ListStoresResponse($stores)));

        $result = $this->service->findStoresByName('Test*');

        expect($result)->toBeInstanceOf(Success::class);

        $matches = $result->unwrap();
        expect($matches)->toHaveCount(2);
        expect($matches->toArray()[0]->getName())->toBe('Test Store');
        expect($matches->toArray()[1]->getName())->toBe('Test Store 2');
    });

    it('respects max items when finding stores', function (): void {
        $stores = new Stores;

        for ($i = 1; 5 >= $i; $i++) {
            $stores->add(new Store(
                id: "store-{$i}",
                name: "Test Store {$i}",
                createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
                updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            ));
        }

        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null)
            ->willReturn(new Success(new ListStoresResponse($stores)));

        $result = $this->service->findStoresByName('Test*', 2);

        expect($result)->toBeInstanceOf(Success::class);

        $matches = $result->unwrap();
        expect($matches)->toHaveCount(2);
    });

    it('performs case-insensitive matching', function (): void {
        $stores = new Stores;
        $stores->add(new Store(
            id: 'store-1',
            name: 'TEST STORE',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));
        $stores->add(new Store(
            id: 'store-2',
            name: 'test store',
            createdAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
            updatedAt: new DateTimeImmutable('2024-01-01T00:00:00Z'),
        ));

        $this->mockRepository
            ->expects(test()->once())
            ->method('list')
            ->with(null)
            ->willReturn(new Success(new ListStoresResponse($stores)));

        $result = $this->service->findStoresByName('test*');

        expect($result)->toBeInstanceOf(Success::class);

        $matches = $result->unwrap();
        expect($matches)->toHaveCount(2);
    });
});
