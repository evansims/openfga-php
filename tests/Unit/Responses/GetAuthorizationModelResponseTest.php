<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Responses;

use Nyholm\Psr7\Request;
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, TypeDefinition};
use OpenFGA\Models\Collections\TypeDefinitions;
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Responses\{GetAuthorizationModelResponse, GetAuthorizationModelResponseInterface};
use OpenFGA\Schemas\{SchemaInterface, SchemaValidator};
use OpenFGA\Tests\Support\Responses\{AuthorizationModelReads, SimpleResponse};
use Psr\Http\Message\RequestInterface;

describe('GetAuthorizationModelResponse', function (): void {
    beforeEach(function (): void {
        $this->read = static function (string $model): AuthorizationModelInterface {
            $response = new SimpleResponse(200, '{"authorization_model":' . $model . '}');
            $request = new Request('GET', 'https://fga.example.test/stores');

            return GetAuthorizationModelResponse::fromResponse($response, $request, new SchemaValidator)->getModel();
        };
    });

    test('implements GetAuthorizationModelResponseInterface', function (): void {
        $response = new GetAuthorizationModelResponse;
        expect($response)->toBeInstanceOf(GetAuthorizationModelResponseInterface::class);
    });

    test('constructs with null model', function (): void {
        $response = new GetAuthorizationModelResponse;
        expect($response->getModel())->toBeNull();
    });

    test('constructs with AuthorizationModel', function (): void {
        $typeDefinitions = new TypeDefinitions(
            new TypeDefinition('user'),
            new TypeDefinition('document'),
        );

        $model = new AuthorizationModel(
            id: 'model-123',
            schemaVersion: SchemaVersion::V1_1,
            typeDefinitions: $typeDefinitions,
        );

        $response = new GetAuthorizationModelResponse($model);
        expect($response->getModel())->toBe($model);
    });

    test('schema returns expected structure', function (): void {
        $schema = GetAuthorizationModelResponse::schema();

        expect($schema)->toBeInstanceOf(SchemaInterface::class);
        expect($schema->getClassName())->toBe(GetAuthorizationModelResponse::class);

        $properties = $schema->getProperties();
        expect($properties)->toHaveCount(1);
        expect($properties['authorization_model']->name)->toBe('authorization_model');
        expect($properties['authorization_model']->type)->toBe('object');
        expect($properties['authorization_model']->required)->toBeFalse();
    });

    test('schema is cached', function (): void {
        $schema1 = GetAuthorizationModelResponse::schema();
        $schema2 = GetAuthorizationModelResponse::schema();

        expect($schema1)->toBe($schema2);
    });

    test('handles model with conditions', function (): void {
        $model = $this->createStub(AuthorizationModelInterface::class);

        $response = new GetAuthorizationModelResponse($model);

        expect($response->getModel())->toBe($model);
    });

    test('fromResponse handles error responses with non-200 status', function (): void {
        $httpResponse = new SimpleResponse(400, json_encode(['code' => 'invalid_request', 'message' => 'Bad request']));
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        GetAuthorizationModelResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 404 not found', function (): void {
        $httpResponse = new SimpleResponse(
            404,
            json_encode(['code' => 'authorization_model_not_found', 'message' => 'Authorization model not found']),
        );
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        GetAuthorizationModelResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 500 internal server error', function (): void {
        $httpResponse = new SimpleResponse(500, json_encode(['code' => 'internal_error', 'message' => 'Server error']));
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        GetAuthorizationModelResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    describe('a model with conditions', function (): void {
        test('a model with a condition is read', function (): void {
            $model = ($this->read)(AuthorizationModelReads::conditionModel('null'));

            AuthorizationModelReads::expectConditionRead($model);
        });

        test('a condition\'s metadata is read when the server sends it', function (): void {
            $metadata = '{"module":"core","source_info":{"file":"core.fga"}}';
            $model = ($this->read)(AuthorizationModelReads::conditionModel($metadata));

            AuthorizationModelReads::expectConditionMetadataRead($model);
        });

        test('what was read serializes to what the API takes', function (): void {
            $model = ($this->read)(AuthorizationModelReads::conditionModel('null'));

            AuthorizationModelReads::expectConditionsSerializeForTheApi($model);
        });

        test('a model whose condition is named conditions is read', function (): void {
            $model = ($this->read)(AuthorizationModelReads::conditionNamedConditionsModel());

            AuthorizationModelReads::expectConditionNamedConditionsRead($model);
        });
    });

    test('a type with a relation named relations is read', function (): void {
        $model = ($this->read)(AuthorizationModelReads::relationNamedRelationsModel());

        AuthorizationModelReads::expectRelationNamedRelationsRead($model);
    });

    test('a model with a conditional restriction is read by a validator of your own', function (): void {
        $model = ($this->read)(AuthorizationModelReads::conditionalRestrictionModel());

        AuthorizationModelReads::expectConditionalRestrictionRead($model);
    });
});
