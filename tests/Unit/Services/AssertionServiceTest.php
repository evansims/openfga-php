<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use DateTimeImmutable;
use Exception;
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\{
    Assertion,
    AssertionTupleKey,
    AuthorizationModel,
    BatchCheckSingleResult,
    CheckError,
    Store,
    TupleKey,
    TypeDefinition,
    Userset,
};
use OpenFGA\Models\Collections\{
    Assertions,
    BatchCheckItemsInterface,
    TupleKeys,
    TypeDefinitionRelations,
    TypeDefinitions,
};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Repositories\{AssertionRepositoryInterface, ModelRepositoryInterface};
use OpenFGA\Responses\{BatchCheckResponse, GetAuthorizationModelResponse, ReadAssertionsResponse};
use OpenFGA\Results\{Failure, Success};
use OpenFGA\Services\{AssertionService, AssertionServiceInterface, AuthorizationServiceInterface};
use stdClass;

use function strlen;

beforeEach(function (): void {
    $this->mockAssertionRepository = test()->createMock(AssertionRepositoryInterface::class);

    $this->service = new AssertionService(
        $this->mockAssertionRepository,
        Language::English,
    );

    $this->store = new Store(
        'store-123',
        'Test Store',
        new DateTimeImmutable,
        new DateTimeImmutable,
    );

    $this->tupleKey = new AssertionTupleKey(
        'user:anne',
        'reader',
        'document:budget',
    );

    $this->assertion = new Assertion(
        $this->tupleKey,
        true,
    );

    $this->assertions = new Assertions([$this->assertion]);
});

