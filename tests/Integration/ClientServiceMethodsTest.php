<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\{Client, Messages};
use OpenFGA\Models\{Assertion, AssertionTupleKey};
use OpenFGA\Models\Collections\Assertions;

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

    test('executeAssertions runs the assertions stored for the model', function (): void {
        $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([
                new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true),
                new Assertion(new AssertionTupleKey('user:bob', 'viewer', 'document:roadmap'), false),
                new Assertion(new AssertionTupleKey('user:bob', 'owner', 'document:roadmap'), true),
            ]),
        )->rethrow()->unwrap();

        $report = $this->client->executeAssertions(store: $this->storeId, model: $this->modelId)
            ->rethrow()
            ->unwrap();

        expect($report['total'])->toBe(3);
        expect($report['passed'])->toBe(2);
        expect($report['failed'])->toBe(1);
        expect($report['results']['assertion_2']['actual'])->toBeFalse();
        expect($report['results']['assertion_2']['passed'])->toBeFalse();
        expect($report['results']['assertion_2']['error'])->toBeNull();
    });

    test('executeAssertions runs the assertions it is given', function (): void {
        $report = $this->client->executeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([
                new Assertion(new AssertionTupleKey('user:anne', 'editor', 'document:roadmap'), true),
                new Assertion(new AssertionTupleKey('user:bob', 'editor', 'document:roadmap'), false),
            ]),
        )->rethrow()->unwrap();

        expect($report['total'])->toBe(2);
        expect($report['passed'])->toBe(2);
        expect($report['failed'])->toBe(0);
    });

    test('executeAssertions fails for a model with no stored assertions', function (): void {
        $result = $this->client->executeAssertions(store: $this->storeId, model: $this->modelId);

        expect($result->failed())->toBeTrue();
        expect($result->err()->getMessage())->toBe(trans(
            Messages::ASSERTIONS_NONE_STORED,
            ['model_id' => $this->modelId],
        ));
    });

    test("executeAssertions sends each stored assertion's context", function (): void {
        $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([
                new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true, context: [
                    'region' => 'us',
                ]),
                new Assertion(new AssertionTupleKey('user:bob', 'viewer', 'document:roadmap'), false, context: [
                    'region' => 'eu',
                    'tags' => ['a', 'b'],
                ]),
            ]),
        )->rethrow()->unwrap();

        $report = $this->client->executeAssertions(store: $this->storeId, model: $this->modelId)
            ->rethrow()
            ->unwrap();

        $body = (string) $this->client->getLastRequest()?->getBody();
        $checks = json_decode($body, true, 512, JSON_THROW_ON_ERROR)['checks'];

        expect($report['total'])->toBe(2);
        expect($report['failed'])->toBe(0);
        expect(array_column($checks, 'context', 'correlation_id'))->toBe([
            'assertion_0' => ['region' => 'us'],
            'assertion_1' => ['region' => 'eu', 'tags' => ['a', 'b']],
        ]);
    });

    test("getAssertionStatistics reports the share of the model's relations the assertions cover", function (): void {
        $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([
                new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true),
                new Assertion(new AssertionTupleKey('user:bob', 'viewer', 'document:roadmap'), false),
            ]),
        )->rethrow()->unwrap();

        $statistics = $this->client->getAssertionStatistics(store: $this->storeId, model: $this->modelId)
            ->rethrow()
            ->unwrap();

        expect($statistics['total_assertions'])->toBe(2);
        expect($statistics['coverage_metrics'])->toBe([
            'types_covered' => ['document'],
            'relations_covered' => ['document#viewer'],
            'coverage_percentage' => 33.33,
        ]);
    });
});
