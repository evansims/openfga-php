<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Closure;
use DateTimeImmutable;
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Language;
use OpenFGA\Models\{AuthorizationModel, Store, TupleKey};
use OpenFGA\Models\Collections\{TupleChanges, Tuples};
use OpenFGA\Models\Collections\{TupleKeys, TypeDefinitions};
use OpenFGA\Models\Enums\SchemaVersion;
use OpenFGA\Repositories\TupleRepositoryInterface;
use OpenFGA\Responses\{ListTupleChangesResponse, ReadTuplesResponse};
use OpenFGA\Results\{Failure, Success};
use OpenFGA\Services\{TupleService, TupleServiceInterface};

beforeEach(function (): void {
    $this->mockTupleRepository = test()->createMock(TupleRepositoryInterface::class);

    $this->service = new TupleService(
        $this->mockTupleRepository,
        Language::English,
    );

    $this->store = new Store(
        'store-123',
        'Test Store',
        new DateTimeImmutable,
        new DateTimeImmutable,
    );

    $this->model = new AuthorizationModel(
        'model-123',
        SchemaVersion::V1_1,
        new TypeDefinitions([]),
    );

    $this->tupleKey = new TupleKey('user:anne', 'reader', 'document:budget-2024');
    $this->tupleKeys = new TupleKeys([$this->tupleKey]);
});

