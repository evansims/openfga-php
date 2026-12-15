<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;

use function OpenFGA\{tuple, tuples};

describe('Client service methods', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $name = 'client-service-methods-test-' . bin2hex(random_bytes(5));
        $this->store = $this->client->createStore(name: $name)
            ->rethrow()
            ->unwrap();
        $this->storeId = $this->store->getId();
        $dsl = <<<'DSL'
            model
              schema 1.1
            type user
            type document
              relations
                define owner: [user]
                define editor: [user] or owner
                define viewer: [user] or editor
            DSL;

        $model = $this->client->dsl($dsl)->rethrow()->unwrap();
        $this->modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $model->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $this->client->writeTuples(
            store: $this->storeId,
            model: $this->modelId,
            writes: tuples(tuple('user:anne', 'owner', 'document:roadmap')),
        )->rethrow()->unwrap();
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('tupleExists finds a stored tuple and only that tuple', function (): void {
        $exists = fn (string $user, string $relation): bool => $this->client
            ->tupleExists(store: $this->storeId, tuple: tuple($user, $relation, 'document:roadmap'))
            ->rethrow()
            ->unwrap();

        expect($exists('user:anne', 'owner'))->toBeTrue();
        expect($exists('user:bob', 'owner'))->toBeFalse();
        expect($exists('user:anne', 'viewer'))->toBeFalse();
    });

    test('getTupleStatistics counts what was written', function (): void {
        $statistics = $this->client->getTupleStatistics(store: $this->storeId)->rethrow()->unwrap();

        expect($statistics['total_tuples'])->toBe(1);
        expect($statistics['types'])->toBe(['document' => 1]);
        expect($statistics['complete'])->toBeTrue();
    });
});
