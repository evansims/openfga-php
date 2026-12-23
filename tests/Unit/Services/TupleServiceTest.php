<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use DateTimeImmutable;
use OpenFGA\Exceptions\{ClientError, ClientException, NetworkException};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\{AuthorizationModel, AuthorizationModelInterface, Store, StoreInterface, Tuple, TupleKey};
use OpenFGA\Models\Collections\{TupleChanges, Tuples};
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface, TypeDefinitions};
use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes, SchemaVersion};
use OpenFGA\Network\ContinuationTokens;
use OpenFGA\Repositories\TupleRepositoryInterface;
use OpenFGA\Responses\{ListTupleChangesResponse, ReadTuplesResponse, WriteTuplesResponse};
use OpenFGA\Results\{Failure, Success};
use OpenFGA\Services\{TupleService, TupleServiceInterface};
use RuntimeException;

use function count;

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

    $this->page = static fn (TupleKey ...$keys): Success => new Success(new ReadTuplesResponse(
        tuples: new Tuples(array_map(
            static fn (TupleKey $key): Tuple => new Tuple($key, new DateTimeImmutable),
            $keys,
        )),
        continuationToken: null,
    ));

    $this->written = new Success(new WriteTuplesResponse(
        transactional: true,
        totalOperations: 1,
        totalChunks: 1,
        successfulChunks: 1,
        failedChunks: 0,
    ));

    $this->isStore = static fn (mixed $store): bool => $store instanceof StoreInterface
        && 'store-123' === $store->getId();

    $this->isModel = static fn (mixed $model): bool => $model instanceof AuthorizationModelInterface
        && 'model-123' === $model->getId();

    $this->emptyIdModel = new AuthorizationModel('', SchemaVersion::V1_1, new TypeDefinitions([]));
});

