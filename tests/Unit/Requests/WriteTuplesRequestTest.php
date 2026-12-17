<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Messages;
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes};
use OpenFGA\Models\{RelationshipCondition, TupleKey};
use OpenFGA\Network\RequestMethod;
use OpenFGA\Requests\{WriteTuplesRequest, WriteTuplesRequestInterface};
use Psr\Http\Message\{StreamFactoryInterface, StreamInterface};

use function OpenFGA\trans;

describe('WriteTuplesRequest', function (): void {
    beforeEach(function (): void {
        $this->stream = $this->createStub(StreamInterface::class);
        $this->streamFactory = $this->createStub(StreamFactoryInterface::class);
        $this->streamFactory->method('createStream')->willReturn($this->stream);
    });

    test('implements WriteTuplesRequestInterface', function (): void {
        $request = new WriteTuplesRequest('store', 'model');
        expect($request)->toBeInstanceOf(WriteTuplesRequestInterface::class);
    });

    test('constructs with required parameters only', function (): void {
        $request = new WriteTuplesRequest(
            store: 'test-store-id',
            model: 'model-id-123',
        );

        expect($request->getStore())->toBe('test-store-id');
        expect($request->getModel())->toBe('model-id-123');
        expect($request->getWrites())->toBeNull();
        expect($request->getDeletes())->toBeNull();
    });

    test('clamps maxParallelRequests to 1 through 20', function (int $given, int $expected): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: null,
            transactional: false,
            maxParallelRequests: $given,
        );

        expect($request->getMaxParallelRequests())->toBe($expected);
    })->with([
        'above the cap' => [25, 20],
        'at the cap' => [20, 20],
        'below one' => [0, 1],
    ]);

    test('constructs with writes only', function (): void {
        $writes = new TupleKeys(
            new TupleKey('user:anne', 'viewer', 'document:budget.pdf'),
            new TupleKey('user:bob', 'editor', 'document:budget.pdf'),
        );

        $request = new WriteTuplesRequest(
            store: 'test-store',
            model: 'model-xyz',
            writes: $writes,
        );

        expect($request->getStore())->toBe('test-store');
        expect($request->getModel())->toBe('model-xyz');
        expect($request->getWrites())->toBe($writes);
        expect($request->getDeletes())->toBeNull();
    });

    test('constructs with deletes only', function (): void {
        $deletes = new TupleKeys(
            new TupleKey('user:charlie', 'viewer', 'document:old.pdf'),
        );

        $request = new WriteTuplesRequest(
            store: 'test-store',
            model: 'model-abc',
            deletes: $deletes,
        );

        expect($request->getStore())->toBe('test-store');
        expect($request->getModel())->toBe('model-abc');
        expect($request->getWrites())->toBeNull();
        expect($request->getDeletes())->toBe($deletes);
    });

    test('constructs with both writes and deletes', function (): void {
        $writes = new TupleKeys(
            new TupleKey('user:diana', 'admin', 'system:core'),
            new TupleKey('user:edward', 'viewer', 'document:new.pdf'),
        );

        $deletes = new TupleKeys(
            new TupleKey('user:frank', 'editor', 'document:deprecated.pdf'),
            new TupleKey('user:grace', 'viewer', 'folder:archive'),
        );

        $request = new WriteTuplesRequest(
            store: 'prod-store',
            model: 'prod-model',
            writes: $writes,
            deletes: $deletes,
        );

        expect($request->getStore())->toBe('prod-store');
        expect($request->getModel())->toBe('prod-model');
        expect($request->getWrites())->toBe($writes);
        expect($request->getDeletes())->toBe($deletes);
    });

    test('getRequest returns RequestContext with model only', function (): void {
        $request = new WriteTuplesRequest(
            store: 'test-store',
            model: 'model-123',
        );

        $context = $request->getRequest($this->streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/test-store/write');
        expect($context->getBody())->toBe($this->stream);
        expect($context->useApiUrl())->toBeTrue();

        $capturedBody = null;
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with($this->callback(function ($body) use (&$capturedBody) {
                $capturedBody = json_decode($body, true);

                return true;
            }))
            ->willReturn($this->stream);

        $request->getRequest($streamFactory);

        expect($capturedBody)->toHaveKeys(['authorization_model_id']);
        expect($capturedBody)->not->toHaveKeys(['writes', 'deletes']);
        expect($capturedBody['authorization_model_id'])->toBe('model-123');
    });

    test('getRequest returns RequestContext with writes', function (): void {
        $writes = new TupleKeys(
            new TupleKey('user:test', 'reader', 'doc:1'),
            new TupleKey('user:test2', 'writer', 'doc:2'),
        );

        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            writes: $writes,
        );

        $capturedBody = null;
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with($this->callback(function ($body) use (&$capturedBody) {
                $capturedBody = json_decode($body, true);

                return true;
            }))
            ->willReturn($this->stream);

        $request->getRequest($streamFactory);

        expect($capturedBody)->toHaveKeys(['authorization_model_id', 'writes']);
        expect($capturedBody)->not->toHaveKey('deletes');
        expect($capturedBody['writes']['tuple_keys'])->toHaveCount(2);
        expect($capturedBody['writes']['tuple_keys'][0])->toBe([
            'user' => 'user:test',
            'relation' => 'reader',
            'object' => 'doc:1',
        ]);
        expect($capturedBody['writes']['tuple_keys'][1])->toBe([
            'user' => 'user:test2',
            'relation' => 'writer',
            'object' => 'doc:2',
        ]);
    });

    test('getRequest returns RequestContext with deletes', function (): void {
        $deletes = new TupleKeys(
            new TupleKey('user:remove', 'viewer', 'doc:old'),
        );

        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            deletes: $deletes,
        );

        $capturedBody = null;
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with($this->callback(function ($body) use (&$capturedBody) {
                $capturedBody = json_decode($body, true);

                return true;
            }))
            ->willReturn($this->stream);

        $request->getRequest($streamFactory);

        expect($capturedBody)->toHaveKeys(['authorization_model_id', 'deletes']);
        expect($capturedBody)->not->toHaveKey('writes');
        expect($capturedBody['deletes'])->toHaveCount(1);
        expect($capturedBody['deletes']['tuple_keys'][0])->toBe([
            'user' => 'user:remove',
            'relation' => 'viewer',
            'object' => 'doc:old',
        ]);
    });

    test('getRequest returns RequestContext with both writes and deletes', function (): void {
        $writes = new TupleKeys(
            new TupleKey('user:add', 'editor', 'doc:new'),
        );

        $deletes = new TupleKeys(
            new TupleKey('user:remove', 'editor', 'doc:old'),
        );

        $request = new WriteTuplesRequest(
            store: 'store',
            model: 'model',
            writes: $writes,
            deletes: $deletes,
        );

        $capturedBody = null;
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with($this->callback(function ($body) use (&$capturedBody) {
                $capturedBody = json_decode($body, true);

                return true;
            }))
            ->willReturn($this->stream);

        $request->getRequest($streamFactory);

        expect($capturedBody)->toHaveKeys(['authorization_model_id', 'writes', 'deletes']);
        expect($capturedBody['writes'])->toHaveCount(1);
        expect($capturedBody['deletes'])->toHaveCount(1);
    });

    test('handles empty TupleKeys collections', function (): void {
        $writes = new TupleKeys;
        $deletes = new TupleKeys;

        $request = new WriteTuplesRequest(
            store: 'store',
            model: 'model',
            writes: $writes,
            deletes: $deletes,
        );

        $capturedBody = null;
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with($this->callback(function ($body) use (&$capturedBody) {
                $capturedBody = json_decode($body, true);

                return true;
            }))
            ->willReturn($this->stream);

        $request->getRequest($streamFactory);

        expect($capturedBody['writes']['tuple_keys'])->toBe([]);
        expect($capturedBody['deletes']['tuple_keys'])->toBe([]);
    });

    test('handles tuple keys with conditions', function (): void {
        $condition = new RelationshipCondition('amount_under_limit');

        $writes = new TupleKeys(
            new TupleKey(
                user: 'user:helen',
                relation: 'can_approve',
                object: 'expense:12345',
                condition: $condition,
            ),
        );

        $request = new WriteTuplesRequest(
            store: 'finance-store',
            model: 'finance-model',
            writes: $writes,
        );

        $capturedBody = null;
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with($this->callback(function ($body) use (&$capturedBody) {
                $capturedBody = json_decode($body, true);

                return true;
            }))
            ->willReturn($this->stream);

        $request->getRequest($streamFactory);

        expect($capturedBody['writes']['tuple_keys'][0])->toBe([
            'user' => 'user:helen',
            'relation' => 'can_approve',
            'object' => 'expense:12345',
            'condition' => ['name' => 'amount_under_limit'],
        ]);
    });

    test('deletes are sent without their condition and writes with it', function (): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            writes: new TupleKeys([
                new TupleKey('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', [
                    'allowed' => ['us'],
                ])),
            ]),
            deletes: new TupleKeys([
                new TupleKey('user:bob', 'viewer', 'document:1', new RelationshipCondition('in_region')),
            ]),
        );

        $capturedBody = null;
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $streamFactory->expects($this->once())
            ->method('createStream')
            ->with($this->callback(function ($body) use (&$capturedBody) {
                $capturedBody = json_decode($body, true);

                return true;
            }))
            ->willReturn($this->stream);

        $request->getRequest($streamFactory);

        expect($capturedBody['writes']['tuple_keys'][0]['condition'])
            ->toBe(['name' => 'in_region', 'context' => ['allowed' => ['us']]]);
        expect($capturedBody['deletes']['tuple_keys'])->toBe([
            ['user' => 'user:bob', 'relation' => 'viewer', 'object' => 'document:1'],
        ]);
    });

    test('handles UUID format IDs', function (): void {
        $storeId = '550e8400-e29b-41d4-a716-446655440000';
        $modelId = '660e8400-e29b-41d4-a716-446655440001';

        $request = new WriteTuplesRequest(
            store: $storeId,
            model: $modelId,
        );

        $context = $request->getRequest($this->streamFactory);

        expect($context->getUrl())->toBe("/stores/{$storeId}/write");
    });

    test('limits maxRetries to 0 through 10', function (int $requested, int $expected): void {
        $request = new WriteTuplesRequest(store: 'store-id', model: 'model-id', maxRetries: $requested);

        expect($request->getMaxRetries())->toBe($expected);
    })->with([[50, 10], [-1, 0], [3, 3]]);

    test('limits retryDelaySeconds to 0 through 30', function (float $requested, float $expected): void {
        $request = new WriteTuplesRequest(store: 'store-id', model: 'model-id', retryDelaySeconds: $requested);

        expect($request->getRetryDelaySeconds())->toBe($expected);
    })->with([[120.0, 30.0], [-1.0, 0.0], [2.5, 2.5], [NAN, 0.0]]);

    test('chunks keep the limited retry settings', function (): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            writes: new TupleKeys(
                new TupleKey('user:anne', 'viewer', 'document:1'),
                new TupleKey('user:bob', 'viewer', 'document:2'),
            ),
            maxRetries: 50,
            retryDelaySeconds: 120.0,
        );

        $chunks = $request->chunk(1);

        expect($chunks)->toHaveCount(2);

        foreach ($chunks as $chunk) {
            expect($chunk->getMaxRetries())->toBe(10);
            expect($chunk->getRetryDelaySeconds())->toBe(30.0);
        }
    });

    test('throws when store is empty', function (): void {
        new WriteTuplesRequest(
            store: '',
            model: 'model-id',
        );
    })->throws(ClientException::class);

    test('write tuples request omits the model when it is null, in every chunk', function (): void {
        $writes = new TupleKeys(array_map(
            static fn (int $i): TupleKey => new TupleKey("user:user{$i}", 'reader', 'document:budget-2024'),
            range(1, 250),
        ));

        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: null,
            writes: $writes,
            transactional: false,
            maxTuplesPerChunk: 100,
        );

        $chunks = $request->chunk(100);

        expect($request->getModel())->toBeNull();
        expect($chunks)->toHaveCount(3);

        foreach ($chunks as $chunk) {
            $body = json_decode((string) $chunk->getRequest(new Psr17Factory)->getBody(), true);

            expect($chunk->getModel())->toBeNull();
            expect($body)->not->toHaveKey('authorization_model_id');
            expect($body)->toHaveKey('writes');
        }
    });

    test('write tuples request still refuses an empty model', function (): void {
        expect(fn () => new WriteTuplesRequest(store: 'store-id', model: ''))
            ->toThrow(function (ClientException $exception): void {
                expect($exception->kind())->toBe(ClientError::Validation);
                expect($exception->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
            });
    });

    test('write tuples request sends on_duplicate only when ignoring duplicates', function (?OnDuplicateWrites $option, bool $sent): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:budget-2024')]),
            onDuplicateWrites: $option,
        );

        $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), true);
        $keys = [['user' => 'user:anne', 'relation' => 'reader', 'object' => 'document:budget-2024']];

        expect($request->getOnDuplicateWrites())->toBe($option);
        expect($body['writes'])->toBe(
            $sent ? ['tuple_keys' => $keys, 'on_duplicate' => 'ignore'] : ['tuple_keys' => $keys],
        );
    })->with([
        'ignore' => [OnDuplicateWrites::IGNORE, true],
        'error' => [OnDuplicateWrites::ERROR, false],
        'null' => [null, false],
    ]);

    test('write tuples request sends on_missing only when ignoring missing deletes', function (?OnMissingDeletes $option, bool $sent): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            deletes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:budget-2024')]),
            onMissingDeletes: $option,
        );

        $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), true);
        $keys = [['user' => 'user:anne', 'relation' => 'reader', 'object' => 'document:budget-2024']];

        expect($request->getOnMissingDeletes())->toBe($option);
        expect($body['deletes'])->toBe(
            $sent ? ['tuple_keys' => $keys, 'on_missing' => 'ignore'] : ['tuple_keys' => $keys],
        );
    })->with([
        'ignore' => [OnMissingDeletes::IGNORE, true],
        'error' => [OnMissingDeletes::ERROR, false],
        'null' => [null, false],
    ]);

    test('every chunk carries the conflict options', function (): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            writes: new TupleKeys(array_map(
                static fn (int $i): TupleKey => new TupleKey("user:user{$i}", 'reader', 'document:budget-2024'),
                range(1, 250),
            )),
            transactional: false,
            onDuplicateWrites: OnDuplicateWrites::IGNORE,
            onMissingDeletes: OnMissingDeletes::IGNORE,
        );

        $chunks = $request->chunk(100);

        expect($chunks)->toHaveCount(3);

        foreach ($chunks as $chunk) {
            $body = json_decode((string) $chunk->getRequest(new Psr17Factory)->getBody(), true);

            expect($chunk->getOnDuplicateWrites())->toBe(OnDuplicateWrites::IGNORE);
            expect($chunk->getOnMissingDeletes())->toBe(OnMissingDeletes::IGNORE);
            expect($body['writes']['on_duplicate'])->toBe('ignore');
        }
    });

    test('a transactional write retries refused responses and its chunks do not', function (): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            writes: new TupleKeys([
                new TupleKey('user:anne', 'reader', 'document:budget-2024'),
                new TupleKey('user:bob', 'reader', 'document:budget-2024'),
            ]),
        );

        expect($request->getRequest(new Psr17Factory)->retriesResponses())->toBeTrue();

        $chunks = $request->chunk(1);

        expect($chunks)->toHaveCount(2);

        foreach ($chunks as $chunk) {
            expect($chunk->getRequest(new Psr17Factory)->retriesResponses())->toBeFalse();
        }
    });

    test('a non-transactional write does not retry refused responses', function (): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:budget-2024')]),
            transactional: false,
        );

        expect($request->getRequest(new Psr17Factory)->retriesResponses())->toBeFalse();
    });

    test('a conflict option with nothing to apply to adds no object', function (): void {
        $request = new WriteTuplesRequest(
            store: 'store-id',
            model: 'model-id',
            writes: new TupleKeys([new TupleKey('user:anne', 'reader', 'document:budget-2024')]),
            onMissingDeletes: OnMissingDeletes::IGNORE,
        );

        $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), true);

        expect($body)->not->toHaveKey('deletes');
        expect($body['writes'])->not->toHaveKey('on_duplicate');
    });
});
