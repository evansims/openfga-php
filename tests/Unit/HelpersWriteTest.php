<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\{ClientInterface};
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes};
use OpenFGA\Responses\WriteTuplesResponse;
use OpenFGA\Results\{Failure, Success};
use RuntimeException;

use function OpenFGA\{context, delete, grant, revoke, tuple, tuples, write, writes};

describe('Helpers write and delete functions', function (): void {
    beforeEach(function (): void {
        $this->mockClient = test()->createMock(ClientInterface::class);
        $this->mockResponse = new WriteTuplesResponse;
    });

    test('write() with single tuple defaults to transactional', function (): void {
        $singleTuple = tuple('user:anne', 'reader', 'document:1');

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: $this->callback(
                    fn ($writes) => $writes instanceof TupleKeys
                    && 1 === $writes->count()
                    && 'user:anne' === $writes[0]->getUser(),
                ),
                deletes: null,
                transactional: true, // Should default to true
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        write($singleTuple, $this->mockClient, 'store-id', 'model-id');
    });

    test('write() with multiple tuples defaults to transactional', function (): void {
        $multipleTuples = tuples(
            tuple('user:anne', 'reader', 'document:1'),
            tuple('user:bob', 'editor', 'document:2'),
        );

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: $this->callback(
                    fn ($writes) => $writes instanceof TupleKeys
                    && 2 === $writes->count(),
                ),
                deletes: null,
                transactional: true, // Should default to true
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        write($multipleTuples, $this->mockClient, 'store-id', 'model-id');
    });

    test('write() can use non-transactional mode', function (): void {
        $tuples = tuples(tuple('user:anne', 'reader', 'document:1'));

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: $this->isInstanceOf(TupleKeys::class),
                deletes: null,
                transactional: false, // Explicitly set to false
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        write($tuples, $this->mockClient, 'store-id', 'model-id', transactional: false);
    });

    test('delete() with single tuple defaults to transactional', function (): void {
        $singleTuple = tuple('user:anne', 'reader', 'document:1');

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: null,
                deletes: $this->callback(
                    fn ($deletes) => $deletes instanceof TupleKeys
                    && 1 === $deletes->count()
                    && 'user:anne' === $deletes[0]->getUser(),
                ),
                transactional: true, // Should default to true
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        delete($singleTuple, $this->mockClient, 'store-id', 'model-id');
    });

    test('delete() can use non-transactional mode', function (): void {
        $tuples = tuples(tuple('user:anne', 'reader', 'document:1'));

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: null,
                deletes: $this->isInstanceOf(TupleKeys::class),
                transactional: false, // Explicitly set to false
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        delete($tuples, $this->mockClient, 'store-id', 'model-id', transactional: false);
    });

    test('grant() with single tuple calls write() correctly', function (): void {
        $singleTuple = tuple('user:anne', 'viewer', 'document:budget');

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: $this->callback(
                    fn ($writes) => $writes instanceof TupleKeys
                    && 1 === $writes->count()
                    && 'user:anne' === $writes[0]->getUser()
                    && 'viewer' === $writes[0]->getRelation()
                    && 'document:budget' === $writes[0]->getObject(),
                ),
                deletes: null,
                transactional: true,
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        grant($singleTuple, $this->mockClient, 'store-id', 'model-id');
    });

    test('grant() with multiple tuples and non-transactional mode', function (): void {
        $multipleTuples = tuples(
            tuple('user:anne', 'viewer', 'document:budget'),
            tuple('user:anne', 'editor', 'document:forecast'),
        );

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: $this->callback(
                    fn ($writes) => $writes instanceof TupleKeys
                    && 2 === $writes->count(),
                ),
                deletes: null,
                transactional: false,
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        grant($multipleTuples, $this->mockClient, 'store-id', 'model-id', transactional: false);
    });

    test('revoke() with single tuple calls delete() correctly', function (): void {
        $singleTuple = tuple('user:anne', 'editor', 'document:budget');

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: null,
                deletes: $this->callback(
                    fn ($deletes) => $deletes instanceof TupleKeys
                    && 1 === $deletes->count()
                    && 'user:anne' === $deletes[0]->getUser()
                    && 'editor' === $deletes[0]->getRelation()
                    && 'document:budget' === $deletes[0]->getObject(),
                ),
                transactional: true,
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        revoke($singleTuple, $this->mockClient, 'store-id', 'model-id');
    });

    test('revoke() with multiple tuples and non-transactional mode', function (): void {
        $multipleTuples = tuples(
            tuple('user:anne', 'viewer', 'document:budget'),
            tuple('user:anne', 'editor', 'document:forecast'),
        );

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                store: 'store-id',
                model: 'model-id',
                writes: null,
                deletes: $this->callback(
                    fn ($deletes) => $deletes instanceof TupleKeys
                    && 2 === $deletes->count(),
                ),
                transactional: false,
                maxParallelRequests: 1,
                maxTuplesPerChunk: 100,
                maxRetries: 0,
                retryDelaySeconds: 1.0,
                stopOnFirstError: false,
            )
            ->willReturn(new Success($this->mockResponse));

        revoke($multipleTuples, $this->mockClient, 'store-id', 'model-id', transactional: false);
    });

    test('write() and delete() throw the first chunk error when a non-transactional write partly failed', function (string $helper): void {
        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->willReturn(new Success(new WriteTuplesResponse(
                transactional: false,
                totalOperations: 2,
                totalChunks: 2,
                successfulChunks: 1,
                failedChunks: 1,
                errors: [new RuntimeException('chunk 2 failed')],
            )));

        expect(
            fn () => ('OpenFGA\\' . $helper)(
                tuple('user:anne', 'reader', 'document:1'),
                $this->mockClient,
                'store-id',
                'model-id',
                transactional: false,
            ),
        )->toThrow(RuntimeException::class, 'chunk 2 failed');
    })->with(['write', 'delete']);

    test('grant() and revoke() throw when writeTuples() returns a Failure', function (string $helper): void {
        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->willReturn(new Failure(new RuntimeException('rejected')));

        expect(
            fn () => ('OpenFGA\\' . $helper)(
                tuple('user:anne', 'reader', 'document:1'),
                $this->mockClient,
                'store-id',
                'model-id',
            ),
        )->toThrow(RuntimeException::class, 'rejected');
    })->with(['grant', 'revoke']);

    test('write inside a context without a model writes against the latest model', function (string $helper): void {
        $tuple = tuple('user:anne', 'reader', 'document:1');
        $isTheTuple = static fn (mixed $tuples): bool => $tuples instanceof TupleKeys
            && 1 === $tuples->count()
            && 'user:anne' === $tuples[0]->getUser();
        $isWrite = 'write' === $helper || 'grant' === $helper || 'writes' === $helper;

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                $this->equalTo('store-latest'),
                $this->isNull(),
                $isWrite ? $this->callback($isTheTuple) : $this->isNull(),
                $isWrite ? $this->isNull() : $this->callback($isTheTuple),
            )
            ->willReturn(new Success($this->mockResponse));

        $call = match ($helper) {
            'write' => static fn () => write($tuple),
            'delete' => static fn () => delete($tuple),
            'grant' => static fn () => grant($tuple),
            'revoke' => static fn () => revoke($tuple),
            'writes' => static fn () => writes(writes: tuples($tuple)),
        };

        context($call, client: $this->mockClient, store: 'store-latest');
    })->with(['write', 'delete', 'grant', 'revoke', 'writes']);

    test('write helpers pass the conflict options to writeTuples()', function (string $helper): void {
        $tuple = tuple('user:anne', 'reader', 'document:1');
        $duplicates = 'delete' === $helper || 'revoke' === $helper ? null : OnDuplicateWrites::IGNORE;
        $missing = 'write' === $helper || 'grant' === $helper ? null : OnMissingDeletes::IGNORE;

        $this->mockClient
            ->expects(test()->once())
            ->method('writeTuples')
            ->with(
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->anything(),
                $this->identicalTo($duplicates),
                $this->identicalTo($missing),
            )
            ->willReturn(new Success($this->mockResponse));

        match ($helper) {
            'write' => write($tuple, $this->mockClient, 'store-id', onDuplicateWrites: OnDuplicateWrites::IGNORE),
            'grant' => grant($tuple, $this->mockClient, 'store-id', onDuplicateWrites: OnDuplicateWrites::IGNORE),
            'delete' => delete($tuple, $this->mockClient, 'store-id', onMissingDeletes: OnMissingDeletes::IGNORE),
            'revoke' => revoke($tuple, $this->mockClient, 'store-id', onMissingDeletes: OnMissingDeletes::IGNORE),
            'writes' => writes(
                $this->mockClient,
                'store-id',
                writes: tuples($tuple),
                deletes: tuples(tuple('user:bob', 'reader', 'document:1')),
                onDuplicateWrites: OnDuplicateWrites::IGNORE,
                onMissingDeletes: OnMissingDeletes::IGNORE,
            ),
        };
    })->with(['write', 'grant', 'delete', 'revoke', 'writes']);
});
