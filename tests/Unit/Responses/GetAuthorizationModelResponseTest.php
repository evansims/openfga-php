<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Responses;

use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, TypeDefinition};
use OpenFGA\Models\Collections\{ConditionGenericTypes, TypeDefinitions};
use OpenFGA\Models\Enums\{SchemaVersion, TypeName};
use OpenFGA\Responses\{GetAuthorizationModelResponse, GetAuthorizationModelResponseInterface};
use OpenFGA\Schemas\{SchemaInterface, SchemaValidator};
use OpenFGA\Tests\Support\Responses\SimpleResponse;
use Psr\Http\Message\RequestInterface;

describe('GetAuthorizationModelResponse', function (): void {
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
        $model = $this->createMock(AuthorizationModelInterface::class);

        $response = new GetAuthorizationModelResponse($model);

        expect($response->getModel())->toBe($model);
    });

    test('fromResponse handles error responses with non-200 status', function (): void {
        $httpResponse = new SimpleResponse(400, json_encode(['code' => 'invalid_request', 'message' => 'Bad request']));
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        GetAuthorizationModelResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 404 not found', function (): void {
        $httpResponse = new SimpleResponse(404, json_encode(['code' => 'authorization_model_not_found', 'message' => 'Authorization model not found']));
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        GetAuthorizationModelResponse::fromResponse($httpResponse, $request, $validator);
    })->throws(NetworkException::class);

    test('fromResponse handles 500 internal server error', function (): void {
        $httpResponse = new SimpleResponse(500, json_encode(['code' => 'internal_error', 'message' => 'Server error']));
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        GetAuthorizationModelResponse::fromResponse($httpResponse, $request, $validator);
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
                $response = new SimpleResponse(200, '{"authorization_model":' . ($this->modelJson)($metadata) . '}');
                $request = test()->createMock(RequestInterface::class);

                $read = GetAuthorizationModelResponse::fromResponse($response, $request, new SchemaValidator);

                return $read->getModel();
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
            $response = new SimpleResponse(200, '{"authorization_model":' . $model . '}');
            $request = test()->createMock(RequestInterface::class);

            $read = GetAuthorizationModelResponse::fromResponse($response, $request, new SchemaValidator);
            $conditions = $read->getModel()->getConditions();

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
        $response = new SimpleResponse(200, '{"authorization_model":' . $model . '}');
        $request = test()->createMock(RequestInterface::class);

        $read = GetAuthorizationModelResponse::fromResponse($response, $request, new SchemaValidator)->getModel();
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
        $response = new SimpleResponse(200, '{"authorization_model":' . $model . '}');
        $request = test()->createMock(RequestInterface::class);

        $read = GetAuthorizationModelResponse::fromResponse($response, $request, new SchemaValidator)->getModel();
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
