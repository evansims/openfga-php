<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Schemas;

use OpenFGA\Models\AuthorizationModel;
use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator};
use OpenFGA\Tests\Support\Responses\AuthorizationModelReads;

describe('AuthorizationModelSchemas', function (): void {
    test(
        'a fresh validator reads a model with conditions, conditional restrictions, tuple-to-userset and '
        . 'difference relations after register()',
        function (): void {
            $validator = new SchemaValidator;

            expect(AuthorizationModelSchemas::register($validator))->toBe($validator);

            $data = json_decode(AuthorizationModelReads::conditionalRestrictionModel(), true);
            $model = $validator->validateAndTransform($data, AuthorizationModel::class);

            expect($model)->toBeInstanceOf(AuthorizationModel::class);
            expect($model->getConditions()->first()->getExpression())->toBe('region == "us"');
            AuthorizationModelReads::expectConditionalRestrictionRead($model);
        },
    );

    test('register() can be called twice', function (): void {
        $validator = new SchemaValidator;

        $schemas = AuthorizationModelSchemas::register($validator)->getSchemas();

        expect(AuthorizationModelSchemas::register($validator))->toBe($validator);
        expect($validator->getSchemas())->toBe($schemas);

        $data = json_decode(AuthorizationModelReads::conditionalRestrictionModel(), true);

        AuthorizationModelReads::expectConditionalRestrictionRead(
            $validator->validateAndTransform($data, AuthorizationModel::class),
        );
    });
});