describe('TupleService', function (): void {
    it('implements TupleServiceInterface', function (): void {
        expect($this->service)->toBeInstanceOf(TupleServiceInterface::class);
    });

    test('an unimplemented method fails and touches nothing', function (
        Closure $call,
        string $method,
        ?string $use,
    ): void {
        $this->mockTupleRepository->expects($this->never())->method($this->anything());

        $error = $call($this->service)->err();

        expect($error)->toBeInstanceOf(ClientException::class);
        expect($error->kind())->toBe(ClientError::NotImplemented);
        expect($error->context()['message'])->toContain($method);

        if (null !== $use) {
            expect($error->context()['message'])->toContain($use);
        }
    })->with([
        'write' => [
            fn ($s) => $s->write('store-1', 'user:anne', 'viewer', 'document:1'),
            'TupleService::write',
            'Client::writeTuples()',
        ],
        'delete' => [
            fn ($s) => $s->delete('store-1', 'user:anne', 'viewer', 'document:1'),
            'TupleService::delete',
            'Client::writeTuples()',
        ],
        'deleteBatch' => [
            fn ($s) => $s->deleteBatch('store-1', new TupleKeys),
            'TupleService::deleteBatch',
            'Client::writeTuples()',
        ],
        'exists' => [
            fn ($s) => $s->exists('store-1', 'user:anne', 'viewer', 'document:1'),
            'TupleService::exists',
            'Client::readTuples()',
        ],
        'getStatistics' => [
            fn ($s) => $s->getStatistics('store-1'),
            'TupleService::getStatistics',
            null,
        ],
    ]);

    test('blank arguments get the same answer', function (): void {
        $error = $this->service->write('', '', '', '')->err();

        expect($error)->toBeInstanceOf(ClientException::class);
        expect($error->kind())->toBe(ClientError::NotImplemented);
    });

    describe('write', function (): void {
        it('fails as not implemented with a blank user', function (): void {
            $result = $this->service->write(
                $this->store,
                '',
                'reader',
                'document:budget-2024',
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });

        it('fails as not implemented with a blank relation', function (): void {
            $result = $this->service->write(
                $this->store,
                'user:anne',
                '',
                'document:budget-2024',
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });

        it('fails as not implemented with a blank object', function (): void {
            $result = $this->service->write(
                $this->store,
                'user:anne',
                'reader',
                '',
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });

        it('fails as not implemented for a valid tuple', function (): void {
            $result = $this->service->write(
                $this->store,
                'user:anne',
                'reader',
                'document:budget-2024',
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });
    });

    describe('writeBatch', function (): void {
        it('handles empty batch', function (): void {
            $emptyTupleKeys = new TupleKeys([]);

            $result = $this->service->writeBatch(
                $this->store,
                $this->model,
                $emptyTupleKeys,
                null,
            );

            expect($result)->toBeInstanceOf(Success::class);
        });

        it('validates transactional limit', function (): void {
            // Create 101 tuple keys to exceed the limit
            $manyTupleKeys = [];

            for ($i = 0; 101 > $i; $i++) {
                $manyTupleKeys[] = new TupleKey("user:user{$i}", 'reader', 'document:test');
            }
            $largeBatch = new TupleKeys($manyTupleKeys);

            $result = $this->service->writeBatch(
                $this->store,
                $this->model,
                $largeBatch,
                null,
                true, // transactional
            );

            expect($result)->toBeInstanceOf(Failure::class);
        });

        it('allows large batch in non-transactional mode', function (): void {
            // Create 101 tuple keys
            $manyTupleKeys = [];

            for ($i = 0; 101 > $i; $i++) {
                $manyTupleKeys[] = new TupleKey("user:user{$i}", 'reader', 'document:test');
            }
            $largeBatch = new TupleKeys($manyTupleKeys);

            // Mock the repository to return success
            $this->mockTupleRepository
                ->expects(test()->once())
                ->method('writeAndDelete')
                ->willReturn(new Success(true));

            $result = $this->service->writeBatch(
                $this->store,
                $this->model,
                $largeBatch,
                null,
                false, // non-transactional
            );

            expect($result)->toBeInstanceOf(Success::class);
        });

        it('filters duplicate tuples when requested', function (): void {
            $duplicateTupleKeys = new TupleKeys([
                new TupleKey('user:anne', 'reader', 'document:test'),
                new TupleKey('user:anne', 'reader', 'document:test'), // Duplicate
                new TupleKey('user:bob', 'writer', 'document:test'),
            ]);

            // Mock the repository to return success
            $this->mockTupleRepository
                ->expects(test()->once())
                ->method('writeAndDelete')
                ->willReturn(new Success(true));

            $result = $this->service->writeBatch(
                $this->store,
                $this->model,
                $duplicateTupleKeys,
                null,
                true, // transactional
                1, // maxParallelRequests
                100, // maxTuplesPerChunk
                0, // maxRetries
                1.0, // retryDelaySeconds
                false, // stopOnFirstError
            );

            expect($result)->toBeInstanceOf(Success::class);
        });
    });

    describe('delete', function (): void {
        it('fails as not implemented with a blank user', function (): void {
            $result = $this->service->delete(
                $this->store,
                '',
                'reader',
                'document:budget-2024',
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });

        it('fails as not implemented with a blank relation', function (): void {
            $result = $this->service->delete(
                $this->store,
                'user:anne',
                '',
                'document:budget-2024',
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });

        it('fails as not implemented with a blank object', function (): void {
            $result = $this->service->delete(
                $this->store,
                'user:anne',
                'reader',
                '',
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });

        it('fails as not implemented for a valid tuple deletion', function (): void {
            $result = $this->service->delete(
                $this->store,
                'user:anne',
                'reader',
                'document:budget-2024',
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });
    });

    describe('deleteBatch', function (): void {
        it('fails as not implemented for an empty batch', function (): void {
            $emptyTupleKeys = new TupleKeys([]);

            $result = $this->service->deleteBatch(
                $this->store,
                $emptyTupleKeys,
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });

        it('fails as not implemented for a batch over the transactional limit', function (): void {
            $manyTupleKeys = [];

            for ($i = 0; 101 > $i; $i++) {
                $manyTupleKeys[] = new TupleKey("user:user{$i}", 'reader', 'document:test');
            }
            $largeBatch = new TupleKeys($manyTupleKeys);

            $result = $this->service->deleteBatch(
                $this->store,
                $largeBatch,
                true, // transactional
            );

            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });
    });

    describe('basic operations', function (): void {
        it('read returns success', function (): void {
            $this->mockTupleRepository
                ->expects(test()->once())
                ->method('read')
                ->willReturn(new Success(new ReadTuplesResponse(
                    tuples: new Tuples([]),
                    continuationToken: null,
                )));

            $result = $this->service->read($this->store);
            expect($result)->toBeInstanceOf(Success::class);
        });

        it('listChanges returns success', function (): void {
            $this->mockTupleRepository
                ->expects(test()->once())
                ->method('listChanges')
                ->willReturn(new Success(new ListTupleChangesResponse(
                    changes: new TupleChanges([]),
                    continuationToken: null,
                )));

            $result = $this->service->listChanges($this->store);
            expect($result)->toBeInstanceOf(Success::class);
        });

        it('exists fails as not implemented', function (): void {
            $result = $this->service->exists($this->store, 'user:anne', 'reader', 'document:test');
            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });

        it('getStatistics fails as not implemented', function (): void {
            $result = $this->service->getStatistics($this->store);
            expect($result)->toBeInstanceOf(Failure::class);
            expect($result->err()->kind())->toBe(ClientError::NotImplemented);
        });
    });
});