describe('AssertionService', function (): void {
    it('implements AssertionServiceInterface', function (): void {
        $this->mockAssertionRepository->expects($this->never())->method($this->anything());

        expect($this->service)->toBeInstanceOf(AssertionServiceInterface::class);
    });

    describe('validateAssertions', function (): void {
        it('validates successful with valid assertions', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $result = $this->service->validateAssertions($this->assertions, 'model-123');

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeTrue();
        });

        it('fails validation for empty assertions collection', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $emptyAssertions = new Assertions([]);

            $result = $this->service->validateAssertions($emptyAssertions, 'model-123');

            expect($result)->toBeInstanceOf(Failure::class);
        });

        it('validates tuple key components', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            // Create assertion with empty user
            $invalidTupleKey = new AssertionTupleKey('', 'reader', 'document:budget');
            $invalidAssertion = new Assertion($invalidTupleKey, true);
            $invalidAssertions = new Assertions([$invalidAssertion]);

            $result = $this->service->validateAssertions($invalidAssertions, 'model-123');

            expect($result)->toBeInstanceOf(Failure::class);
        });
    });

    describe('readAssertions', function (): void {
        it('delegates to repository for reading assertions', function (): void {
            $this->mockAssertionRepository
                ->expects(test()->once())
                ->method('read')
                ->with('model-123')
                ->willReturn(new Success($this->assertions));

            $result = $this->service->readAssertions('model-123');

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBe($this->assertions);
        });

        it('handles repository failure', function (): void {
            $repositoryFailure = new Failure(new Exception('Repository error'));
            $this->mockAssertionRepository
                ->expects(test()->once())
                ->method('read')
                ->willReturn($repositoryFailure);

            $result = $this->service->readAssertions('model-123');

            expect($result)->toBeInstanceOf(Failure::class);
        });
    });

    describe('writeAssertions', function (): void {
        it('validates before writing assertions', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $emptyAssertions = new Assertions([]);

            $result = $this->service->writeAssertions('model-123', $emptyAssertions);

            expect($result)->toBeInstanceOf(Failure::class);
        });

        it('delegates to repository after successful validation', function (): void {
            $this->mockAssertionRepository
                ->expects(test()->once())
                ->method('write')
                ->with('model-123', $this->assertions)
                ->willReturn(new Success(true));

            $result = $this->service->writeAssertions('model-123', $this->assertions);

            expect($result)->toBeInstanceOf(Success::class);
        });
    });

    describe('executeAssertions', function (): void {
        beforeEach(function (): void {
            $this->authorizationService = test()->createMock(AuthorizationServiceInterface::class);

            $this->executor = new AssertionService(
                assertionRepository: $this->mockAssertionRepository,
                language: Language::English,
                authorizationService: $this->authorizationService,
                storeId: 'store-123',
            );

            $this->manyAssertions = static fn (int $count): Assertions => new Assertions(array_map(
                static fn (int $index): Assertion => new Assertion(
                    new AssertionTupleKey('user:user-' . $index, 'reader', 'document:budget'),
                    true,
                ),
                range(0, $count - 1),
            ));

            $this->allowEverything = static function (
                string $store,
                string $model,
                BatchCheckItemsInterface $checks,
            ): Success {
                $results = [];

                foreach ($checks as $check) {
                    $results[$check->getCorrelationId()] = new BatchCheckSingleResult(allowed: true);
                }

                return new Success(new BatchCheckResponse($results));
            };

            $this->correlationIdsOf = static function (BatchCheckItemsInterface $checks): array {
                $ids = [];

                foreach ($checks as $check) {
                    $ids[] = $check->getCorrelationId();
                }

                return $ids;
            };
        });

        it('fails for an empty collection without checking', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $this->authorizationService->expects($this->never())->method('batchCheck');

            $error = $this->executor->executeAssertions('model-123', new Assertions([]))->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::ASSERTIONS_EMPTY_COLLECTION));
        });

        it('fails without an authorization service', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());
            $this->authorizationService->expects($this->never())->method($this->anything());

            $service = new AssertionService(
                assertionRepository: $this->mockAssertionRepository,
                storeId: 'store-123',
            );

            $error = $service->executeAssertions('model-123', $this->assertions)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Configuration);
            expect($error->getMessage())->toBe(trans(Messages::SERVICE_AUTHORIZATION_NOT_AVAILABLE));
        });

        it('fails without a store ID without checking', function (?string $storeId): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $this->authorizationService->expects($this->never())->method('batchCheck');

            $service = new AssertionService(
                assertionRepository: $this->mockAssertionRepository,
                authorizationService: $this->authorizationService,
                storeId: $storeId,
            );

            $error = $service->executeAssertions('model-123', $this->assertions)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
        })->with([
            'null' => [null],
            'empty string' => [''],
        ]);

        it('reports each assertion with what the server answered', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $first = new Assertion(new AssertionTupleKey('user:anne', 'reader', 'document:budget'), true);
            $second = new Assertion(new AssertionTupleKey('user:bob', 'reader', 'document:budget'), true);
            $third = new Assertion(new AssertionTupleKey('user:carol', 'approver', 'document:budget'), true);

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturn(new Success(new BatchCheckResponse([
                    'assertion_0' => new BatchCheckSingleResult(allowed: true),
                    'assertion_1' => new BatchCheckSingleResult(allowed: false),
                    'assertion_2' => new BatchCheckSingleResult(
                        error: new CheckError(message: 'relation not found', inputError: 'validation_error'),
                    ),
                ])));

            $result = $this->executor->executeAssertions('model-123', new Assertions([$first, $second, $third]));

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBe([
                'total' => 3,
                'passed' => 1,
                'failed' => 2,
                'success_rate' => 33.33,
                'results' => [
                    'assertion_0' => [
                        'assertion' => $first,
                        'expected' => true,
                        'actual' => true,
                        'passed' => true,
                        'error' => null,
                    ],
                    'assertion_1' => [
                        'assertion' => $second,
                        'expected' => true,
                        'actual' => false,
                        'passed' => false,
                        'error' => null,
                    ],
                    'assertion_2' => [
                        'assertion' => $third,
                        'expected' => true,
                        'actual' => null,
                        'passed' => false,
                        'error' => 'relation not found',
                    ],
                ],
            ]);
        });

        it('passes an assertion that expects false and gets false', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $assertion = new Assertion(new AssertionTupleKey('user:bob', 'reader', 'document:budget'), false);

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturn(new Success(new BatchCheckResponse([
                    'assertion_0' => new BatchCheckSingleResult(allowed: false),
                ])));

            $statistics = $this->executor->executeAssertions('model-123', new Assertions([$assertion]))->unwrap();

            expect($statistics['passed'])->toBe(1);
            expect($statistics['failed'])->toBe(0);
            expect($statistics['success_rate'])->toBe(100.0);
            expect($statistics['results']['assertion_0']['expected'])->toBeFalse();
            expect($statistics['results']['assertion_0']['actual'])->toBeFalse();
            expect($statistics['results']['assertion_0']['passed'])->toBeTrue();
        });

        it('sends the store, the model and one item per assertion', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $assertions = ($this->manyAssertions)(3);
            $sent = null;

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->with('store-123', 'model-123', $this->anything())
                ->willReturnCallback(function (
                    string $store,
                    string $model,
                    BatchCheckItemsInterface $checks,
                ) use (&$sent): Success {
                    $sent = $checks;

                    return ($this->allowEverything)($store, $model, $checks);
                });

            $this->executor->executeAssertions('model-123', $assertions);

            expect(($this->correlationIdsOf)($sent))->toBe(['assertion_0', 'assertion_1', 'assertion_2']);

            foreach ($sent as $index => $check) {
                $expected = $assertions->get($index)->getTupleKey();

                expect($check->getTupleKey()->getUser())->toBe($expected->getUser());
                expect($check->getTupleKey()->getRelation())->toBe($expected->getRelation());
                expect($check->getTupleKey()->getObject())->toBe($expected->getObject());
                expect($check->getContext())->toBeNull();
                expect($check->getContextualTuples())->toBeNull();
            }
        });

        it("sends an assertion's context and contextual tuples", function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $contextualTuples = new TupleKeys([new TupleKey('user:anne', 'editor', 'document:budget')]);
            $assertion = new Assertion(
                new AssertionTupleKey('user:anne', 'reader', 'document:budget'),
                true,
                $contextualTuples,
                ['region' => 'eu'],
            );
            $sent = null;

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturnCallback(function (
                    string $store,
                    string $model,
                    BatchCheckItemsInterface $checks,
                ) use (&$sent): Success {
                    $sent = $checks;

                    return ($this->allowEverything)($store, $model, $checks);
                });

            $this->executor->executeAssertions('model-123', new Assertions([$assertion]));

            $check = $sent->first();

            expect($check->getContext())->toBeObject();
            expect($check->getContext()->region)->toBe('eu');
            expect($check->getContextualTuples())->toBe($contextualTuples);
        });

        it('sends 50 assertions in one request', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturnCallback(function (
                    string $store,
                    string $model,
                    BatchCheckItemsInterface $checks,
                ): Success {
                    expect($checks->count())->toBe(50);

                    return ($this->allowEverything)($store, $model, $checks);
                });

            $statistics = $this->executor->executeAssertions('model-123', ($this->manyAssertions)(50))->unwrap();

            expect($statistics['total'])->toBe(50);
            expect($statistics['passed'])->toBe(50);
        });

        it('sends 51 assertions as 50 and 1', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $batches = [];

            $this->authorizationService
                ->expects($this->exactly(2))
                ->method('batchCheck')
                ->willReturnCallback(function (
                    string $store,
                    string $model,
                    BatchCheckItemsInterface $checks,
                ) use (&$batches): Success {
                    $batches[] = ($this->correlationIdsOf)($checks);

                    return ($this->allowEverything)($store, $model, $checks);
                });

            $statistics = $this->executor->executeAssertions('model-123', ($this->manyAssertions)(51))->unwrap();

            expect($batches)->toHaveCount(2);
            expect($batches[0])->toHaveCount(50);
            expect($batches[0][0])->toBe('assertion_0');
            expect($batches[0][49])->toBe('assertion_49');
            expect($batches[1])->toBe(['assertion_50']);
            expect($statistics['total'])->toBe(51);
            expect($statistics['passed'])->toBe(51);
            expect($statistics['results'])->toHaveCount(51);
        });

        it('returns a failed batch as it is and stops', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $failure = new Failure(new Exception('Batch check failed'));
            $calls = 0;

            $this->authorizationService
                ->expects($this->exactly(2))
                ->method('batchCheck')
                ->willReturnCallback(function (
                    string $store,
                    string $model,
                    BatchCheckItemsInterface $checks,
                ) use (&$calls, $failure): Failure | Success {
                    ++$calls;

                    return 1 === $calls ? ($this->allowEverything)($store, $model, $checks) : $failure;
                });

            $result = $this->executor->executeAssertions('model-123', ($this->manyAssertions)(101));

            expect($result)->toBe($failure);
        });

        it('fails when the authorization service returns something else', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturn(new Success('not a batch check response'));

            $error = $this->executor->executeAssertions('model-123', $this->assertions)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Serialization);
            expect($error->getMessage())->toBe(trans(Messages::RESPONSE_UNEXPECTED_TYPE));
        });

        it('reports a missing result as an error on that assertion', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturn(new Success(new BatchCheckResponse([
                    'assertion_1' => new BatchCheckSingleResult,
                ])));

            $statistics = $this->executor->executeAssertions('model-123', ($this->manyAssertions)(2))->unwrap();

            expect($statistics['passed'])->toBe(0);
            expect($statistics['failed'])->toBe(2);
            expect($statistics['success_rate'])->toBe(0.0);

            foreach (['assertion_0', 'assertion_1'] as $correlationId) {
                expect($statistics['results'][$correlationId]['actual'])->toBeNull();
                expect($statistics['results'][$correlationId]['passed'])->toBeFalse();
                expect($statistics['results'][$correlationId]['error'])
                    ->toBe(trans(Messages::ASSERTIONS_RESULT_MISSING));
            }
        });

        it('reports a server error without a message as JSON', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturn(new Success(new BatchCheckResponse([
                    'assertion_0' => new BatchCheckSingleResult(error: new CheckError(inputError: 'validation_error')),
                    'assertion_1' => new BatchCheckSingleResult(
                        error: new CheckError(message: '', internalError: 'internal_error'),
                    ),
                ])));

            $statistics = $this->executor->executeAssertions('model-123', ($this->manyAssertions)(2))->unwrap();

            expect($statistics['results']['assertion_0']['error'])->toBe('{"input_error":"validation_error"}');
            expect($statistics['results']['assertion_1']['error'])
                ->toBe('{"internal_error":"internal_error","message":""}');
            expect($statistics['results']['assertion_0']['passed'])->toBeFalse();
            expect($statistics['results']['assertion_1']['passed'])->toBeFalse();
        });

        it('cuts and escapes the text of a server error', function (CheckError $error, string $start): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturn(new Success(new BatchCheckResponse([
                    'assertion_0' => new BatchCheckSingleResult(error: $error),
                ])));

            $statistics = $this->executor->executeAssertions('model-123', ($this->manyAssertions)(1))->unwrap();
            $described = $statistics['results']['assertion_0']['error'];

            expect($described)->toStartWith($start);
            expect(strlen($described))->toBe(8_192);
            expect(preg_match('/[\x00-\x1F\x7F]/', $described))->toBe(0);
        })->with([
            'a message' => [
                new CheckError(message: "bad relation\nPASSED \e[32mall\e[0m " . str_repeat('x', 10_000)),
                'bad relation%0APASSED %1B[32mall%1B[0m xxx',
            ],
            'an error without a message, as JSON' => [
                new CheckError(inputError: "code\x7F" . str_repeat('x', 10_000)),
                '{"input_error":"code%7Fxxx',
            ],
        ]);

        it('leaves the message on the server error itself as the server sent it', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());
            $this->authorizationService->expects($this->never())->method($this->anything());

            $message = "bad relation\n\e[31m" . str_repeat('x', 10_000);
            $error = new CheckError(message: $message);

            expect($error->getMessage())->toBe($message);
            expect($error->jsonSerialize())->toBe(['message' => $message]);
        });

        it('reports a server error that holds nothing as an empty JSON object', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturn(new Success(new BatchCheckResponse([
                    'assertion_0' => new BatchCheckSingleResult(error: new CheckError),
                ])));

            $statistics = $this->executor->executeAssertions('model-123', ($this->manyAssertions)(1))->unwrap();

            expect($statistics['results']['assertion_0']['error'])->toBe('{}');
            expect($statistics['results']['assertion_0']['passed'])->toBeFalse();
        });

        it('runs the assertions stored for the model when given none', function (): void {
            $stored = ($this->manyAssertions)(3);

            $this->mockAssertionRepository
                ->expects($this->once())
                ->method('read')
                ->with('model-123')
                ->willReturn(new Success(new ReadAssertionsResponse($stored, 'model-123')));

            $this->authorizationService
                ->expects($this->once())
                ->method('batchCheck')
                ->willReturnCallback(function (
                    string $store,
                    string $model,
                    BatchCheckItemsInterface $checks,
                ): Success {
                    expect(($this->correlationIdsOf)($checks))->toBe(['assertion_0', 'assertion_1', 'assertion_2']);

                    return ($this->allowEverything)($store, $model, $checks);
                });

            $statistics = $this->executor->executeAssertions('model-123')->unwrap();

            expect($statistics['total'])->toBe(3);
            expect($statistics['passed'])->toBe(3);
            expect($statistics['results']['assertion_2']['assertion'])->toBe($stored->get(2));
        });

        it('returns a failed read of the stored assertions as it is', function (): void {
            $failure = new Failure(new Exception('Assertion read failed'));

            $this->mockAssertionRepository->expects($this->once())->method('read')->willReturn($failure);
            $this->authorizationService->expects($this->never())->method('batchCheck');

            $result = $this->executor->executeAssertions('model-123');

            expect($result)->toBe($failure);
        });

        it(
            'fails with a Serialization failure when the stored assertions come back as anything else',
            function (): void {
                $this->mockAssertionRepository
                    ->expects($this->once())
                    ->method('read')
                    ->willReturn(new Success($this->assertions));
                $this->authorizationService->expects($this->never())->method('batchCheck');

                $error = $this->executor->executeAssertions('model-123')->err();

                expect($error)->toBeInstanceOf(ClientException::class);
                expect($error->kind())->toBe(ClientError::Serialization);
                expect($error->getMessage())->toBe(trans(Messages::RESPONSE_UNEXPECTED_TYPE));
            },
        );

        it('fails with a failure that names the model when the model has no stored assertions', function (
            ?Assertions $stored,
        ): void {
            $this->mockAssertionRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(new Success(new ReadAssertionsResponse($stored, 'model-123')));
            $this->authorizationService->expects($this->never())->method('batchCheck');

            $error = $this->executor->executeAssertions('model-123')->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::ASSERTIONS_NONE_STORED, ['model_id' => 'model-123']));
        })->with([
            'an empty collection' => [new Assertions([])],
            'no collection' => [null],
        ]);

        it('reads nothing when it has no authorization service', function (): void {
            $this->authorizationService->expects($this->never())->method($this->anything());

            $this->mockAssertionRepository->expects($this->never())->method('read');

            $service = new AssertionService(
                assertionRepository: $this->mockAssertionRepository,
                storeId: 'store-123',
            );

            $error = $service->executeAssertions('model-123')->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Configuration);
            expect($error->getMessage())->toBe(trans(Messages::SERVICE_AUTHORIZATION_NOT_AVAILABLE));
        });

        it('reads nothing when it has no store ID', function (?string $storeId): void {
            $this->mockAssertionRepository->expects($this->never())->method('read');
            $this->authorizationService->expects($this->never())->method('batchCheck');

            $service = new AssertionService(
                assertionRepository: $this->mockAssertionRepository,
                authorizationService: $this->authorizationService,
                storeId: $storeId,
            );

            $error = $service->executeAssertions('model-123')->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
        })->with([
            'null' => [null],
            'empty string' => [''],
        ]);

        it('checks its configuration before the collection', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method($this->anything());
            $this->authorizationService->expects($this->never())->method($this->anything());

            $service = new AssertionService(
                assertionRepository: $this->mockAssertionRepository,
                storeId: 'store-123',
            );

            $error = $service->executeAssertions('model-123', new Assertions([]))->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Configuration);
            expect($error->getMessage())->toBe(trans(Messages::SERVICE_AUTHORIZATION_NOT_AVAILABLE));
        });
    });

    describe('clearAssertions', function (): void {
        it('clears assertions by writing empty collection', function (): void {
            $this->mockAssertionRepository
                ->expects(test()->once())
                ->method('write')
                ->with(
                    'model-123',
                    $this->callback(
                        fn ($assertions) => $assertions instanceof Assertions && 0 === $assertions->count(),
                    ),
                )
                ->willReturn(new Success(true));

            $result = $this->service->clearAssertions('model-123');

            expect($result)->toBeInstanceOf(Success::class);
        });
    });

    describe('getAssertionStatistics', function (): void {
        beforeEach(function (): void {
            $this->modelRepository = test()->createMock(ModelRepositoryInterface::class);

            $this->statistician = new AssertionService(
                assertionRepository: $this->mockAssertionRepository,
                language: Language::English,
                storeId: 'store-123',
                modelRepository: $this->modelRepository,
            );

            $this->assertionsOn = static fn (array $relationsAndObjects): Assertions => new Assertions(array_map(
                static fn (array $relationAndObject): Assertion => new Assertion(
                    new AssertionTupleKey('user:anne', $relationAndObject[0], $relationAndObject[1]),
                    true,
                ),
                $relationsAndObjects,
            ));

            $this->modelOf = static fn (array $types): AuthorizationModel => new AuthorizationModel(
                'model-123',
                SchemaVersion::V1_1,
                new TypeDefinitions(array_map(
                    static fn (string $type, array $relations): TypeDefinition => new TypeDefinition(
                        $type,
                        [] === $relations ? null : new TypeDefinitionRelations(array_fill_keys(
                            $relations,
                            new Userset(direct: new stdClass),
                        )),
                    ),
                    array_keys($types),
                    $types,
                )),
            );

            $this->modelRead = fn (array $types): Success => new Success(
                new GetAuthorizationModelResponse(($this->modelOf)($types)),
            );

            $this->readingAssertions = function (array $relationsAndObjects): void {
                $this->mockAssertionRepository
                    ->method('read')
                    ->with('model-123')
                    ->willReturn(new Success(new ReadAssertionsResponse(
                        ($this->assertionsOn)($relationsAndObjects),
                        'model-123',
                    )));
            };
        });

        it('lists the types and relations the assertions cover', function (): void {
            $this->modelRepository->expects($this->never())->method($this->anything());

            ($this->readingAssertions)([
                ['owner', 'document:budget'],
                ['viewer', 'document:budget'],
            ]);

            $result = $this->service->getAssertionStatistics($this->store, 'model-123');

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBe([
                'total_assertions' => 2,
                'store_id' => 'store-123',
                'model_id' => 'model-123',
                'last_updated' => null,
                'coverage_metrics' => [
                    'types_covered' => ['document'],
                    'relations_covered' => ['document#owner', 'document#viewer'],
                    'coverage_percentage' => null,
                ],
            ]);
        });

        it('lists each type and relation once, sorted', function (): void {
            $this->modelRepository->expects($this->never())->method($this->anything());

            ($this->readingAssertions)([
                ['viewer', 'folder:reports'],
                ['viewer', 'document:budget'],
                ['owner', 'document:budget'],
                ['viewer', 'document:roadmap'],
                ['viewer', 'folder:reports'],
                ['viewer', '2024:q1'],
            ]);

            $metrics = $this->service->getAssertionStatistics('store-123', 'model-123')->unwrap()['coverage_metrics'];

            expect($metrics['types_covered'])->toBe(['2024', 'document', 'folder']);
            expect($metrics['relations_covered'])
                ->toBe(['2024#viewer', 'document#owner', 'document#viewer', 'folder#viewer']);
        });

        it("reports the share of the model's relations that are covered", function (): void {
            ($this->readingAssertions)([
                ['owner', 'document:budget'],
                ['viewer', 'document:budget'],
            ]);

            $this->modelRepository
                ->expects($this->once())
                ->method('get')
                ->with('model-123')
                ->willReturn(($this->modelRead)([
                    'user' => [],
                    'document' => ['owner', 'editor', 'viewer'],
                    'folder' => ['viewer'],
                ]));

            $statistics = $this->statistician->getAssertionStatistics('store-123', 'model-123')->unwrap();

            expect($statistics['coverage_metrics']['coverage_percentage'])->toBe(50.0);
            expect($statistics['coverage_metrics']['relations_covered'])
                ->toBe(['document#owner', 'document#viewer']);
        });

        it('does not count a covered relation the model does not define', function (): void {
            ($this->readingAssertions)([
                ['owner', 'document:budget'],
                ['approver', 'document:budget'],
            ]);

            $this->modelRepository
                ->expects($this->once())
                ->method('get')
                ->willReturn(($this->modelRead)([
                    'document' => ['owner', 'editor', 'viewer'],
                    'folder' => ['viewer'],
                ]));

            $metrics = $this->statistician->getAssertionStatistics('store-123', 'model-123')
                ->unwrap()['coverage_metrics'];

            expect($metrics['relations_covered'])->toBe(['document#approver', 'document#owner']);
            expect($metrics['coverage_percentage'])->toBe(25.0);
        });

        it('reports 0.0 for a model that defines no relations', function (): void {
            ($this->readingAssertions)([['viewer', 'document:budget']]);

            $this->modelRepository
                ->expects($this->once())
                ->method('get')
                ->willReturn(($this->modelRead)(['user' => [], 'document' => []]));

            $metrics = $this->statistician->getAssertionStatistics('store-123', 'model-123')
                ->unwrap()['coverage_metrics'];

            expect($metrics['coverage_percentage'])->toBe(0.0);
        });

        it('treats an object without a colon as its own type', function (): void {
            $this->modelRepository->expects($this->never())->method($this->anything());

            ($this->readingAssertions)([['viewer', 'document']]);

            $metrics = $this->service->getAssertionStatistics('store-123', 'model-123')->unwrap()['coverage_metrics'];

            expect($metrics['types_covered'])->toBe(['document']);
            expect($metrics['relations_covered'])->toBe(['document#viewer']);
        });

        it('returns a failed model read as it is', function (): void {
            ($this->readingAssertions)([['viewer', 'document:budget']]);

            $failure = new Failure(new Exception('Model read failed'));

            $this->modelRepository->expects($this->once())->method('get')->willReturn($failure);

            $result = $this->statistician->getAssertionStatistics('store-123', 'model-123');

            expect($result)->toBe($failure);
        });

        it('fails for a store the service was not built for, reading nothing', function (): void {
            $this->mockAssertionRepository->expects($this->never())->method('read');
            $this->modelRepository->expects($this->never())->method('get');

            $error = $this->statistician->getAssertionStatistics('store-999', 'model-123')->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())
                ->toBe(trans(Messages::MODEL_STORE_MISMATCH, ['expected' => 'store-123', 'actual' => 'store-999']));
        });

        it('accepts the store as an object or as an ID', function (Store | string $store): void {
            ($this->readingAssertions)([['viewer', 'document:budget']]);

            $this->modelRepository
                ->expects($this->once())
                ->method('get')
                ->willReturn(($this->modelRead)(['document' => ['viewer']]));

            $statistics = $this->statistician->getAssertionStatistics($store, 'model-123')->unwrap();

            expect($statistics['store_id'])->toBe('store-123');
            expect($statistics['coverage_metrics']['coverage_percentage'])->toBe(100.0);
        })->with([
            'object' => fn (): Store => $this->store,
            'ID' => 'store-123',
        ]);

        it('counts a read that holds no assertions as none', function (): void {
            $this->mockAssertionRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(new Success(new ReadAssertionsResponse(null, 'model-123')));

            $this->modelRepository
                ->expects($this->once())
                ->method('get')
                ->willReturn(($this->modelRead)(['document' => ['owner', 'viewer']]));

            $statistics = $this->statistician->getAssertionStatistics('store-123', 'model-123')->unwrap();

            expect($statistics['total_assertions'])->toBe(0);
            expect($statistics['coverage_metrics'])->toBe([
                'types_covered' => [],
                'relations_covered' => [],
                'coverage_percentage' => 0.0,
            ]);
        });

        it('fails when the model read holds no model', function (): void {
            ($this->readingAssertions)([['viewer', 'document:budget']]);

            $this->modelRepository
                ->expects($this->once())
                ->method('get')
                ->willReturn(new Success(new GetAuthorizationModelResponse(null)));

            $error = $this->statistician->getAssertionStatistics('store-123', 'model-123')->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Serialization);
            expect($error->getMessage())->toBe(trans(Messages::RESPONSE_UNEXPECTED_TYPE));
        });

        it('fails when a repository returns something else', function (string $repository): void {
            $assertions = ($this->assertionsOn)([['viewer', 'document:budget']]);
            $model = ($this->modelOf)(['document' => ['viewer']]);

            $this->mockAssertionRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(new Success(
                    'assertions' === $repository ? $assertions : new ReadAssertionsResponse($assertions, 'model-123'),
                ));

            $this->modelRepository
                ->expects('model' === $repository ? $this->once() : $this->never())
                ->method('get')
                ->willReturn(new Success('model' === $repository ? $model : new GetAuthorizationModelResponse($model)));

            $error = $this->statistician->getAssertionStatistics('store-123', 'model-123')->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Serialization);
            expect($error->getMessage())->toBe(trans(Messages::RESPONSE_UNEXPECTED_TYPE));
        })->with([
            'the assertion repository' => ['assertions'],
            'the model repository' => ['model'],
        ]);

        it('handles repository failure when generating statistics', function (): void {
            $this->modelRepository->expects($this->never())->method($this->anything());

            $repositoryFailure = new Failure(new Exception('Repository error'));
            $this->mockAssertionRepository
                ->expects(test()->once())
                ->method('read')
                ->willReturn($repositoryFailure);

            $result = $this->service->getAssertionStatistics($this->store, 'model-123');

            expect($result)->toBe($repositoryFailure);
        });
    });
});
