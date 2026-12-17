<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use DateTimeImmutable;
use Exception;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Exceptions\{ClientError, ClientException, NetworkException};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, Store, StoreInterface, TypeDefinition};
use OpenFGA\Models\Collections\{AuthorizationModels, ConditionsInterface, TypeDefinitions, TypeDefinitionsInterface};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Network\RequestManager;
use OpenFGA\Repositories\{HttpModelRepository, ModelRepositoryInterface};
use OpenFGA\Responses\{GetAuthorizationModelResponse, ListAuthorizationModelsResponse};
use OpenFGA\Results\{Failure, Success};
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Services\{HttpService, ModelService, ModelServiceInterface};
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use OpenFGA\Translation\Translator;

function modelServiceOverHttp(RecordingHttpClient $http): ModelService
{
    $factory = new Psr17Factory;

    $manager = new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 0,
        httpClient: $http,
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
    );

    return new ModelService(
        new HttpModelRepository(new HttpService($manager), new SchemaValidator, 'store-1'),
        Language::English,
    );
}

beforeEach(function (): void {
    $this->mockModelRepository = test()->createMock(ModelRepositoryInterface::class);

    $this->service = new ModelService(
        $this->mockModelRepository,
        Language::English,
    );

    $this->store = new Store(
        'store-123',
        'Test Store',
        new DateTimeImmutable,
        new DateTimeImmutable,
    );
    $this->typeDefinitions = new TypeDefinitions([
        new TypeDefinition('document'),
    ]);
});

