<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Responses;

use Nyholm\Psr7\Request;
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, TypeDefinition};
use OpenFGA\Models\Collections\{AuthorizationModels, TypeDefinitions};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Responses\{ListAuthorizationModelsResponse, ListAuthorizationModelsResponseInterface};
use OpenFGA\Schemas\{SchemaInterface, SchemaValidator};
use OpenFGA\Tests\Support\Responses\{AuthorizationModelReads, SimpleResponse};
use Psr\Http\Message\RequestInterface;

use function strlen;

describe('ListAuthorizationModelsResponse', function (): void {
    beforeEach(function (): void {
        $this->read = static function (string $model): AuthorizationModelInterface {
            $response = new SimpleResponse(200, '{"authorization_models":[' . $model . ']}');
            $request = new Request('GET', 'https://fga.example.test/stores');

            return ListAuthorizationModelsResponse::fromResponse($response, $request, new SchemaValidator)
                ->getModels()
                ->first();
        };
    });

    test('implements ListAuthorizationModelsResponseInterface', function (): void {
        $models = new AuthorizationModels;
        $response = new ListAuthorizationModelsResponse($models);
        expect($response)->toBeInstanceOf(ListAuthorizationModelsResponseInterface::class);
    });

    test('constructs with models only', function (): void {
        $typeDefinitions = new TypeDefinitions(
            new TypeDefinition('user'),
            new TypeDefinition('document'),
        );

        $model1 = new AuthorizationModel(
            id: 'model-1',
            schemaVersion: SchemaVersion::V1_1,
            typeDefinitions: $typeDefinitions,
        );

        $model2 = new AuthorizationModel(
            id: 'model-2',
            schemaVersion: SchemaVersion::V1_1,
            typeDefinitions: $typeDefinitions,
        );

        $models = new AuthorizationModels($model1, $model2);

        $response = new ListAuthorizationModelsResponse($models);

        expect($response->getModels())->toBe($models);
        expect($response->getContinuationToken())->toBeNull();
    });

    test('constructs with models and continuation token', function (): void {
        $models = new AuthorizationModels;
        $continuationToken = 'next-page-token-xyz';

        $response = new ListAuthorizationModelsResponse($models, $continuationToken);

        expect($response->getModels())->toBe($models);
        expect($response->getContinuationToken())->toBe($continuationToken);
    });

    test('handles empty models collection', function (): void {
        $models = new AuthorizationModels;
        $response = new ListAuthorizationModelsResponse($models);

        expect($response->getModels())->toBe($models);
        expect($response->getModels()->count())->toBe(0);
    });

    test('handles large models collection', function (): void {
        $models = new AuthorizationModels;

        for ($i = 1; 10 >= $i; ++$i) {
            $typeDefinitions = new TypeDefinitions(
                new TypeDefinition('user'),
                new TypeDefinition("resource{$i}"),
            );

            $model = new AuthorizationModel(
                id: "model-{$i}",
                schemaVersion: SchemaVersion::V1_1,
                typeDefinitions: $typeDefinitions,
            );

            $models->add($model);
        }

        $response = new ListAuthorizationModelsResponse($models, 'pagination-token');

        expect($response->getModels()->count())->toBe(10);
        expect($response->getContinuationToken())->toBe('pagination-token');
    });

    test('schema returns expected structure', function (): void {
        $schema = ListAuthorizationModelsResponse::schema();

        expect($schema)->toBeInstanceOf(SchemaInterface::class);
        expect($schema->getClassName())->toBe(ListAuthorizationModelsResponse::class);

        $properties = $schema->getProperties();
        expect($properties)->toHaveCount(2);

        expect($properties)->toHaveKeys(['authorization_models', 'continuation_token']);

        expect($properties['authorization_models']->name)->toBe('authorization_models');
        expect($properties['authorization_models']->type)->toBe('object');
        expect($properties['authorization_models']->required)->toBeTrue();

        expect($properties['continuation_token']->name)->toBe('continuation_token');
        expect($properties['continuation_token']->type)->toBe('string');
        expect($properties['continuation_token']->required)->toBeFalse();
    });

    test('schema is cached', function (): void {
        $schema1 = ListAuthorizationModelsResponse::schema();
        $schema2 = ListAuthorizationModelsResponse::schema();

        expect($schema1)->toBe($schema2);
    });

    test('handles empty continuation token', function (): void {
        $models = new AuthorizationModels;
        $response = new ListAuthorizationModelsResponse($models, '');

        expect($response->getContinuationToken())->toBeNull();
    });

    test('handles long continuation token', function (): void {
        $models = new AuthorizationModels;
        $longToken = str_repeat('a', 1000);

        $response = new ListAuthorizationModelsResponse($models, $longToken);

        expect($response->getContinuationToken())->toBe($longToken);
        expect(strlen($response->getContinuationToken()))->toBe(1000);
    });

    test('fromResponse handles error responses with non-200 status', function (): void {
        $httpResponse = new SimpleResponse(400, json_encode(['code' => 'invalid_request', 'message' => 'Bad request']));
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        ListAuthorizationModelsResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 401 unauthorized error', function (): void {
        $httpResponse = new SimpleResponse(
            401,
            json_encode(['code' => 'unauthenticated', 'message' => 'Unauthorized']),
        );
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        ListAuthorizationModelsResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 500 internal server error', function (): void {
        $httpResponse = new SimpleResponse(
            500,
            json_encode(['code' => 'internal_error', 'message' => 'Internal server error']),
        );
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        ListAuthorizationModelsResponse::fromResponse($httpResponse, $request, $validator);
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
