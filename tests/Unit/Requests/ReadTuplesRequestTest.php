<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Exceptions\ClientException;
use OpenFGA\Messages;
use OpenFGA\Models\Enums\Consistency;
use OpenFGA\Models\{RelationshipCondition, TupleKey};
use OpenFGA\Network\RequestMethod;
use OpenFGA\Requests\{ReadTuplesRequest, ReadTuplesRequestInterface};
use Psr\Http\Message\{StreamFactoryInterface, StreamInterface};

describe('ReadTuplesRequest', function (): void {
    beforeEach(function (): void {
        $this->stream = $this->createStub(StreamInterface::class);
        $this->streamFactory = $this->createStub(StreamFactoryInterface::class);
        $this->streamFactory->method('createStream')->willReturn($this->stream);
    });

    test('implements ReadTuplesRequestInterface', function (): void {
        $tupleKey = new TupleKey('user:anne', 'reader', 'document:123');
        $request = new ReadTuplesRequest('store', $tupleKey);
        expect($request)->toBeInstanceOf(ReadTuplesRequestInterface::class);
    });

    test('constructs with required parameters', function (): void {
        $tupleKey = new TupleKey('user:bob', 'editor', 'folder:reports');

        $request = new ReadTuplesRequest(
            store: 'test-store-id',
            tupleKey: $tupleKey,
        );

        expect($request->getStore())->toBe('test-store-id');
        expect($request->getTupleKey())->toBe($tupleKey);
        expect($request->getContinuationToken())->toBeNull();
        expect($request->getPageSize())->toBeNull();
        expect($request->getConsistency())->toBeNull();
    });

    test('constructs with all parameters', function (): void {
        $tupleKey = new TupleKey('user:charlie', 'owner', 'project:alpha');

        $request = new ReadTuplesRequest(
            store: 'prod-store',
            tupleKey: $tupleKey,
            continuationToken: 'next-page-abc123',
            pageSize: 50,
            consistency: Consistency::MINIMIZE_LATENCY,
        );

        expect($request->getStore())->toBe('prod-store');
        expect($request->getTupleKey())->toBe($tupleKey);
        expect($request->getContinuationToken())->toBe('next-page-abc123');
        expect($request->getPageSize())->toBe(50);
        expect($request->getConsistency())->toBe(Consistency::MINIMIZE_LATENCY);
    });

    test('getRequest returns RequestContext with minimal body', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');

        $request = new ReadTuplesRequest(
            store: 'test-store',
            tupleKey: $tupleKey,
        );

        $context = $request->getRequest($this->streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/test-store/read');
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

        expect($capturedBody)->toHaveKeys(['tuple_key']);
        expect($capturedBody['tuple_key'])->toBe([
            'user' => 'user:test',
            'relation' => 'viewer',
            'object' => 'doc:1',
        ]);
    });

    test('getRequest returns RequestContext with full body', function (): void {
        $tupleKey = new TupleKey('user:alice', 'admin', 'system:core');

        $request = new ReadTuplesRequest(
            store: 'main-store',
            tupleKey: $tupleKey,
            continuationToken: 'token-xyz',
            pageSize: 25,
            consistency: Consistency::HIGHER_CONSISTENCY,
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

        expect($capturedBody)->toHaveKeys(['tuple_key', 'consistency', 'page_size', 'continuation_token']);
        expect($capturedBody['tuple_key'])->toBe([
            'user' => 'user:alice',
            'relation' => 'admin',
            'object' => 'system:core',
        ]);
        expect($capturedBody['consistency'])->toBe('HIGHER_CONSISTENCY');
        expect($capturedBody['page_size'])->toBe(25);
        expect($capturedBody['continuation_token'])->toBe('token-xyz');
    });

    test('throws exception for invalid pageSize zero', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');

        new ReadTuplesRequest(
            store: 'store',
            tupleKey: $tupleKey,
            pageSize: 0,
        );
    })->throws(
        ClientException::class,
        trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'ReadTuplesRequest']),
    );

    test('throws exception for invalid pageSize negative', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');

        new ReadTuplesRequest(
            store: 'store',
            tupleKey: $tupleKey,
            pageSize: -10,
        );
    })->throws(
        ClientException::class,
        trans(Messages::REQUEST_PAGE_SIZE_INVALID, ['className' => 'ReadTuplesRequest']),
    );

    test('throws exception for empty continuationToken', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');

        new ReadTuplesRequest(
            store: 'store',
            tupleKey: $tupleKey,
            continuationToken: '',
        );
    })->throws(ClientException::class, trans(Messages::REQUEST_CONTINUATION_TOKEN_EMPTY));

    test('a tuple key filter is sent without its condition', function (): void {
        $condition = new RelationshipCondition('in_department');

        $tupleKey = new TupleKey(
            user: 'user:diana',
            relation: 'can_approve',
            object: 'purchase_order:12345',
            condition: $condition,
        );

        $request = new ReadTuplesRequest(
            store: 'enterprise-store',
            tupleKey: $tupleKey,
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

        expect($capturedBody['tuple_key'])->toBe([
            'user' => 'user:diana',
            'relation' => 'can_approve',
            'object' => 'purchase_order:12345',
        ]);
    });

    test('handles wildcard in tuple key', function (): void {
        $tupleKey = new TupleKey('user:*', 'viewer', 'document:public');

        $request = new ReadTuplesRequest(
            store: 'public-store',
            tupleKey: $tupleKey,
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

        expect($capturedBody['tuple_key']['user'])->toBe('user:*');
    });

    test('throws when store is empty', function (): void {
        new ReadTuplesRequest(store: '', tupleKey: new TupleKey('user:test', 'reader', 'doc:1'));
    })->throws(ClientException::class);

    test('a request given only a store sends an empty object', function (): void {
        $request = new ReadTuplesRequest(store: 'test-store', tupleKey: new TupleKey('', '', ''));

        expect((string) $request->getRequest(new Psr17Factory)->getBody())->toBe('{}');
    });
});
