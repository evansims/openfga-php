<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Responses;

use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, TypeDefinition};
use OpenFGA\Models\Collections\{AuthorizationModels, ConditionGenericTypes, TypeDefinitions};
use OpenFGA\Models\Enums\{SchemaVersion, TypeName};
use OpenFGA\Responses\{ListAuthorizationModelsResponse, ListAuthorizationModelsResponseInterface};
use OpenFGA\Schemas\{SchemaInterface, SchemaValidator};
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use Psr\Http\Message\RequestInterface;

use function strlen;

describe('ListAuthorizationModelsResponse', function (): void {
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

        expect($response->getContinuationToken())->toBe('');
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        ListAuthorizationModelsResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 401 unauthorized error', function (): void {
        $httpResponse = new SimpleResponse(401, json_encode(['code' => 'unauthenticated', 'message' => 'Unauthorized']));
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        ListAuthorizationModelsResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 500 internal server error', function (): void {
        $httpResponse = new SimpleResponse(500, json_encode(['code' => 'internal_error', 'message' => 'Internal server error']));
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        ListAuthorizationModelsResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    describe('a model with conditions', function (): void {
        beforeEach(function (): void {
            $this->modelJson = static fn (string $metadata): string => '{"id":"01JCONDITIONS0000000000000",'
                . '"schema_version":"1.1","type_definitions":[{"type":"user"}],'
                . '"conditions":{"in_region":{"name":"in_region","expression":"region in allowed",'
                . '"metadata":' . $metadata . ',"parameters":{'
                . '"allowed":{"type_name":"TYPE_NAME_LIST",'
                . '"generic_types":[{"type_name":"TYPE_NAME_STRING","generic_types":[]}]},'
                . '"region":{"type_name":"TYPE_NAME_STRING","generic_types":[]}}}}}';

            $this->read = function (string $metadata): AuthorizationModelInterface {
                $response = new SimpleResponse(200, '{"authorization_models":[' . ($this->modelJson)($metadata) . ']}');
                $request = test()->createMock(RequestInterface::class);

                $read = ListAuthorizationModelsResponse::fromResponse($response, $request, new SchemaValidator);

                return $read->getModels()->first();
            };
        });

        test('a model with a condition is read', function (): void {
            $conditions = ($this->read)('null')->getConditions();

            expect($conditions)->toHaveCount(1);

            $condition = $conditions->first();
            $allowed = $condition->getParameters()->get('allowed');
            $region = $condition->getParameters()->get('region');

            expect($condition->getName())->toBe('in_region');
            expect($allowed->getTypeName())->toBe(TypeName::LIST);
            expect($allowed->getGenericTypes()->first()->getTypeName())->toBe(TypeName::STRING);
            expect($region->getGenericTypes())->toBeInstanceOf(ConditionGenericTypes::class);
            expect($region->getGenericTypes()->isEmpty())->toBeTrue();
            expect($condition->getMetadata())->toBeNull();
        });

        test('a condition\'s metadata is read when the server sends it', function (): void {
            $model = ($this->read)('{"module":"core","source_info":{"file":"core.fga"}}');

            expect($model->getConditions()->first()->getMetadata()->getModule())->toBe('core');
        });

        test('what was read serializes to what the API takes', function (): void {
            $decoded = json_decode(json_encode(($this->read)('null')->getConditions()), true);

            expect(array_keys($decoded))->toBe(['in_region']);
            expect(array_keys($decoded['in_region']['parameters']))->toBe(['allowed', 'region']);
        });

        test('a model whose condition is named conditions is read', function (): void {
            $model = '{"id":"01JCONDITIONS0000000000000","schema_version":"1.1",'
                . '"type_definitions":[{"type":"user"}],"conditions":{'
                . '"conditions":{"name":"conditions","expression":"flag","metadata":null,'
                . '"parameters":{"flag":{"type_name":"TYPE_NAME_BOOL","generic_types":[]}}},'
                . '"in_region":{"name":"in_region","expression":"region == \\"us\\"","metadata":null,'
                . '"parameters":{"region":{"type_name":"TYPE_NAME_STRING","generic_types":[]}}}}}';
            $response = new SimpleResponse(200, '{"authorization_models":[' . $model . ']}');
            $request = test()->createMock(RequestInterface::class);

            $read = ListAuthorizationModelsResponse::fromResponse($response, $request, new SchemaValidator);
            $conditions = $read->getModels()->first()->getConditions();

            $names = [];

            foreach ($conditions as $condition) {
                $names[] = $condition->getName();
            }

            expect($names)->toBe(['conditions', 'in_region']);
            expect($conditions->first()->getExpression())->toBe('flag');
            expect($conditions->first()->getParameters()->get('flag')->getTypeName())->toBe(TypeName::BOOL);
        });
    });

    test('a type with a relation named relations is read', function (): void {
        $model = '{"id":"01JRELATIONS000000000000000","schema_version":"1.1","type_definitions":['
            . '{"type":"user"},{"type":"document","relations":{"relations":{"this":{}},"viewer":{"this":{}}},'
            . '"metadata":{"relations":{"relations":{"module":""},"viewer":{"module":""}}}}]}';
        $response = new SimpleResponse(200, '{"authorization_models":[' . $model . ']}');
        $request = test()->createMock(RequestInterface::class);

        $read = ListAuthorizationModelsResponse::fromResponse($response, $request, new SchemaValidator)
            ->getModels()
            ->first();
        $document = $read->getTypeDefinitions()->get(1);

        expect($document->getType())->toBe('document');
        expect(array_keys($document->getRelations()->toArray()))->toBe(['relations', 'viewer']);
        expect(array_keys($document->getMetadata()->getRelations()->toArray()))->toBe(['relations', 'viewer']);
    });

    test('a model with a conditional restriction is read by a validator of your own', function (): void {
        $model = '{"id":"01JRESTRICTIONS00000000000","schema_version":"1.1","type_definitions":['
            . '{"type":"user"},{"type":"folder","relations":{"viewer":{"this":{}}},'
            . '"metadata":{"relations":{"viewer":{"directly_related_user_types":[{"type":"user"}]}}}},'
            . '{"type":"document","relations":{"parent":{"this":{}},"blocked":{"this":{}},"viewer":{"this":{}},'
            . '"inherited":{"tupleToUserset":{"tupleset":{"object":"","relation":"parent"},'
            . '"computedUserset":{"object":"","relation":"viewer"}}},'
            . '"can_view":{"difference":{"base":{"computedUserset":{"object":"","relation":"viewer"}},'
            . '"subtract":{"computedUserset":{"object":"","relation":"blocked"}}}}},'
            . '"metadata":{"relations":{"parent":{"directly_related_user_types":[{"type":"folder"}]},'
            . '"blocked":{"directly_related_user_types":[{"type":"user"}]},'
            . '"viewer":{"directly_related_user_types":[{"type":"user","condition":"in_region"}]}}}}],'
            . '"conditions":{"in_region":{"name":"in_region","expression":"region == \\"us\\"",'
            . '"parameters":{"region":{"type_name":"TYPE_NAME_STRING","generic_types":[]}}}}}';
        $response = new SimpleResponse(200, '{"authorization_models":[' . $model . ']}');
        $request = test()->createMock(RequestInterface::class);

        $read = ListAuthorizationModelsResponse::fromResponse($response, $request, new SchemaValidator)
            ->getModels()
            ->first();
        $document = $read->getTypeDefinitions()->get(2);
        $restriction = $document->getMetadata()->getRelations()->get('viewer')->getDirectlyRelatedUserTypes()->first();

        expect($restriction->getType())->toBe('user');
        expect($restriction->getCondition())->toBe('in_region');
        expect($document->getRelations()->get('inherited')->getTupleToUserset()->getTupleset()->getRelation())
            ->toBe('parent');
        expect($document->getRelations()->get('can_view')->getDifference()->getSubtract()->getComputedUserset()
            ->getRelation())->toBe('blocked');
    });
});
