<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator};
use OpenFGA\Transformer;

describe('TransformerOrOperator', function (): void {
    beforeEach(function (): void {
        $this->validator = AuthorizationModelSchemas::register(new SchemaValidator);
    });

    test('verifies "or" operator already uses regex for flexible matching', function (): void {
        $dsl = <<<'DSL'
            model
              schema 1.1

            type user

            type document
              relations
                define owner: [user]
                define editor: [user]
                define viewer: owner   OR   editor
            DSL;

        $model = Transformer::fromDsl($dsl, $this->validator);

        $documentType = null;

        foreach ($model->getTypeDefinitions() as $td) {
            if ('document' === $td->getType()) {
                $documentType = $td;

                break;
            }
        }

        $relations = $documentType->getRelations();
        $viewerRelation = $relations->get('viewer');

        expect($viewerRelation->getUnion())->not->toBeNull();
        expect($viewerRelation->getUnion()->count())->toBe(2);
    });

    test('handles mixed case OR correctly', function (): void {
        $dsl = <<<'DSL'
            model
              schema 1.1

            type user

            type document
              relations
                define owner: [user]
                define editor: [user]
                define viewer: owner Or editor
            DSL;

        $model = Transformer::fromDsl($dsl, $this->validator);

        $documentType = null;

        foreach ($model->getTypeDefinitions() as $td) {
            if ('document' === $td->getType()) {
                $documentType = $td;

                break;
            }
        }

        $relations = $documentType->getRelations();
        $viewerRelation = $relations->get('viewer');

        expect($viewerRelation->getUnion())->not->toBeNull();
        expect($viewerRelation->getUnion()->count())->toBe(2);
    });
});
