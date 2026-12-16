<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;
use OpenFGA\Models\{AuthorizationModelInterface, RelationshipCondition};

use function OpenFGA\{model, tuple, tuples};

describe('Conditions written in the DSL', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->storeId = $this->client->createStore(name: 'dsl-conditions-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        $this->canonical = <<<'DSL'
            model
              schema 1.1

            type user

            type group
              relations
                define member: [user]

            type document
              relations
                define editor: [user]
                define viewer: [user with in_region, user:* with non_expired_grant, group#member with in_region]

            condition in_region(allowed: list<string>, region: string) {
              region in allowed
            }

            condition non_expired_grant(current_time: timestamp, grant_duration: duration, grant_time: timestamp) {
              current_time < grant_time + grant_duration
            }
            DSL;

        $this->create = fn (AuthorizationModelInterface $model): string => $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $model->getTypeDefinitions(),
            conditions: $model->getConditions(),
        )->rethrow()->unwrap()->getModel();

        $this->read = fn (string $modelId): AuthorizationModelInterface => $this->client->getAuthorizationModel(
            store: $this->storeId,
            model: $modelId,
        )->rethrow()->unwrap()->getModel();

        $this->allowed = fn (string $modelId, string $region): ?bool => $this->client->check(
            store: $this->storeId,
            model: $modelId,
            tuple: tuple('user:anne', 'viewer', 'document:1'),
            context: (object) ['region' => $region],
        )->rethrow()->unwrap()->getAllowed();
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('the server accepts a model with conditions written in the DSL, and returns the same DSL', function (): void {
        $modelId = ($this->create)($this->client->dsl($this->canonical)->rethrow()->unwrap());
        $stored = ($this->read)($modelId);

        expect($stored->dsl())->toBe($this->canonical);
    });

    test('the server accepts a condition without parameters written in the DSL', function (): void {
        $dsl = <<<'DSL'
            model
              schema 1.1

            type user

            type document
              relations
                define viewer: [user with always]

            condition always() {
              true
            }
            DSL;

        $model = $this->client->dsl($dsl)->rethrow()->unwrap();

        expect(json_encode($model, JSON_THROW_ON_ERROR))->toContain('"parameters":{}');

        $stored = ($this->read)(($this->create)($model));

        expect($stored->getConditions())->toHaveCount(1);
        expect($stored->dsl())->toBe($dsl);
    });

    test('listAuthorizationModels() returns the model created from the DSL with the same DSL', function (): void {
        ($this->create)($this->client->dsl($this->canonical)->rethrow()->unwrap());

        $first = $this->client->listAuthorizationModels(store: $this->storeId)
            ->rethrow()
            ->unwrap()
            ->getModels()
            ->first();

        expect($first)->toBeInstanceOf(AuthorizationModelInterface::class);
        expect($first->dsl())->toBe($this->canonical);
    });

    test('a grant read back through the DSL is still conditional', function (): void {
        $first = ($this->create)($this->client->dsl($this->canonical)->rethrow()->unwrap());

        $this->client->writeTuples(
            store: $this->storeId,
            model: $first,
            writes: tuples(tuple(
                'user:anne',
                'viewer',
                'document:1',
                new RelationshipCondition('in_region', ['allowed' => ['us']]),
            )),
        )->rethrow();

        expect(($this->allowed)($first, 'us'))->toBeTrue();
        expect(($this->allowed)($first, 'fr'))->toBeFalse();

        $second = ($this->create)($this->client->dsl(($this->read)($first)->dsl())->rethrow()->unwrap());

        expect($second)->not->toBe($first);
        expect(($this->allowed)($second, 'fr'))->toBeFalse();
        expect(($this->allowed)($second, 'us'))->toBeTrue();
    });

    test('the model() helper carries a DSL model\'s conditions', function (): void {
        $modelId = model($this->client->dsl($this->canonical)->unwrap(), store: $this->storeId, client: $this->client);
        $conditions = ($this->read)($modelId)->getConditions();

        expect($conditions)->toHaveCount(2);

        $names = [];

        foreach ($conditions as $condition) {
            $names[] = $condition->getName();
        }

        sort($names);

        expect($names)->toBe(['in_region', 'non_expired_grant']);
    });
});