describe('TupleService', function (): void {
    it('implements TupleServiceInterface', function (): void {
        $this->mockTupleRepository->expects($this->never())->method($this->anything());

        expect($this->service)->toBeInstanceOf(TupleServiceInterface::class);
    });

    describe('exists', function (): void {
        it('answers true when the read returns the tuple', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback(static fn (TupleKey $filter): bool => 'user:anne' === $filter->getUser()
                        && 'reader' === $filter->getRelation()
                        && 'document:budget-2024' === $filter->getObject()),
                    null,
                    1,
                )
                ->willReturn(($this->page)($this->tupleKey));

            $result = $this->service->exists($this->store, 'user:anne', 'reader', 'document:budget-2024');

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeTrue();
        });

        it('answers false when the read returns no tuple', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(($this->page)());

            $result = $this->service->exists('store-123', 'user:anne', 'reader', 'document:budget-2024');

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeFalse();
        });

        it('answers false when the read returns a different tuple', function (
            string $user,
            string $relation,
            string $object,
        ): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(($this->page)($this->tupleKey));

            $result = $this->service->exists($this->store, $user, $relation, $object);

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeFalse();
        })->with([
            'user' => ['user:bob', 'reader', 'document:budget-2024'],
            'relation' => ['user:anne', 'owner', 'document:budget-2024'],
            'object' => ['user:anne', 'reader', 'document:'],
        ]);

        it('matches a userset and a wildcard user exactly', function (string $user): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->with(
                    $this->anything(),
                    $this->callback(static fn (TupleKey $filter): bool => $user === $filter->getUser()),
                    null,
                    1,
                )
                ->willReturn(($this->page)(new TupleKey($user, 'reader', 'document:budget-2024')));

            expect($this->service->exists($this->store, $user, 'reader', 'document:budget-2024')->unwrap())
                ->toBeTrue();
        })->with([
            'userset' => ['organization:acme#member'],
            'wildcard' => ['user:*'],
        ]);

        it('returns the repository failure as it is', function (): void {
            $failure = new Failure(new RuntimeException('read failed'));

            $this->mockTupleRepository->expects($this->once())->method('read')->willReturn($failure);

            expect($this->service->exists($this->store, 'user:anne', 'reader', 'document:budget-2024'))
                ->toBe($failure);
        });

        it('fails when the repository returns something else', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(new Success('not a read response'));

            $error = $this->service->exists($this->store, 'user:anne', 'reader', 'document:budget-2024')->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Serialization);
            expect($error->getMessage())->toBe(trans(Messages::RESPONSE_UNEXPECTED_TYPE));
        });

        it('rejects a blank user, relation or object without reading', function (
            string $user,
            string $relation,
            string $object,
            Messages $message,
        ): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $error = $this->service->exists($this->store, $user, $relation, $object)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans($message));
        })->with([
            'user' => ['', 'reader', 'document:budget-2024', Messages::REQUEST_USER_EMPTY],
            'relation' => ['user:anne', '', 'document:budget-2024', Messages::REQUEST_RELATION_EMPTY],
            'object' => ['user:anne', 'reader', '', Messages::REQUEST_OBJECT_EMPTY],
        ]);
    });

    describe('write', function (): void {
        it('writes one tuple against the model', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('write')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback($this->isModel),
                    $this->callback(static fn (TupleKeysInterface $tuples): bool => 1 === $tuples->count()
                        && 'user:anne' === $tuples->first()?->getUser()
                        && 'reader' === $tuples->first()?->getRelation()
                        && 'document:budget-2024' === $tuples->first()?->getObject()),
                    true,
                )
                ->willReturn($this->written);

            $result = $this->service->write(
                $this->store,
                'user:anne',
                'reader',
                'document:budget-2024',
                model: $this->model,
            );

            expect($result)->toBe($this->written);
        });

        it('takes the model and the store as objects or as IDs', function (bool $asObjects): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('write')
                ->with($this->callback($this->isStore), $this->callback($this->isModel), $this->anything(), true)
                ->willReturn($this->written);

            $result = $this->service->write(
                $asObjects ? $this->store : 'store-123',
                'user:anne',
                'reader',
                'document:budget-2024',
                model: $asObjects ? $this->model : 'model-123',
            );

            expect($result)->toBe($this->written);
        })->with([
            'objects' => [true],
            'IDs' => [false],
        ]);

        it('tuple service write with no model reaches the repository with a null model', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('write')
                ->with($this->callback($this->isStore), $this->isNull(), $this->anything(), true)
                ->willReturn($this->written);

            $result = $this->service->write(
                store: 'store-123',
                user: 'user:anne',
                relation: 'reader',
                object: 'document:budget-2024',
            );

            expect($result)->toBe($this->written);
        });

        it('fails with an empty model and sends nothing', function (bool $asObject): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $model = $asObject ? $this->emptyIdModel : '';
            $error = $this->service->write($this->store, 'user:anne', 'reader', 'document:budget-2024', $model)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
        })->with([
            'empty string' => [false],
            'model with an empty ID' => [true],
        ]);

        it('rejects a blank user, relation or object without writing', function (
            string $user,
            string $relation,
            string $object,
            Messages $message,
        ): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $error = $this->service->write($this->store, $user, $relation, $object, $this->model)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans($message));
        })->with([
            'user' => ['', 'reader', 'document:budget-2024', Messages::REQUEST_USER_EMPTY],
            'relation' => ['user:anne', '', 'document:budget-2024', Messages::REQUEST_RELATION_EMPTY],
            'object' => ['user:anne', 'reader', '', Messages::REQUEST_OBJECT_EMPTY],
        ]);

        it('returns the repository failure as it is', function (): void {
            $failure = new Failure(new RuntimeException('write failed'));

            $this->mockTupleRepository->expects($this->once())->method('write')->willReturn($failure);

            expect($this->service->write($this->store, 'user:anne', 'reader', 'document:budget-2024', $this->model))
                ->toBe($failure);
        });
    });

    describe('delete', function (): void {
        it('deletes one tuple against the model', function (): void {
            $this->mockTupleRepository->expects($this->never())->method('read');
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('delete')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback($this->isModel),
                    $this->callback(static fn (TupleKeysInterface $tuples): bool => 1 === $tuples->count()
                        && 'user:anne' === $tuples->first()?->getUser()
                        && 'reader' === $tuples->first()?->getRelation()
                        && 'document:budget-2024' === $tuples->first()?->getObject()),
                    true,
                )
                ->willReturn($this->written);

            $result = $this->service->delete(
                'store-123',
                'user:anne',
                'reader',
                'document:budget-2024',
                model: 'model-123',
            );

            expect($result)->toBe($this->written);
        });

        it('deletes with no model by passing a null model to the repository', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('delete')
                ->with($this->callback($this->isStore), $this->isNull(), $this->anything(), true)
                ->willReturn($this->written);

            $result = $this->service->delete('store-123', 'user:anne', 'reader', 'document:budget-2024');

            expect($result)->toBe($this->written);
        });

        it('fails with an empty model and sends nothing', function (bool $asObject): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $error = $this->service->delete(
                $this->store,
                'user:anne',
                'reader',
                'document:budget-2024',
                confirmExists: true,
                model: $asObject ? $this->emptyIdModel : '',
            )->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
        })->with([
            'empty string' => [false],
            'model with an empty ID' => [true],
        ]);

        it('rejects a blank user, relation or object without deleting', function (
            string $user,
            string $relation,
            string $object,
            Messages $message,
        ): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $error = $this->service->delete($this->store, $user, $relation, $object, true, $this->model)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans($message));
        })->with([
            'user' => ['', 'reader', 'document:budget-2024', Messages::REQUEST_USER_EMPTY],
            'relation' => ['user:anne', '', 'document:budget-2024', Messages::REQUEST_RELATION_EMPTY],
            'object' => ['user:anne', 'reader', '', Messages::REQUEST_OBJECT_EMPTY],
        ]);

        it('with confirmExists deletes a tuple that exists', function (): void {
            $calls = [];

            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturnCallback(function () use (&$calls): Success {
                    $calls[] = 'read';

                    return ($this->page)($this->tupleKey);
                });
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('delete')
                ->willReturnCallback(function () use (&$calls): Success {
                    $calls[] = 'delete';

                    return $this->written;
                });

            $result = $this->service->delete(
                $this->store,
                'user:anne',
                'reader',
                'document:budget-2024',
                confirmExists: true,
                model: $this->model,
            );

            expect($result)->toBe($this->written);
            expect($calls)->toBe(['read', 'delete']);
        });

        it('with confirmExists fails for a missing tuple and deletes nothing', function (): void {
            $this->mockTupleRepository->expects($this->once())->method('read')->willReturn(($this->page)());
            $this->mockTupleRepository->expects($this->never())->method('delete');

            $error = $this->service->delete(
                $this->store,
                'user:anne',
                'reader',
                'document:budget-2024',
                confirmExists: true,
                model: $this->model,
            )->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::TUPLE_NOT_FOUND, [
                'user' => 'user:anne',
                'relation' => 'reader',
                'object' => 'document:budget-2024',
            ]));
        });

        it('with confirmExists returns a failed read and deletes nothing', function (): void {
            $failure = new Failure(new RuntimeException('read failed'));

            $this->mockTupleRepository->expects($this->once())->method('read')->willReturn($failure);
            $this->mockTupleRepository->expects($this->never())->method('delete');

            $result = $this->service->delete(
                $this->store,
                'user:anne',
                'reader',
                'document:budget-2024',
                confirmExists: true,
                model: $this->model,
            );

            expect($result)->toBe($failure);
        });
    });

    describe('deleteBatch', function (): void {
        it('deletes the collection against the model', function (): void {
            $this->mockTupleRepository->expects($this->never())->method('read');
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('delete')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback($this->isModel),
                    $this->identicalTo($this->tupleKeys),
                    true,
                )
                ->willReturn($this->written);

            $result = $this->service->deleteBatch($this->store, $this->tupleKeys, model: $this->model);

            expect($result)->toBe($this->written);
        });

        it('passes transactional false through', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('delete')
                ->with($this->anything(), $this->anything(), $this->identicalTo($this->tupleKeys), false)
                ->willReturn($this->written);

            $result = $this->service->deleteBatch(
                'store-123',
                $this->tupleKeys,
                transactional: false,
                model: 'model-123',
            );

            expect($result)->toBe($this->written);
        });

        it('rejects more than 100 tuples in a transaction before reading or deleting', function (): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $tuples = new TupleKeys(array_map(
                static fn (int $i): TupleKey => new TupleKey("user:user{$i}", 'reader', 'document:budget-2024'),
                range(1, 101),
            ));

            $error = $this->service->deleteBatch(
                $this->store,
                $tuples,
                transactional: true,
                confirmExists: true,
                model: $this->model,
            )->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::REQUEST_TRANSACTIONAL_LIMIT_EXCEEDED, ['count' => 101]));
        });

        it('deletes the collection with no model by passing a null model to the repository', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('delete')
                ->with($this->callback($this->isStore), $this->isNull(), $this->identicalTo($this->tupleKeys), true)
                ->willReturn($this->written);

            $result = $this->service->deleteBatch($this->store, $this->tupleKeys);

            expect($result)->toBe($this->written);
        });

        it('fails with an empty model and sends nothing', function (bool $asObject): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $error = $this->service->deleteBatch(
                $this->store,
                $this->tupleKeys,
                confirmExists: true,
                model: $asObject ? $this->emptyIdModel : '',
            )->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
        })->with([
            'empty string' => [false],
            'model with an empty ID' => [true],
        ]);

        it('with confirmExists stops at the first missing tuple and deletes nothing', function (): void {
            $anne = new TupleKey('user:anne', 'reader', 'document:budget-2024');
            $bob = new TupleKey('user:bob', 'reader', 'document:budget-2024');
            $carol = new TupleKey('user:carol', 'reader', 'document:budget-2024');

            $this->mockTupleRepository
                ->expects($this->exactly(2))
                ->method('read')
                ->willReturnOnConsecutiveCalls(($this->page)($anne), ($this->page)());
            $this->mockTupleRepository->expects($this->never())->method('delete');

            $error = $this->service->deleteBatch(
                $this->store,
                new TupleKeys([$anne, $bob, $carol]),
                confirmExists: true,
                model: $this->model,
            )->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::TUPLE_NOT_FOUND, [
                'user' => 'user:bob',
                'relation' => 'reader',
                'object' => 'document:budget-2024',
            ]));
        });

        it('with confirmExists returns a failed read and deletes nothing', function (): void {
            $failure = new Failure(new RuntimeException('read failed'));

            $this->mockTupleRepository->expects($this->once())->method('read')->willReturn($failure);
            $this->mockTupleRepository->expects($this->never())->method('delete');

            $result = $this->service->deleteBatch(
                $this->store,
                $this->tupleKeys,
                confirmExists: true,
                model: $this->model,
            );

            expect($result)->toBe($failure);
        });
    });

    describe('getStatistics', function (): void {
        beforeEach(function (): void {
            $this->statisticsPage = static fn (?string $token, TupleKey ...$keys): Success => new Success(
                new ReadTuplesResponse(
                    tuples: new Tuples(array_map(
                        static fn (TupleKey $key): Tuple => new Tuple($key, new DateTimeImmutable),
                        $keys,
                    )),
                    continuationToken: $token,
                ),
            );

            $this->readers = static fn (int $count): array => array_map(
                static fn (int $i): TupleKey => new TupleKey("user:user{$i}", 'reader', "document:doc{$i}"),
                range(1, $count),
            );
        });

        it('counts an empty store as complete', function (?string $lastToken): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback(static fn (TupleKey $filter): bool => '' === $filter->getUser()
                        && '' === $filter->getRelation()
                        && '' === $filter->getObject()),
                    null,
                    100,
                )
                ->willReturn(($this->statisticsPage)($lastToken));

            expect($this->service->getStatistics('store-123')->unwrap())->toBe([
                'total_tuples' => 0,
                'types' => [],
                'relations' => [],
                'users' => [],
                'complete' => true,
            ]);
        })->with([
            'no continuation token' => [null],
            'an empty continuation token' => [''],
        ]);

        it('counts tuples by object type, relation and user type', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(($this->statisticsPage)(
                    null,
                    new TupleKey('user:anne', 'owner', 'document:budget-2024'),
                    new TupleKey('user:anne', 'reader', 'document:budget-2024'),
                    new TupleKey('organization:acme#member', 'reader', 'document:roadmap'),
                    new TupleKey('user:*', 'reader', 'folder:shared'),
                ));

            expect($this->service->getStatistics($this->store)->unwrap())->toBe([
                'total_tuples' => 4,
                'types' => ['document' => 3, 'folder' => 1],
                'relations' => ['document#owner' => 1, 'document#reader' => 2, 'folder#reader' => 1],
                'users' => ['organization' => 1, 'user' => 3],
                'complete' => true,
            ]);
        });

        it('sorts every map by key', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(($this->statisticsPage)(
                    null,
                    new TupleKey('user:anne', 'viewer', 'report:q3'),
                    new TupleKey('team:design#member', 'editor', 'folder:assets'),
                    new TupleKey('group:finance#member', 'reader', 'document:budget-2024'),
                    new TupleKey('user:bob', 'admin', 'report:q4'),
                ));

            $statistics = $this->service->getStatistics($this->store)->unwrap();

            expect(array_keys($statistics['types']))->toBe(['document', 'folder', 'report']);
            expect(array_keys($statistics['relations']))
                ->toBe(['document#reader', 'folder#editor', 'report#admin', 'report#viewer']);
            expect(array_keys($statistics['users']))->toBe(['group', 'team', 'user']);
        });

        it('sorts all-digit type names as strings', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(($this->statisticsPage)(
                    null,
                    new TupleKey('10:anne', 'reader', '10:budget'),
                    new TupleKey('9:bob', 'reader', '9:roadmap'),
                    new TupleKey('zebra:carol', 'reader', 'zebra:notes'),
                    new TupleKey('apple:dan', 'reader', 'apple:plan'),
                ));

            $statistics = $this->service->getStatistics($this->store)->unwrap();

            expect(array_keys($statistics['types']))->toBe([10, 9, 'apple', 'zebra']);
            expect(array_keys($statistics['users']))->toBe([10, 9, 'apple', 'zebra']);
        });

        it('treats a string without a colon as its own type', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(($this->statisticsPage)(null, new TupleKey('anne', 'reader', 'budget')));

            expect($this->service->getStatistics($this->store)->unwrap())->toBe([
                'total_tuples' => 1,
                'types' => ['budget' => 1],
                'relations' => ['budget#reader' => 1],
                'users' => ['anne' => 1],
                'complete' => true,
            ]);
        });

        it('follows the continuation token across pages', function (): void {
            $reads = [];

            $this->mockTupleRepository
                ->expects($this->exactly(2))
                ->method('read')
                ->willReturnCallback(function (
                    StoreInterface $store,
                    TupleKey $filter,
                    ?string $token,
                    ?int $pageSize,
                ) use (&$reads): Success {
                    $reads[] = [$token, $pageSize];

                    return null === $token
                        ? ($this->statisticsPage)(
                            'token-1',
                            new TupleKey('user:anne', 'reader', 'document:budget-2024'),
                            new TupleKey('user:bob', 'reader', 'document:budget-2024'),
                        )
                        : ($this->statisticsPage)(null, new TupleKey('user:anne', 'owner', 'folder:finance'));
                });

            $statistics = $this->service->getStatistics($this->store)->unwrap();

            expect($reads)->toBe([[null, 100], ['token-1', 100]]);
            expect($statistics)->toBe([
                'total_tuples' => 3,
                'types' => ['document' => 2, 'folder' => 1],
                'relations' => ['document#reader' => 2, 'folder#owner' => 1],
                'users' => ['user' => 3],
                'complete' => true,
            ]);
        });

        it('asks only for what the cap leaves', function (): void {
            $reads = [];

            $this->mockTupleRepository
                ->expects($this->exactly(2))
                ->method('read')
                ->willReturnCallback(function (
                    StoreInterface $store,
                    TupleKey $filter,
                    ?string $token,
                    ?int $pageSize,
                ) use (&$reads): Success {
                    $reads[] = [$token, $pageSize];

                    return ($this->statisticsPage)('token-' . count($reads), ...($this->readers)($pageSize));
                });

            $statistics = $this->service->getStatistics($this->store, maxItems: 150)->unwrap();

            expect($reads)->toBe([[null, 100], ['token-1', 50]]);
            expect($statistics['total_tuples'])->toBe(150);
            expect($statistics['types'])->toBe(['document' => 150]);
            expect($statistics['complete'])->toBeFalse();
        });

        it('is complete when the cap and the end of the store coincide', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->with($this->anything(), $this->anything(), null, 5)
                ->willReturn(($this->statisticsPage)(null, ...($this->readers)(5)));

            $statistics = $this->service->getStatistics($this->store, maxItems: 5)->unwrap();

            expect($statistics['total_tuples'])->toBe(5);
            expect($statistics['complete'])->toBeTrue();
        });

        it('counts no more than the cap when the server returns more than it was asked for', function (
            ?string $token,
        ): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->with($this->anything(), $this->anything(), null, 2)
                ->willReturn(($this->statisticsPage)(
                    $token,
                    new TupleKey('user:anne', 'owner', 'document:budget-2024'),
                    new TupleKey('user:bob', 'reader', 'document:budget-2024'),
                    new TupleKey('team:design#member', 'editor', 'folder:assets'),
                ));

            expect($this->service->getStatistics($this->store, maxItems: 2)->unwrap())->toBe([
                'total_tuples' => 2,
                'types' => ['document' => 2],
                'relations' => ['document#owner' => 1, 'document#reader' => 1],
                'users' => ['user' => 2],
                'complete' => false,
            ]);
        })->with([
            'a continuation token' => ['token-1'],
            'an empty continuation token' => [''],
            'no continuation token' => [null],
        ]);

        it('counts every tuple of an oversized page without a cap', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->with($this->anything(), $this->anything(), null, 100)
                ->willReturn(($this->statisticsPage)(null, ...($this->readers)(120)));

            $statistics = $this->service->getStatistics($this->store)->unwrap();

            expect($statistics['total_tuples'])->toBe(120);
            expect($statistics['complete'])->toBeTrue();
        });

        it('fails an empty store ID and reads nothing, whatever the cap', function (?int $maxItems): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $error = $this->service->getStatistics('', $maxItems)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::REQUEST_STORE_ID_EMPTY));
        })->with([
            'no cap' => [null],
            'zero' => [0],
            'negative' => [-5],
        ]);

        it('reads nothing for a cap below one', function (int $maxItems): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            expect($this->service->getStatistics($this->store, $maxItems)->unwrap())->toBe([
                'total_tuples' => 0,
                'types' => [],
                'relations' => [],
                'users' => [],
                'complete' => false,
            ]);
        })->with([
            'zero' => [0],
            'negative' => [-1],
        ]);

        it('fails when the server repeats a continuation token', function (): void {
            $this->mockTupleRepository
                ->expects($this->exactly(2))
                ->method('read')
                ->willReturn(($this->statisticsPage)('token-1', $this->tupleKey));

            $error = $this->service->getStatistics($this->store)->err();
            $expected = ContinuationTokens::repeatedTokenException();

            expect($error)->toBeInstanceOf(NetworkException::class);
            expect($error->kind())->toBe($expected->kind());
            expect($error->getMessage())->toBe($expected->getMessage());
            expect($error->context())->toBe($expected->context());
        });

        it('fails at the 100th empty page in a row that carries a new token', function (): void {
            $page = 0;

            $this->mockTupleRepository
                ->expects($this->exactly(101))
                ->method('read')
                ->willReturnCallback(function () use (&$page): Success {
                    ++$page;

                    return 1 === $page
                        ? ($this->statisticsPage)('token-1', $this->tupleKey)
                        : ($this->statisticsPage)("token-{$page}");
                });

            $error = $this->service->getStatistics($this->store)->err();
            $expected = ContinuationTokens::withoutResultsException();

            expect($error)->toBeInstanceOf(NetworkException::class);
            expect($error->kind())->toBe($expected->kind());
            expect($error->getMessage())->toBe($expected->getMessage());
            expect($error->context())->toBe($expected->context());
        });

        it('returns the repository failure as it is', function (): void {
            $failure = new Failure(new RuntimeException('read failed'));

            $this->mockTupleRepository->expects($this->once())->method('read')->willReturn($failure);

            expect($this->service->getStatistics($this->store))->toBe($failure);
        });

        it('fails when the repository returns something else', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('read')
                ->willReturn(new Success('not a read response'));

            $error = $this->service->getStatistics($this->store)->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Serialization);
            expect($error->getMessage())->toBe(trans(Messages::RESPONSE_UNEXPECTED_TYPE));
        });
    });

    describe('writeBatch', function (): void {
        it('writes with no model by passing a null model to the repository', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('writeAndDelete')
                ->with($this->callback($this->isStore), $this->isNull(), $this->identicalTo($this->tupleKeys))
                ->willReturn($this->written);

            $result = $this->service->writeBatch($this->store, writes: $this->tupleKeys);

            expect($result)->toBe($this->written);
        });

        it('passes a model ID to the repository as a model', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('writeAndDelete')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback($this->isModel),
                    $this->identicalTo($this->tupleKeys),
                )
                ->willReturn($this->written);

            $result = $this->service->writeBatch('store-123', 'model-123', writes: $this->tupleKeys);

            expect($result)->toBe($this->written);
        });

        it('fails with an empty model and sends nothing', function (bool $asObject): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $error = $this->service->writeBatch(
                $this->store,
                $asObject ? $this->emptyIdModel : '',
                writes: $this->tupleKeys,
            )->err();

            expect($error)->toBeInstanceOf(ClientException::class);
            expect($error->kind())->toBe(ClientError::Validation);
            expect($error->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
        })->with([
            'empty string' => [false],
            'model with an empty ID' => [true],
        ]);

        it('handles empty batch', function (): void {
            $this->mockTupleRepository->expects($this->never())->method($this->anything());

            $emptyTupleKeys = new TupleKeys([]);

            $result = $this->service->writeBatch(
                $this->store,
                $this->model,
                $emptyTupleKeys,
                null,
            );

            expect($result)->toBeInstanceOf(Success::class);
        });

        it('sends a transactional batch that fits once duplicates are removed', function (): void {
            $keys = [];

            for ($i = 0; 99 > $i; $i++) {
                $keys[] = new TupleKey("user:user{$i}", 'reader', 'document:test');
            }
            $keys[] = $keys[0];
            $keys[] = $keys[1];
            $batch = new TupleKeys($keys);

            $this->mockTupleRepository
                ->expects($this->once())
                ->method('writeAndDelete')
                ->with($this->anything(), $this->anything(), $this->identicalTo($batch))
                ->willReturn($this->written);

            $result = $this->service->writeBatch($this->store, $this->model, $batch, null, true);

            expect($batch->count())->toBe(101);
            expect($result)->toBe($this->written);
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
    });

    describe('conflict options', function (): void {
        it('passes onDuplicateWrites from write() to the repository', function (?OnDuplicateWrites $option): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('write')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback($this->isModel),
                    $this->anything(),
                    true,
                    $this->anything(),
                    $this->identicalTo($option),
                )
                ->willReturn($this->written);

            $result = $this->service->write(
                'store-123',
                'user:anne',
                'reader',
                'document:budget-2024',
                'model-123',
                $option,
            );

            expect($result)->toBe($this->written);
        })->with([
            'ignore' => [OnDuplicateWrites::IGNORE],
            'error' => [OnDuplicateWrites::ERROR],
            'null' => [null],
        ]);

        it('passes onMissingDeletes from delete() to the repository', function (?OnMissingDeletes $option): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('delete')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback($this->isModel),
                    $this->anything(),
                    true,
                    $this->anything(),
                    $this->identicalTo($option),
                )
                ->willReturn($this->written);

            $result = $this->service->delete(
                'store-123',
                'user:anne',
                'reader',
                'document:budget-2024',
                false,
                'model-123',
                $option,
            );

            expect($result)->toBe($this->written);
        })->with([
            'ignore' => [OnMissingDeletes::IGNORE],
            'error' => [OnMissingDeletes::ERROR],
            'null' => [null],
        ]);

        it('passes onMissingDeletes from deleteBatch() to the repository', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('delete')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback($this->isModel),
                    $this->identicalTo($this->tupleKeys),
                    true,
                    $this->anything(),
                    OnMissingDeletes::IGNORE,
                )
                ->willReturn($this->written);

            $result = $this->service->deleteBatch(
                'store-123',
                $this->tupleKeys,
                model: 'model-123',
                onMissingDeletes: OnMissingDeletes::IGNORE,
            );

            expect($result)->toBe($this->written);
        });

        it('passes both options from writeBatch() to the repository', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('writeAndDelete')
                ->with(
                    $this->callback($this->isStore),
                    $this->callback($this->isModel),
                    $this->identicalTo($this->tupleKeys),
                    $this->identicalTo($this->tupleKeys),
                    true,
                    $this->anything(),
                    OnDuplicateWrites::IGNORE,
                    OnMissingDeletes::IGNORE,
                )
                ->willReturn($this->written);

            $result = $this->service->writeBatch(
                'store-123',
                'model-123',
                writes: $this->tupleKeys,
                deletes: $this->tupleKeys,
                onDuplicateWrites: OnDuplicateWrites::IGNORE,
                onMissingDeletes: OnMissingDeletes::IGNORE,
            );

            expect($result)->toBe($this->written);
        });

        it('passes no options from writeBatch() when none are given', function (): void {
            $this->mockTupleRepository
                ->expects($this->once())
                ->method('writeAndDelete')
                ->with(
                    $this->anything(),
                    $this->anything(),
                    $this->anything(),
                    $this->anything(),
                    $this->anything(),
                    $this->anything(),
                    $this->isNull(),
                    $this->isNull(),
                )
                ->willReturn($this->written);

            $this->service->writeBatch('store-123', writes: $this->tupleKeys);
        });
    });
});
