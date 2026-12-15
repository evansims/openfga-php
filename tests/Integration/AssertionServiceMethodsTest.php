<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;
use OpenFGA\Models\{Assertion, AssertionTupleKey};
use OpenFGA\Models\Collections\Assertions;

use function OpenFGA\{tuple, tuples};

describe('AssertionService methods', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $name = 'assertion-service-test-' . bin2hex(random_bytes(5));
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

        $this->assertions = assertionServiceOf($this->client, $this->storeId);
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('executeAssertions reports what the server answers for each assertion', function (): void {
        $report = $this->assertions->executeAssertions($this->modelId, new Assertions([
            new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true),
            new Assertion(new AssertionTupleKey('user:bob', 'viewer', 'document:roadmap'), true),
            new Assertion(new AssertionTupleKey('user:bob', 'viewer', 'document:roadmap'), false),
            new Assertion(
                new AssertionTupleKey('user:carol', 'viewer', 'document:roadmap'),
                true,
                tuples(tuple('user:carol', 'viewer', 'document:roadmap')),
            ),
            new Assertion(new AssertionTupleKey('user:anne', 'approver', 'document:roadmap'), true),
        ]))->rethrow()->unwrap();

        expect($report['total'])->toBe(5);
        expect($report['passed'])->toBe(3);
        expect($report['failed'])->toBe(2);
        expect($report['success_rate'])->toBe(60.0);

        $results = $report['results'];

        expect($results['assertion_0']['passed'])->toBeTrue();
        expect($results['assertion_0']['actual'])->toBeTrue();
        expect($results['assertion_1']['passed'])->toBeFalse();
        expect($results['assertion_1']['actual'])->toBeFalse();
        expect($results['assertion_1']['error'])->toBeNull();
        expect($results['assertion_2']['passed'])->toBeTrue();
        expect($results['assertion_2']['actual'])->toBeFalse();
        expect($results['assertion_3']['passed'])->toBeTrue();
        expect($results['assertion_3']['actual'])->toBeTrue();
        expect($results['assertion_4']['passed'])->toBeFalse();
        expect($results['assertion_4']['actual'])->toBeNull();
        expect($results['assertion_4']['error'])->toContain('approver');
        expect($results['assertion_4']['error'])->not->toStartWith('{');
    });

    test('executeAssertions runs 51 assertions across two requests', function (): void {
        $assertions = new Assertions(array_map(
            static fn (int $index): Assertion => new Assertion(
                new AssertionTupleKey('user:user-' . $index, 'viewer', 'document:roadmap'),
                false,
            ),
            range(0, 50),
        ));

        $report = $this->assertions->executeAssertions($this->modelId, $assertions)->rethrow()->unwrap();

        expect($report['total'])->toBe(51);
        expect($report['passed'])->toBe(51);
        expect($report['results'])->toHaveCount(51);
    });

    test('getAssertionStatistics reports the relations the assertions cover', function (): void {
        $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([
                new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'), true),
                new Assertion(new AssertionTupleKey('user:anne', 'owner', 'document:roadmap'), true),
            ]),
        )->rethrow()->unwrap();

        $statistics = $this->assertions->getAssertionStatistics($this->storeId, $this->modelId)
            ->rethrow()
            ->unwrap();

        expect($statistics)->toBe([
            'total_assertions' => 2,
            'store_id' => $this->storeId,
            'model_id' => $this->modelId,
            'last_updated' => null,
            'coverage_metrics' => [
                'types_covered' => ['document'],
                'relations_covered' => ['document#owner', 'document#viewer'],
                'coverage_percentage' => 66.67,
            ],
        ]);
    });
});
