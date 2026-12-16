<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Integration;

use OpenFGA\Client;
use OpenFGA\Models\Collections\{
    ConditionParameters,
    Conditions,
    RelationMetadataCollection,
    RelationReferences,
    TypeDefinitionRelations,
    TypeDefinitions,
};
use OpenFGA\Models\{Condition, Metadata, RelationMetadata, RelationReference, TypeDefinition, Userset};
use stdClass;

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
