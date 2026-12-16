<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;
use OpenFGA\Models\{
    Assertion,
    AssertionTupleKey,
    Condition,
    Metadata,
    RelationMetadata,
    RelationReference,
    TypeDefinition,
    Userset,
};
use OpenFGA\Models\Collections\{
    Assertions,
    ConditionParameters,
    Conditions,
    RelationMetadataCollection,
    RelationReferences,
    TypeDefinitionRelations,
    TypeDefinitions,
};
use stdClass;

use function OpenFGA\tuple;

describe('A condition without parameters', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->storeId = $this->client->createStore(name: 'context-shape-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('is created, read back and created again from what was read', function (): void {
        $document = new TypeDefinition(
            type: 'document',
            relations: new TypeDefinitionRelations(['viewer' => new Userset(direct: new stdClass)]),
            metadata: new Metadata(relations: new RelationMetadataCollection([
                'viewer' => new RelationMetadata(directlyRelatedUserTypes: new RelationReferences([
                    new RelationReference(type: 'user'),
                    new RelationReference(type: 'user', condition: 'always'),
                ])),
            ])),
        );

        $modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: new TypeDefinitions([new TypeDefinition(type: 'user'), $document]),
            conditions: new Conditions([
                new Condition(name: 'always', expression: 'true', parameters: new ConditionParameters([])),
            ]),
        )->rethrow()->unwrap()->getModel();

        $read = $this->client->getAuthorizationModel(store: $this->storeId, model: $modelId)
            ->rethrow()
            ->unwrap()
            ->getModel();

        $condition = $read->getConditions()->first();

        expect($read->getConditions())->toHaveCount(1);
        expect($condition->getName())->toBe('always');
        expect($condition->getExpression())->toBe('true');
        expect($condition->getParameters()?->count() ?? 0)->toBe(0);

        $recreated = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $read->getTypeDefinitions(),
            conditions: $read->getConditions(),
        )->rethrow()->unwrap()->getModel();

        expect($recreated)->toBeString()->not->toBeEmpty();
    });
});

describe('Contexts and request bodies keep their JSON shape', function (): void {
    beforeEach(function (): void {
        $this->client = new Client(url: getOpenFgaUrl());

        $this->storeId = $this->client->createStore(name: 'context-shape-test-' . bin2hex(random_bytes(5)))
            ->rethrow()
            ->unwrap()
            ->getId();

        $dsl = <<<'DSL'
            model
              schema 1.1

            type user

            type document
              relations
                define viewer: [user]
            DSL;

        $model = $this->client->dsl($dsl)->rethrow()->unwrap();

        $this->modelId = $this->client->createAuthorizationModel(
            store: $this->storeId,
            typeDefinitions: $model->getTypeDefinitions(),
        )->rethrow()->unwrap()->getModel();

        $this->assertionWith = static fn (array $context): Assertion => new Assertion(
            tupleKey: new AssertionTupleKey('user:anne', 'viewer', 'document:roadmap'),
            expectation: false,
            context: $context,
        );
    });

    afterEach(function (): void {
        if (isset($this->storeId)) {
            $this->client->deleteStore(store: $this->storeId);
        }
    });

    test('readTuples() given only a store succeeds', function (): void {
        $result = $this->client->readTuples(store: $this->storeId);

        expect($result->succeeded())->toBeTrue();
        expect($result->unwrap()->getTuples())->toHaveCount(0);
    });

    test('an assertion with an empty context is read and written back', function (): void {
        $written = $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([($this->assertionWith)([])]),
        );

        expect($written->succeeded())->toBeTrue();

        $read = $this->client->readAssertions(store: $this->storeId, model: $this->modelId);

        expect($read->succeeded())->toBeTrue();
        expect($read->unwrap()->getAssertions()->first()->getContext())->toBe([]);

        $rewritten = $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: $read->unwrap()->getAssertions(),
        );

        expect($rewritten->succeeded())->toBeTrue();
    });

    test('an assertion whose context has only numeric keys is read', function (): void {
        $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: new Assertions([($this->assertionWith)([1 => 'a', 2 => 'b'])]),
        )->rethrow();

        $read = $this->client->readAssertions(store: $this->storeId, model: $this->modelId);

        expect($read->succeeded())->toBeTrue();

        $assertions = $read->unwrap()->getAssertions();

        expect(array_values($assertions->first()->getContext()))->toEqualCanonicalizing(['a', 'b']);

        $rewritten = $this->client->writeAssertions(
            store: $this->storeId,
            model: $this->modelId,
            assertions: $assertions,
        );

        expect($rewritten->succeeded())->toBeTrue();
    });

    test('check() with an empty context succeeds', function (): void {
        $result = $this->client->check(
            store: $this->storeId,
            model: $this->modelId,
            tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
            context: new stdClass,
        );

        expect($result->succeeded())->toBeTrue();
        expect($result->unwrap()->getAllowed())->toBeFalse();
    });
});
