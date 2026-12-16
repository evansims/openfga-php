<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\{Client, Messages};
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Models\{Assertion, AssertionTupleKey, RelationshipCondition, TupleKeyInterface};
use OpenFGA\Models\Collections\{Assertions, TupleKeys};
use OpenFGA\Models\Enums\TupleOperation;

use function OpenFGA\{check, checks, trans, tuple};

describe('Tuples written with a condition', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->storeId = $this->client->createStore(name: 'conditional-tuples-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        $this->modelId = createConditionalModel($this->client, $this->storeId);

        $this->client->writeTuples(
            store: $this->storeId,
            model: $this->modelId,
            writes: new TupleKeys([
                tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', [
                    'allowed' => ['us', 'ca'],
                ])),
                tuple('user:bob', 'viewer', 'document:1', new RelationshipCondition('in_region')),
                tuple('user:carol', 'editor', 'document:1'),
            ]),
        )->rethrow()->unwrap();

        $this->readKeys = function (): array {
            $keys = [];

            foreach ($this->client->readTuples(store: $this->storeId)->rethrow()->unwrap()->getTuples() as $tuple) {
                $keys[$tuple->getKey()->getUser()] = $tuple->getKey();
            }

            return $keys;
        };
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('readTuples() returns the conditions', function (): void {
        $keys = ($this->readKeys)();

        expect($keys)->toHaveCount(3);
        expect($keys['user:anne']->getCondition())->toBeInstanceOf(RelationshipCondition::class);
        expect($keys['user:anne']->getCondition()->getName())->toBe('in_region');
        expect($keys['user:anne']->getCondition()->getContext())->toBe(['allowed' => ['us', 'ca']]);
        expect($keys['user:bob']->getCondition()->getName())->toBe('in_region');
        expect($keys['user:bob']->getCondition()->getContext())->toBe([]);
        expect($keys['user:carol']->getCondition())->toBeNull();
    });

    test('listTupleChanges() returns the conditions', function (): void {
        $changes = $this->client->listTupleChanges(store: $this->storeId)->rethrow()->unwrap()->getChanges();
        $keys = [];

        foreach ($changes as $change) {
            $keys[$change->getTupleKey()->getUser()] = $change->getTupleKey();
        }

        expect($keys)->toHaveCount(3);
        expect($keys['user:anne']->getCondition()->getName())->toBe('in_region');
        expect($keys['user:anne']->getCondition()->getContext())->toBe(['allowed' => ['us', 'ca']]);
        expect($keys['user:bob']->getCondition()->getName())->toBe('in_region');
        expect($keys['user:carol']->getCondition())->toBeNull();
    });

    test('tupleExists() finds a conditional tuple', function (): void {
        $anne = ($this->readKeys)()['user:anne'];

        expect($this->client->tupleExists(store: $this->storeId, tuple: $anne)->rethrow()->unwrap())->toBeTrue();

        $statistics = $this->client->getTupleStatistics(store: $this->storeId);

        expect($statistics->succeeded())->toBeTrue();
        expect($statistics->unwrap()['total_tuples'])->toBe(3);
    });

    test('a tuple read from the server can be deleted and written again', function (): void {
        $anne = ($this->readKeys)()['user:anne'];

        $deleted = $this->client->writeTuples(
            store: $this->storeId,
            model: $this->modelId,
            deletes: new TupleKeys([$anne]),
        );

        expect($deleted->succeeded())->toBeTrue();
        expect(($this->readKeys)())->not->toHaveKey('user:anne');

        $written = $this->client->writeTuples(
            store: $this->storeId,
            model: $this->modelId,
            writes: new TupleKeys([$anne]),
        );

        expect($written->succeeded())->toBeTrue();
        expect(($this->readKeys)()['user:anne']->getCondition()->getContext())->toBe(['allowed' => ['us', 'ca']]);

        $bob = ($this->readKeys)()['user:bob'];

        $this->client->writeTuples(store: $this->storeId, model: $this->modelId, deletes: new TupleKeys([$bob]))
            ->rethrow()
            ->unwrap();

        expect(($this->readKeys)())->not->toHaveKey('user:bob');

        $this->client->writeTuples(store: $this->storeId, model: $this->modelId, writes: new TupleKeys([$bob]))
            ->rethrow()
            ->unwrap();

        $condition = ($this->readKeys)()['user:bob']->getCondition();

        expect($condition->getName())->toBe('in_region');
        expect($condition->getContext())->toBe([]);
    });

    test('listTupleChanges() reads the delete of a conditional tuple', function (): void {
        $anne = ($this->readKeys)()['user:anne'];

        $this->client->writeTuples(store: $this->storeId, model: $this->modelId, deletes: new TupleKeys([$anne]))
            ->rethrow()
            ->unwrap();

        $deleted = [];

        foreach ($this->client->listTupleChanges(store: $this->storeId)->rethrow()->unwrap()->getChanges() as $change) {
            if (TupleOperation::TUPLE_OPERATION_DELETE === $change->getOperation()) {
                $deleted[] = $change->getTupleKey();
            }
        }

        expect($deleted)->toHaveCount(1);
        expect([$deleted[0]->getUser(), $deleted[0]->getRelation(), $deleted[0]->getObject()])
            ->toBe(['user:anne', 'viewer', 'document:1']);
        expect($deleted[0]->getCondition())->toBeNull();
    });

    test('a conditional tuple and the same tuple without a condition are deleted as one', function (): void {
        $anne = ($this->readKeys)()['user:anne'];

        $deleted = $this->client->writeTuples(
            store: $this->storeId,
            model: $this->modelId,
            deletes: new TupleKeys([$anne, tuple('user:anne', 'viewer', 'document:1')]),
        );

        expect($deleted->succeeded())->toBeTrue();
        expect($this->client->tupleExists(store: $this->storeId, tuple: $anne)->rethrow()->unwrap())->toBeFalse();
    });

    test('writeTuples() refuses a write and a delete of one tuple with different conditions', function (): void {
        $anne = ($this->readKeys)()['user:anne'];

        $result = $this->client->writeTuples(
            store: $this->storeId,
            model: $this->modelId,
            writes: new TupleKeys([
                tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', [
                    'allowed' => ['fr'],
                ])),
            ]),
            deletes: new TupleKeys([$anne]),
        );

        expect($result->failed())->toBeTrue();
        expect($result->err())->toBeInstanceOf(ClientException::class);
        expect($result->err()->kind())->toBe(ClientError::Validation);
        expect($result->err()->getMessage())->toBe(trans(Messages::TUPLE_WRITE_DELETE_CONFLICT, [
            'user' => 'user:anne',
            'relation' => 'viewer',
            'object' => 'document:1',
        ]));

        $stored = ($this->readKeys)()['user:anne'];

        expect($stored->getCondition()->getName())->toBe('in_region');
        expect($stored->getCondition()->getContext())->toBe(['allowed' => ['us', 'ca']]);
        expect(($this->readKeys)())->toHaveCount(3);
    });

    test('check() follows the condition', function (): void {
        $allowed = fn (string $region): bool => $this->client->check(
            store: $this->storeId,
            model: $this->modelId,
            tuple: tuple('user:anne', 'viewer', 'document:1'),
            context: (object) ['region' => $region],
        )->rethrow()->unwrap()->getAllowed();

        expect($allowed('us'))->toBeTrue();
        expect($allowed('fr'))->toBeFalse();
    });

    test('batchCheck() follows the condition with the context of each check', function (): void {
        $results = checks(
            $this->client,
            $this->storeId,
            $this->modelId,
            check(correlation: 'us', tuple: tuple('user:anne', 'viewer', 'document:1'), context: (object) [
                'region' => 'us',
            ]),
            check(correlation: 'fr', tuple: tuple('user:anne', 'viewer', 'document:1'), context: (object) [
                'region' => 'fr',
            ]),
        );

        ksort($results);

        expect($results)->toBe(['fr' => false, 'us' => true]);
    });

    test('listObjects() follows a conditional contextual tuple with the context', function (): void {
        $objects = fn (string $region): array => $this->client->listObjects(
            store: $this->storeId,
            model: $this->modelId,
            type: 'document',
            relation: 'viewer',
            user: 'user:erin',
            context: (object) ['region' => $region],
            contextualTuples: new TupleKeys([
                tuple('user:erin', 'viewer', 'document:2', new RelationshipCondition('in_region', [
                    'allowed' => ['us'],
                ])),
            ]),
        )->rethrow()->unwrap()->getObjects();

        expect($objects('us'))->toBe(['document:2']);
        expect($objects('fr'))->toBe([]);
    });

    test('an assertion with a conditional contextual tuple is written and read', function (): void {
        $written = $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([
                new Assertion(
                    tupleKey: new AssertionTupleKey('user:dan', 'viewer', 'document:2'),
                    expectation: true,
                    contextualTuples: new TupleKeys([
                        tuple('user:dan', 'viewer', 'document:2', new RelationshipCondition('in_region', [
                            'allowed' => ['us'],
                        ])),
                    ]),
                    context: ['region' => 'us'],
                ),
            ]),
        );

        expect($written->succeeded())->toBeTrue();

        $read = $this->client->readAssertions(store: $this->storeId, model: $this->modelId);

        expect($read->succeeded())->toBeTrue();

        $assertion = $read->unwrap()->getAssertions()->first();
        $contextual = $assertion->getContextualTuples()->first();

        expect($assertion->getContext())->toBe(['region' => 'us']);
        expect($contextual)->toBeInstanceOf(TupleKeyInterface::class);
        expect($contextual->getCondition()->getName())->toBe('in_region');
        expect($contextual->getCondition()->getContext())->toBe(['allowed' => ['us']]);

        $statistics = $this->client->getAssertionStatistics(store: $this->storeId, model: $this->modelId);

        expect($statistics->succeeded())->toBeTrue();
        expect($statistics->unwrap()['total_assertions'])->toBe(1);
    });

    test('executeAssertions() gives a verdict that depends on the stored context', function (): void {
        $assertion = static fn (string $region): Assertion => new Assertion(
            tupleKey: new AssertionTupleKey('user:anne', 'viewer', 'document:1'),
            expectation: true,
            context: ['region' => $region],
        );

        $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([$assertion('us'), $assertion('fr')]),
        )->rethrow()->unwrap();

        $report = $this->client->executeAssertions(store: $this->storeId, model: $this->modelId)
            ->rethrow()
            ->unwrap();

        $verdicts = [];

        foreach ($report['results'] as $result) {
            $verdicts[$result['assertion']->getContext()['region']] = $result['passed'];
        }

        expect($report['total'])->toBe(2);
        expect($report['failed'])->toBe(1);
        expect($verdicts)->toBe(['us' => true, 'fr' => false]);
    });
});
