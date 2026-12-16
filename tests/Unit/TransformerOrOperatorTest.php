<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Exceptions\SerializationException;
use OpenFGA\{Messages, Transformer};
use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator};
use OpenFGA\Translation\Translator;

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
                define viewer: owner   or   editor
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

    test('refuses an operator that is not written in lower case, as the OpenFGA CLI does', function (
        string $expression,
    ): void {
        $dsl = <<<DSL
            model
              schema 1.1

            type user

            type document
              relations
                define owner: [user]
                define editor: [user]
                define viewer: {$expression}
            DSL;

        expect(fn () => Transformer::fromDsl($dsl, $this->validator))->toThrow(
            SerializationException::class,
            Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $expression]),
        );
    })->with([
        'OR' => ['owner OR editor'],
        'Or' => ['owner Or editor'],
        'oR with extra spacing' => ['owner   oR   editor'],
        'AND' => ['owner AND editor'],
        'And' => ['owner And editor'],
        'BUT NOT' => ['owner BUT NOT editor'],
        'but NOT' => ['owner but NOT editor'],
        'BuT nOt after a group' => ['(owner   or   editor)   BuT   nOt   owner'],
    ]);
});
