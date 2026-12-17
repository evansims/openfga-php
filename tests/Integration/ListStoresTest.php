<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use DateTimeInterface;
use OpenFGA\{Client, Messages};
use OpenFGA\Exceptions\ClientException;

use function OpenFGA\trans;
use function sprintf;

describe('List Stores', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->runName = sprintf('pagination-test-%d-%s', time(), bin2hex(random_bytes(4)));
        $this->createdStoreIds = [];

        for ($i = 0; 15 > $i; ++$i) {
            $store = $this->client->createStore(name: $this->runName)
                ->rethrow()
                ->unwrap();
            $this->createdStoreIds[] = $store->getId();
        }
    });

    afterEach(function (): void {
        foreach ($this->createdStoreIds ?? [] as $storeId) {
            $this->client->deleteStore(store: $storeId);
        }
    });

    test('list stores without pagination', function (): void {
        $result = $this->client->listStores(name: $this->runName)->rethrow()->unwrap();

        expect($result->getStores())->not->toBeNull();
        expect($result->getStores()->count())->toBe(15);
    });

    test('list stores with page size', function (): void {
        $result = $this->client->listStores(pageSize: 5, name: $this->runName)->rethrow()->unwrap();

        expect($result->getStores())->not->toBeNull();
        expect($result->getStores()->count())->toBe(5);

        $continuationToken = $result->getContinuationToken();

        expect($continuationToken)->toBeString();
        expect($continuationToken)->not->toBeEmpty();
    });

    test('list stores with continuation token', function (): void {
        $firstPage = $this->client->listStores(pageSize: 5, name: $this->runName)->rethrow()->unwrap();

        expect($firstPage->getStores())->not->toBeNull();
        expect($firstPage->getStores()->count())->toBe(5);

        $continuationToken = $firstPage->getContinuationToken();

        expect($continuationToken)->toBeString();

        $secondPage = $this->client->listStores(
            continuationToken: $continuationToken,
            pageSize: 5,
            name: $this->runName,
        )->rethrow()->unwrap();

        expect($secondPage->getStores())->not->toBeNull();
        expect($secondPage->getStores()->count())->toBe(5);

        $firstPageIds = [];

        foreach ($firstPage->getStores() as $store) {
            $firstPageIds[] = $store->getId();
        }

        $secondPageIds = [];

        foreach ($secondPage->getStores() as $store) {
            $secondPageIds[] = $store->getId();
        }

        expect(array_intersect($firstPageIds, $secondPageIds))->toBeEmpty();
    });

    test('list stores iterate through all pages', function (): void {
        $seenStoreIds = [];
        $continuationToken = null;
        $pageCount = 0;

        do {
            $result = $this->client->listStores(
                continuationToken: $continuationToken,
                pageSize: 3,
                name: $this->runName,
            )->rethrow()->unwrap();

            foreach ($result->getStores() as $store) {
                $seenStoreIds[] = $store->getId();
            }

            $continuationToken = $result->getContinuationToken();
            ++$pageCount;
        } while (null !== $continuationToken && 10 > $pageCount);

        expect($continuationToken)->toBeNull();

        $expectedStoreIds = $this->createdStoreIds;
        sort($expectedStoreIds);
        sort($seenStoreIds);

        expect($seenStoreIds)->toBe($expectedStoreIds);
    });

    test('list stores with large page size', function (): void {
        $result = $this->client->listStores(pageSize: 100, name: $this->runName)->rethrow()->unwrap();

        expect($result->getStores())->not->toBeNull();
        expect($result->getStores()->count())->toBe(15);
        expect($result->getContinuationToken())->toBeNull();
    });

    test('list stores with page size of 1', function (): void {
        $result = $this->client->listStores(pageSize: 1, name: $this->runName)->rethrow()->unwrap();

        expect($result->getStores())->not->toBeNull();
        expect($result->getStores()->count())->toBe(1);

        expect($result->getContinuationToken())->not->toBeNull();
    });

    test('empty continuation token validation', function (): void {
        $this->client->listStores(
            continuationToken: '',
            pageSize: 5,
            name: $this->runName,
        )->rethrow();
    })->throws(ClientException::class, trans(Messages::REQUEST_CONTINUATION_TOKEN_EMPTY));

    test('store deletion during pagination', function (): void {
        $firstPage = $this->client->listStores(pageSize: 5, name: $this->runName)->rethrow()->unwrap();

        $seenStoreIds = [];

        foreach ($firstPage->getStores() as $store) {
            $seenStoreIds[] = $store->getId();
        }

        $deletedStoreId = array_pop($this->createdStoreIds);
        $this->client->deleteStore(store: $deletedStoreId)->rethrow()->unwrap();

        $continuationToken = $firstPage->getContinuationToken();
        $pageCount = 1;

        while (null !== $continuationToken && 10 > $pageCount) {
            $result = $this->client->listStores(
                continuationToken: $continuationToken,
                pageSize: 5,
                name: $this->runName,
            )->rethrow()->unwrap();

            foreach ($result->getStores() as $store) {
                $seenStoreIds[] = $store->getId();
            }

            $continuationToken = $result->getContinuationToken();
            ++$pageCount;
        }

        $remainingStoreIds = $this->createdStoreIds;
        sort($remainingStoreIds);
        sort($seenStoreIds);

        expect($continuationToken)->toBeNull();
        expect($seenStoreIds)->not->toContain($deletedStoreId);
        expect($seenStoreIds)->toBe($remainingStoreIds);
    });

    test('list stores filtered by name', function (): void {
        $prefix = sprintf('name-filter-%d-%s', time(), bin2hex(random_bytes(3)));

        $alpha = $this->client->createStore(name: $prefix . '-alpha')->rethrow()->unwrap();
        $this->createdStoreIds[] = $alpha->getId();

        $beta = $this->client->createStore(name: $prefix . '-beta')->rethrow()->unwrap();
        $this->createdStoreIds[] = $beta->getId();

        $stores = $this->client->listStores(name: $prefix . '-alpha')->rethrow()->unwrap()->getStores();

        expect($stores->count())->toBe(1);
        expect($stores->first()->getId())->toBe($alpha->getId());
    });

    test('the last page has no continuation token', function (): void {
        $result = $this->client->listStores(name: 'no-such-store-' . bin2hex(random_bytes(8)))->rethrow()->unwrap();

        expect($result->getStores()->count())->toBe(0);
        expect($result->getContinuationToken())->toBeNull();
    });

    test('list stores metadata fields', function (): void {
        $result = $this->client->listStores(pageSize: 1, name: $this->runName)->rethrow()->unwrap();

        expect($result->getStores())->not->toBeNull();
        expect($result->getStores()->count())->toBe(1);

        $store = $result->getStores()->first();
        expect($store)->not->toBeNull();

        expect($store->getId())->toBeString();
        expect($store->getName())->toBe($this->runName);
        expect($store->getCreatedAt())->toBeInstanceOf(DateTimeInterface::class);
        expect($store->getUpdatedAt())->toBeInstanceOf(DateTimeInterface::class);

        expect($store->getUpdatedAt()->getTimestamp())
            ->toBeGreaterThanOrEqual($store->getCreatedAt()->getTimestamp());
    });
});
