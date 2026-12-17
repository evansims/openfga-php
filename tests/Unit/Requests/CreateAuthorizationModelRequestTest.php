<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Exceptions\ClientException;
use OpenFGA\Models\Collections\{
    ConditionGenericTypes,
    ConditionParameters,
    Conditions,
    ConditionsInterface,
    TypeDefinitions,
    TypeDefinitionsInterface,
};
use OpenFGA\Models\{Condition, ConditionParameter, TypeDefinition};
use OpenFGA\Models\Enums\{SchemaVersion, TypeName};
use OpenFGA\Network\RequestMethod;
use OpenFGA\Requests\CreateAuthorizationModelRequest;
use Psr\Http\Message\{StreamFactoryInterface, StreamInterface};

describe('CreateAuthorizationModelRequest', function (): void {
    test('can be instantiated with required parameters', function (): void {
        $typeDefinitions = $this->createStub(TypeDefinitionsInterface::class);

        $request = new CreateAuthorizationModelRequest(
            store: 'test-store',
            typeDefinitions: $typeDefinitions,
        );

        expect($request)->toBeInstanceOf(CreateAuthorizationModelRequest::class);
        expect($request->getStore())->toBe('test-store');
        expect($request->getTypeDefinitions())->toBe($typeDefinitions);
        expect($request->getSchemaVersion())->toBe(SchemaVersion::V1_1); // Default value
        expect($request->getConditions())->toBeNull();
    });

    test('can be instantiated with all parameters', function (): void {
        $typeDefinitions = $this->createStub(TypeDefinitionsInterface::class);
        $conditions = $this->createStub(ConditionsInterface::class);

        $request = new CreateAuthorizationModelRequest(
            store: 'test-store',
            typeDefinitions: $typeDefinitions,
            schemaVersion: SchemaVersion::V1_0,
            conditions: $conditions,
        );

        expect($request->getStore())->toBe('test-store');
        expect($request->getTypeDefinitions())->toBe($typeDefinitions);
        expect($request->getSchemaVersion())->toBe(SchemaVersion::V1_0);
        expect($request->getConditions())->toBe($conditions);
    });

    test('generates correct request context with minimal parameters', function (): void {
        $typeDefinitions = $this->createStub(TypeDefinitionsInterface::class);
        $typeDefinitions->method('jsonSerialize')
            ->willReturn([
                ['type' => 'user'],
                ['type' => 'document', 'relations' => ['viewer' => 'user']],
            ]);

        $stream = $this->createStub(StreamInterface::class);

        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with(json_encode([
                'schema_version' => '1.1',
                'type_definitions' => [
                    ['type' => 'user'],
                    ['type' => 'document', 'relations' => ['viewer' => 'user']],
                ],
            ]))
            ->willReturn($stream);

        $request = new CreateAuthorizationModelRequest(
            store: 'test-store',
            typeDefinitions: $typeDefinitions,
        );

        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/test-store/authorization-models');
        expect($context->getBody())->toBe($stream);
    });

    test('generates correct request context with all parameters', function (): void {
        $typeDefinitions = $this->createStub(TypeDefinitionsInterface::class);
        $typeDefinitions->method('jsonSerialize')
            ->willReturn([
                ['type' => 'user'],
                ['type' => 'document', 'relations' => ['viewer' => 'user']],
            ]);

        $conditions = $this->createStub(ConditionsInterface::class);
        $conditions->method('count')
            ->willReturn(1);
        $conditions->method('jsonSerialize')
            ->willReturn([
                'condition1' => ['name' => 'condition1', 'expression' => 'user.id == "123"'],
            ]);

        $stream = $this->createStub(StreamInterface::class);

        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with(json_encode([
                'schema_version' => '1.0',
                'type_definitions' => [
                    ['type' => 'user'],
                    ['type' => 'document', 'relations' => ['viewer' => 'user']],
                ],
                'conditions' => [
                    'condition1' => ['name' => 'condition1', 'expression' => 'user.id == "123"'],
                ],
            ]))
            ->willReturn($stream);

        $request = new CreateAuthorizationModelRequest(
            store: 'test-store',
            typeDefinitions: $typeDefinitions,
            schemaVersion: SchemaVersion::V1_0,
            conditions: $conditions,
        );

        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/test-store/authorization-models');
        expect($context->getBody())->toBe($stream);
    });

    test('handles different schema versions', function (): void {
        $typeDefinitions = $this->createStub(TypeDefinitionsInterface::class);
        $typeDefinitions->method('jsonSerialize')
            ->willReturn([['type' => 'user']]);

        $stream = $this->createStub(StreamInterface::class);

        $streamFactory = $this->createMock(StreamFactoryInterface::class);

        // Set up expectations for each schema version call
        $streamFactory->expects($this->exactly(2))
            ->method('createStream')
            ->willReturnCallback(function (string $json) use ($stream): StreamInterface {
                $data = json_decode($json, true);
                expect($data['type_definitions'])->toBe([['type' => 'user']]);
                expect($data['schema_version'])->toBeIn(['1.0', '1.1']);

                return $stream;
            });

        // Test each schema version
        foreach (SchemaVersion::cases() as $schemaVersion) {
            $request = new CreateAuthorizationModelRequest(
                store: 'test-store',
                typeDefinitions: $typeDefinitions,
                schemaVersion: $schemaVersion,
            );

            $context = $request->getRequest($streamFactory);

            expect($context->getMethod())->toBe(RequestMethod::POST);
            expect($context->getUrl())->toBe('/stores/test-store/authorization-models');
            expect($context->getBody())->toBe($stream);
        }
    });

    test('filters out null conditions from request body', function (): void {
        $typeDefinitions = $this->createStub(TypeDefinitionsInterface::class);
        $typeDefinitions->method('jsonSerialize')
            ->willReturn([['type' => 'user']]);

        $stream = $this->createStub(StreamInterface::class);

        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with(json_encode([
                'schema_version' => '1.1',
                'type_definitions' => [['type' => 'user']],
            ]))
            ->willReturn($stream);

        $request = new CreateAuthorizationModelRequest(
            store: 'test-store',
            typeDefinitions: $typeDefinitions,
            schemaVersion: SchemaVersion::V1_1,
            conditions: null,
        );

        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/test-store/authorization-models');
        expect($context->getBody())->toBe($stream);
    });

    test('the create request body carries conditions and parameters as maps', function (): void {
        $request = new CreateAuthorizationModelRequest(
            store: 'test-store',
            typeDefinitions: new TypeDefinitions([new TypeDefinition('user')]),
            conditions: new Conditions([
                new Condition(name: 'in_region', expression: 'region in allowed', parameters: new ConditionParameters([
                    'region' => new ConditionParameter(TypeName::STRING),
                    'allowed' => new ConditionParameter(TypeName::LIST, new ConditionGenericTypes([
                        new ConditionParameter(TypeName::STRING),
                    ])),
                ])),
            ]),
        );

        $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), false);

        expect($body->conditions)->toBeObject();
        expect(array_keys((array) $body->conditions))->toBe(['in_region']);
        expect($body->conditions->in_region->parameters)->toBeObject();
        expect(array_keys((array) $body->conditions->in_region->parameters))->toBe(['region', 'allowed']);
        expect($body->conditions->in_region->parameters->allowed->generic_types)->toBeArray();
        expect($body->conditions->in_region->parameters->allowed->generic_types[0]->type_name)
            ->toBe('TYPE_NAME_STRING');
    });

    test('throws when store ID is empty', function (): void {
        new CreateAuthorizationModelRequest(
            store: '',
            typeDefinitions: $this->createStub(TypeDefinitionsInterface::class),
        );
    })->throws(ClientException::class);
});
