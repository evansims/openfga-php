<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;

use function OpenFGA\{tuple, tuples};

describe('Nested operators written in the DSL', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->storeId = $this->client->createStore(name: 'dsl-operators-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('a but not (b but not c) is created, read back as written, and checked as nested', function (): void {
        $dsl = <<<'DSL'
            model
              schema 1.1

            type user

            type document
              relations
                define a: [user]
                define b: [user]
                define c: [user]
                define viewer: a but not (b but not c)
            DSL;

        $modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $this->client->dsl($dsl)->rethrow()->unwrap()->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $stored = $this->client->getAuthorizationModel(store: $this->storeId, model: $modelId)
            ->rethrow()
            ->unwrap()
            ->getModel();

        expect($stored->dsl())->toBe($dsl);
        expect(json_encode($this->client->dsl($stored->dsl())->rethrow()->unwrap()->getTypeDefinitions()))
            ->toBe(json_encode($stored->getTypeDefinitions()));

        $this->client->writeTuples(
            store: $this->storeId,
            model: $modelId,
            writes: tuples(
                tuple('user:anne', 'a', 'document:roadmap'),
                tuple('user:anne', 'b', 'document:roadmap'),
                tuple('user:anne', 'c', 'document:roadmap'),
                tuple('user:bob', 'a', 'document:roadmap'),
                tuple('user:bob', 'b', 'document:roadmap'),
            ),
        )->rethrow();

        $allowed = fn (string $user): ?bool => $this->client->check(
            store: $this->storeId,
            model: $modelId,
            tuple: tuple($user, 'viewer', 'document:roadmap'),
        )->rethrow()->unwrap()->getAllowed();

        expect($allowed('user:anne'))->toBeTrue();
        expect($allowed('user:bob'))->toBeFalse();
    });
});
