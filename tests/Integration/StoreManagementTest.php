<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;
use OpenFGA\Exceptions\{NetworkError, NetworkException};

describe('Store Management', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());
    });

    test('creates and deletes a store', function (): void {
        $store = null;

        $name = 'php-sdk-test-' . bin2hex(random_bytes(5));

        $store = $this->client->createStore(name: $name)
            ->rethrow()
            ->unwrap();

        expect($store->getId())->not()->toBe('');
        expect($store->getName())->toBe($name);

        $delete = $this->client->deleteStore(store: $store->getId());
        expect($delete->succeeded())->toBeTrue();
    });

    test('retrieves a created store', function (): void {
        $createdStoreId = null;

        $name = 'php-sdk-test-' . bin2hex(random_bytes(5));

        $create = $this->client->createStore(name: $name)->rethrow()->unwrap();
        $createdStoreId = $create->getId();

        $get = $this->client->getStore(store: $createdStoreId)->rethrow()->unwrap();
        expect($get->getStore()->getName())->toBe($name);

        $list = $this->client->listStores(pageSize: 10)
            ->rethrow()
            ->unwrap();

        expect($list->getStores()->count())->toBeGreaterThan(0);

        if (null === $list->getContinuationToken()) {
            $ids = [];

            foreach ($list->getStores() as $store) {
                $ids[] = $store->getId();
            }
            expect($ids)->toContain($createdStoreId);
        }

        $delete = $this->client->deleteStore(store: $createdStoreId);
        expect($delete->succeeded())->toBeTrue();
    });

    test('reports a missing store with the server error', function (): void {
        $error = $this->client->getStore(store: '01ARZ3NDEKTSV4RRFFQ69G5FAV')->err();

        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->kind())->toBe(NetworkError::UndefinedEndpoint);
        expect($error->response()?->getStatusCode())->toBe(404);
        expect($error->getMessage())->toContain('01ARZ3NDEKTSV4RRFFQ69G5FAV');
        expect($error->context()['error'] ?? '')->not->toBe('');
        expect($error->context()['code'] ?? null)->toBe('store_id_not_found');
        expect($error->getPrevious())->toBeInstanceOf(NetworkException::class);
    });
});
