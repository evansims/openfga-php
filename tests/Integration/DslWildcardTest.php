<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\{Client, Transformer};
use OpenFGA\Models\AuthorizationModelInterface;

use function OpenFGA\{tuple, tuples};

describe('DSL public access', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $name = 'dsl-wildcard-test-' . bin2hex(random_bytes(5));
        $this->storeId = $this->client->createStore(name: $name)
            ->rethrow()
            ->unwrap()
            ->getId();

        $dsl = <<<'DSL'
            model
              schema 1.1
            type user
            type document
              relations
                define viewer: [user, user:*]
            DSL;

        $this->model = $this->client->dsl($dsl)->rethrow()->unwrap();
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('the server accepts a model with public access written in the DSL', function (): void {
        $modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $this->model->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $stored = $this->client->getAuthorizationModel(store: $this->storeId, model: $modelId)
            ->rethrow()
            ->unwrap()
            ->getModel();

        expect($stored)->toBeInstanceOf(AuthorizationModelInterface::class);

        $wildcards = [];

        foreach ($stored->getTypeDefinitions() as $typeDefinition) {
            if ('document' !== $typeDefinition->getType()) {
                continue;
            }

            $viewer = $typeDefinition->getMetadata()->getRelations()->get('viewer');

            foreach ($viewer->getDirectlyRelatedUserTypes() as $reference) {
                if (null !== $reference->getWildcard()) {
                    $wildcards[] = $reference->getType();
                }
            }
        }

        expect($wildcards)->toBe(['user']);
    });

    test('a model with public access survives a round trip through the server', function (): void {
        $modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $this->model->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $stored = $this->client->getAuthorizationModel(store: $this->storeId, model: $modelId)
            ->rethrow()
            ->unwrap()
            ->getModel();

        expect(Transformer::toDsl($stored))->toContain('[user, user:*]');
    });

    test('a wildcard tuple grants every user of the type', function (): void {
        $modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $this->model->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $this->client->writeTuples(
            store: $this->storeId,
            model: $modelId,
            writes: tuples(tuple('user:*', 'viewer', 'document:public')),
        )->rethrow();

        $allowed = fn (string $user, string $object): ?bool => $this->client->check(
            store: $this->storeId,
            model: $modelId,
            tuple: tuple($user, 'viewer', $object),
        )->rethrow()->unwrap()->getAllowed();

        expect($allowed('user:anne', 'document:public'))->toBeTrue();
        expect($allowed('user:bob', 'document:public'))->toBeTrue();
        expect($allowed('user:anne', 'document:private'))->toBeFalse();
    });
});
