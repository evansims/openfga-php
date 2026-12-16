<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;
use OpenFGA\Models\AuthorizationModelInterface;

use function OpenFGA\{tuple, tuples};

describe('Names with hyphens, dots and slashes written in the DSL', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->storeId = $this->client->createStore(name: 'dsl-names-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        $this->dsl = <<<'DSL'
            model
              schema 1.1

            type user

            type my-group
              relations
                define member: [user]

            type org.team
              relations
                define member: [user, my-group#member]

            type org/team
              relations
                define member: [user, org.team#member]

            type document
              relations
                define can-view: [my-group#member] or member from team-owner
                define team-owner: [org.team, org/team]
            DSL;

        $this->create = fn (string $dsl): string => $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $this->client->dsl($dsl)->rethrow()->unwrap()->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $this->read = fn (string $modelId): AuthorizationModelInterface => $this->client->getAuthorizationModel(
            store: $this->storeId,
            model: $modelId,
        )->rethrow()->unwrap()->getModel();

        $this->allowed = fn (string $modelId, string $user, string $object): ?bool => $this->client->check(
            store: $this->storeId,
            model: $modelId,
            tuple: tuple($user, 'can-view', $object),
        )->rethrow()->unwrap()->getAllowed();
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('the server accepts the model, and returns the same DSL', function (): void {
        $first = ($this->create)($this->dsl);
        $written = ($this->read)($first)->dsl();

        expect($written)->toBe($this->dsl);

        $second = ($this->create)($written);

        expect($second)->not->toBe($first);
        expect(($this->read)($second)->dsl())->toBe($this->dsl);
    });

    test('checks follow the relations the names define', function (): void {
        $modelId = ($this->create)($this->dsl);

        $this->client->writeTuples(
            store: $this->storeId,
            model: $modelId,
            writes: tuples(
                tuple('user:anne', 'member', 'my-group:eng'),
                tuple('my-group:eng#member', 'can-view', 'document:roadmap'),
                tuple('user:bob', 'member', 'org.team:platform'),
                tuple('org.team:platform', 'team-owner', 'document:spec'),
                tuple('user:carol', 'member', 'org/team:infra'),
                tuple('org/team:infra', 'team-owner', 'document:plan'),
            ),
        )->rethrow();

        expect(($this->allowed)($modelId, 'user:anne', 'document:roadmap'))->toBeTrue();
        expect(($this->allowed)($modelId, 'user:bob', 'document:spec'))->toBeTrue();
        expect(($this->allowed)($modelId, 'user:bob', 'document:roadmap'))->toBeFalse();
        expect(($this->allowed)($modelId, 'user:anne', 'document:spec'))->toBeFalse();
        expect(($this->allowed)($modelId, 'user:carol', 'document:plan'))->toBeTrue();
        expect(($this->allowed)($modelId, 'user:carol', 'document:spec'))->toBeFalse();
    });
});

describe('A type named user with relations of its own, written in the DSL', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->storeId = $this->client->createStore(name: 'dsl-user-type-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        $this->dsl = <<<'DSL'
            model
              schema 1.1

            type user
              relations
                define manager: [user]

            type document
              relations
                define owner: [user]
                define viewer: [user] or manager from owner
            DSL;
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('the server accepts the model, returns the same DSL, and checks through the relation', function (): void {
        $modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $this->client->dsl($this->dsl)->rethrow()->unwrap()->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $model = $this->client->getAuthorizationModel(store: $this->storeId, model: $modelId)
            ->rethrow()
            ->unwrap()
            ->getModel();

        expect($model->dsl())->toBe($this->dsl);

        $this->client->writeTuples(
            store: $this->storeId,
            model: $modelId,
            writes: tuples(
                tuple('user:anne', 'manager', 'user:bob'),
                tuple('user:bob', 'owner', 'document:review'),
            ),
        )->rethrow();

        $allowed = fn (string $user): ?bool => $this->client->check(
            store: $this->storeId,
            model: $modelId,
            tuple: tuple($user, 'viewer', 'document:review'),
        )->rethrow()->unwrap()->getAllowed();

        expect($allowed('user:anne'))->toBeTrue();
        expect($allowed('user:bob'))->toBeFalse();
    });
});