describe('ModelService', function (): void {
    it('implements ModelServiceInterface', function (): void {
        $this->mockModelRepository->expects($this->never())->method($this->anything());

        expect($this->service)->toBeInstanceOf(ModelServiceInterface::class);
    });

    describe('validateModel', function (): void {
        it('validates successful with valid type definitions', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $result = $this->service->validateModel($this->typeDefinitions);

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeTrue();
        });

        it('fails validation for empty type definitions', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $emptyTypeDefinitions = new TypeDefinitions([]);

            $result = $this->service->validateModel($emptyTypeDefinitions);

            expect($result)->toBeInstanceOf(Failure::class);
        });

        it('detects duplicate type names', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $duplicateTypeDefinitions = new TypeDefinitions([
                new TypeDefinition('document'),
                new TypeDefinition('document'),
            ]);

            $result = $this->service->validateModel($duplicateTypeDefinitions);

            expect($result)->toBeInstanceOf(Failure::class);
        });

        it('supports different schema versions', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $result = $this->service->validateModel(
                $this->typeDefinitions,
                SchemaVersion::V1_0,
            );

            expect($result)->toBeInstanceOf(Success::class);
        });
    });

    describe('createModel', function (): void {
        it('validates type definitions before creating model', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $emptyTypeDefinitions = new TypeDefinitions([]);

            $result = $this->service->createModel(
                $emptyTypeDefinitions,
            );

            expect($result)->toBeInstanceOf(Failure::class);
        });

        it('detects duplicate type definitions', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $duplicateTypeDefinitions = new TypeDefinitions([
                new TypeDefinition('document'),
                new TypeDefinition('document'), // Duplicate
            ]);

            $result = $this->service->createModel(
                $duplicateTypeDefinitions,
            );

            expect($result)->toBeInstanceOf(Failure::class);
        });
    });

    describe('listAllModels', function (): void {
        it('forwards pagination parameters to the repository', function (): void {
            $continuationToken = 'token-abc';
            $pageSize = 10;

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('list')
                ->with($pageSize, $continuationToken)
                ->willReturn(new Success(null));

            $result = $this->service->listAllModels(
                continuationToken: $continuationToken,
                pageSize: $pageSize,
            );

            expect($result)->toBeInstanceOf(Success::class);
        });

        it('forwards failure from repository', function (): void {
            $failure = new Failure(new Exception('Repository error'));

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('list')
                ->willReturn($failure);

            $result = $this->service->listAllModels();

            expect($result)->toBe($failure);
        });
    });

    describe('findModel', function (): void {
        it('delegates to repository for model retrieval', function (): void {
            $modelId = 'model-123';
            $success = new Success(null);

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('get')
                ->with($modelId)
                ->willReturn($success);

            $result = $this->service->findModel($modelId);

            expect($result)->toBe($success);
        });

        it('forwards failure from repository', function (): void {
            $modelId = 'model-123';
            $failure = new Failure(new Exception('Model not found'));

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('get')
                ->with($modelId)
                ->willReturn($failure);

            $result = $this->service->findModel($modelId);

            expect($result)->toBe($failure);
        });
    });

    describe('cloneModel', function (): void {
        it('clones model successfully', function (): void {
            $sourceModelId = 'model-123';
            $mockModel = $this->createStub(AuthorizationModelInterface::class);
            $mockTypeDefinitions = $this->createStub(TypeDefinitionsInterface::class);
            $mockConditions = $this->createStub(ConditionsInterface::class);

            $mockModel->method('getTypeDefinitions')->willReturn($mockTypeDefinitions);
            $mockModel->method('getSchemaVersion')->willReturn(SchemaVersion::V1_1);
            $mockModel->method('getConditions')->willReturn($mockConditions);

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('get')
                ->with($sourceModelId)
                ->willReturn(new Success(new GetAuthorizationModelResponse($mockModel)));

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('create')
                ->with($mockTypeDefinitions, SchemaVersion::V1_1, $mockConditions)
                ->willReturn(new Success(null));

            $result = $this->service->cloneModel($sourceModelId);

            expect($result)->toBeInstanceOf(Success::class);
        });

        it('returns failure when source model not found', function (): void {
            $sourceModelId = 'model-123';
            $failure = new Failure(new Exception('Model not found'));

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('get')
                ->with($sourceModelId)
                ->willReturn($failure);

            $this->mockModelRepository
                ->expects(test()->never())
                ->method('create');

            $result = $this->service->cloneModel($sourceModelId);

            expect($result)->toBe($failure);
        });

        it('returns failure when model creation fails', function (): void {
            $sourceModelId = 'model-123';
            $mockModel = $this->createStub(AuthorizationModelInterface::class);
            $mockTypeDefinitions = $this->createStub(TypeDefinitionsInterface::class);
            $mockConditions = $this->createStub(ConditionsInterface::class);
            $createFailure = new Failure(new Exception('Creation failed'));

            $mockModel->method('getTypeDefinitions')->willReturn($mockTypeDefinitions);
            $mockModel->method('getSchemaVersion')->willReturn(SchemaVersion::V1_1);
            $mockModel->method('getConditions')->willReturn($mockConditions);

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('get')
                ->with($sourceModelId)
                ->willReturn(new Success(new GetAuthorizationModelResponse($mockModel)));

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('create')
                ->willReturn($createFailure);

            $result = $this->service->cloneModel($sourceModelId);

            expect($result)->toBe($createFailure);
        });

        it('a response with no model is a Failure and creates nothing', function (): void {
            $this->mockModelRepository
                ->expects(test()->once())
                ->method('get')
                ->with('model-123')
                ->willReturn(new Success(new GetAuthorizationModelResponse));

            $this->mockModelRepository
                ->expects(test()->never())
                ->method('create');

            $result = $this->service->cloneModel('model-123');

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err())->toBeInstanceOf(ClientException::class);
            expect($result->err()->kind())->toBe(ClientError::Serialization);
            expect($result->err()->context()['message'])
                ->toBe(Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE));
        });

        it('a response of an unexpected type is a Failure and creates nothing', function (): void {
            $this->mockModelRepository
                ->expects(test()->once())
                ->method('get')
                ->with('model-123')
                ->willReturn(new Success(
                    new AuthorizationModel('01J7P9R5X5AAAAAAAAAAAAAAAA', SchemaVersion::V1_1, $this->typeDefinitions),
                ));

            $this->mockModelRepository
                ->expects(test()->never())
                ->method('create');

            $result = $this->service->cloneModel('model-123');

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err())->toBeInstanceOf(ClientException::class);
            expect($result->err()->kind())->toBe(ClientError::Serialization);
            expect($result->err()->context()['message'])
                ->toBe(Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE));
        });
    });

    describe('getLatestModel', function (): void {
        it('returns latest model when models exist', function (): void {
            $newest = new AuthorizationModel('01J7P9R5X5AAAAAAAAAAAAAAAA', SchemaVersion::V1_1, $this->typeDefinitions);
            $older = new AuthorizationModel('01J7P9R5X5BBBBBBBBBBBBBBBB', SchemaVersion::V1_1, $this->typeDefinitions);

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('list')
                ->with(1)
                ->willReturn(new Success(new ListAuthorizationModelsResponse(
                    new AuthorizationModels([$newest, $older]),
                )));

            $result = $this->service->getLatestModel($this->store);

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBe($newest);
        });

        it('returns failure when no models exist', function (): void {
            $this->mockModelRepository
                ->expects(test()->once())
                ->method('list')
                ->with(1)
                ->willReturn(new Success(new ListAuthorizationModelsResponse(new AuthorizationModels([]))));

            $result = $this->service->getLatestModel($this->store);

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::Validation);
        });

        it('forwards failure from repository', function (): void {
            $failure = new Failure(new Exception('List failed'));

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('list')
                ->with(1)
                ->willReturn($failure);

            $result = $this->service->getLatestModel($this->store);

            expect($result)->toBe($failure);
        });

        it('handles string store ID', function (): void {
            $this->mockModelRepository
                ->expects(test()->once())
                ->method('list')
                ->with(1)
                ->willReturn(new Success(new ListAuthorizationModelsResponse(new AuthorizationModels([]))));

            $result = $this->service->getLatestModel('store-456');

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->context()['message'])->toContain('store-456');
        });

        it('returns the newest model through the real repository', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, json_encode([
                'authorization_models' => [
                    ['id' => '01J7P9R5X5AAAAAAAAAAAAAAAA', 'schema_version' => '1.1', 'type_definitions' => [
                        ['type' => 'user'],
                    ]],
                    ['id' => '01J7P9R5X5BBBBBBBBBBBBBBBB', 'schema_version' => '1.1', 'type_definitions' => [
                        ['type' => 'user'],
                    ]],
                ],
                'continuation_token' => '',
            ])));

            $result = modelServiceOverHttp($http)->getLatestModel('store-1');

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeInstanceOf(AuthorizationModelInterface::class);
            expect($result->unwrap()->getId())->toBe('01J7P9R5X5AAAAAAAAAAAAAAAA');
            expect($http->requests)->toHaveCount(1);
            expect($http->requests[0]->getMethod())->toBe('GET');
            expect($http->requests[0]->getUri()->getPath())->toBe('/stores/store-1/authorization-models');
            expect($http->requests[0]->getUri()->getQuery())->toContain('page_size=1');
        });

        it('a store with no models is a Failure', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $http = new RecordingHttpClient(
                fn () => RecordingHttpClient::json(200, '{"authorization_models":[]}'),
            );

            $result = modelServiceOverHttp($http)->getLatestModel('store-1');

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err())->toBeInstanceOf(ClientException::class);
            expect($result->err()->kind())->toBe(ClientError::Validation);
            expect($result->err()->context()['message'])->toBe('No authorization models found in store store-1');
        });

        it("another store's ID is a Failure and sends nothing", function (StoreInterface | string $store): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $http = new RecordingHttpClient(
                fn () => RecordingHttpClient::json(200, '{"authorization_models":[]}'),
            );

            $result = modelServiceOverHttp($http)->getLatestModel($store);

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err())->toBeInstanceOf(ClientException::class);
            expect($result->err()->kind())->toBe(ClientError::Validation);
            expect($result->err()->context()['message'])
                ->toBe('This service works with store store-1, not store-2');
            expect($http->requests)->toHaveCount(0);
        })->with([
            'a store ID' => ['store-2'],
            'a store' => fn () => new Store('store-2', 'Other Store', new DateTimeImmutable, new DateTimeImmutable),
        ]);

        it('a repository that cannot tell its store is asked anyway', function (): void {
            $model = new AuthorizationModel('01J7P9R5X5AAAAAAAAAAAAAAAA', SchemaVersion::V1_1, $this->typeDefinitions);

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('list')
                ->with(1)
                ->willReturn(new Success(new ListAuthorizationModelsResponse(new AuthorizationModels([$model]))));

            $result = $this->service->getLatestModel('anything');

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBe($model);
        });

        it('a repository failure is passed on', function (): void {
            $this->mockModelRepository->expects($this->never())->method($this->anything());

            $http = new RecordingHttpClient(
                fn () => RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}'),
            );

            $result = modelServiceOverHttp($http)->getLatestModel('store-1');

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err())->toBeInstanceOf(NetworkException::class);
            expect($http->requests)->toHaveCount(1);
        });

        it('a response of an unexpected type is a Failure', function (): void {
            $this->mockModelRepository
                ->expects(test()->once())
                ->method('list')
                ->with(1)
                ->willReturn(new Success(new AuthorizationModels([
                    new AuthorizationModel('01J7P9R5X5AAAAAAAAAAAAAAAA', SchemaVersion::V1_1, $this->typeDefinitions),
                ])));

            $result = $this->service->getLatestModel($this->store);

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err())->toBeInstanceOf(ClientException::class);
            expect($result->err()->kind())->toBe(ClientError::Serialization);
            expect($result->err()->context()['message'])
                ->toBe(Translator::trans(Messages::RESPONSE_UNEXPECTED_TYPE));
        });
    });

    describe('createModel', function (): void {
        it('creates model successfully when validation passes', function (): void {
            $success = new Success(null);

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('create')
                ->with($this->typeDefinitions, SchemaVersion::V1_1, null)
                ->willReturn($success);

            $result = $this->service->createModel($this->typeDefinitions);

            expect($result)->toBe($success);
        });

        it('returns validation failure before attempting creation', function (): void {
            $emptyTypeDefinitions = new TypeDefinitions([]);

            $this->mockModelRepository
                ->expects(test()->never())
                ->method('create');

            $result = $this->service->createModel($emptyTypeDefinitions);

            expect($result)->toBeInstanceOf(Failure::class);
        });

        it('forwards repository creation failure', function (): void {
            $failure = new Failure(new Exception('Creation failed'));

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('create')
                ->willReturn($failure);

            $result = $this->service->createModel($this->typeDefinitions);

            expect($result)->toBe($failure);
        });

        it('supports custom schema version and conditions', function (): void {
            $mockConditions = $this->createStub(ConditionsInterface::class);
            $success = new Success(null);

            $this->mockModelRepository
                ->expects(test()->once())
                ->method('create')
                ->with($this->typeDefinitions, SchemaVersion::V1_0, $mockConditions)
                ->willReturn($success);

            $result = $this->service->createModel(
                $this->typeDefinitions,
                $mockConditions,
                SchemaVersion::V1_0,
            );

            expect($result)->toBe($success);
        });
    });
});
