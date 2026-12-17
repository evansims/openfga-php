<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use OpenFGA\Exceptions\ClientException;
use OpenFGA\Messages;
use OpenFGA\Network\RequestMethod;
use OpenFGA\Requests\ListAuthorizationModelsRequest;
use Psr\Http\Message\StreamFactoryInterface;

describe('ListAuthorizationModelsRequest', function (): void {
    test('can be instantiated with required parameters', function (): void {
        $request = new ListAuthorizationModelsRequest(store: 'test-store');

        expect($request)->toBeInstanceOf(ListAuthorizationModelsRequest::class);
        expect($request->getStore())->toBe('test-store');
        expect($request->getContinuationToken())->toBeNull();
        expect($request->getPageSize())->toBeNull();
    });

    test('can be instantiated with all parameters', function (): void {
        $request = new ListAuthorizationModelsRequest(
            store: 'test-store',
            continuationToken: 'next-page-token',
            pageSize: 50,
        );

        expect($request->getStore())->toBe('test-store');
        expect($request->getContinuationToken())->toBe('next-page-token');
        expect($request->getPageSize())->toBe(50);
    });

    test('generates correct request context without pagination', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);

        $request = new ListAuthorizationModelsRequest(store: 'my-store');
        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::GET);
        expect($context->getUrl())->toBe('/stores/my-store/authorization-models');
        expect($context->getBody())->toBeNull();
        expect($context->getHeaders())->toBe([]);
    });

    test('generates correct request context with continuation token', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);

        $request = new ListAuthorizationModelsRequest(
            store: 'my-store',
            continuationToken: 'token123',
        );
        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::GET);
        expect($context->getUrl())->toBe('/stores/my-store/authorization-models?continuation_token=token123');
    });

    test('generates correct request context with page size', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);

        $request = new ListAuthorizationModelsRequest(
            store: 'my-store',
            pageSize: 25,
        );
        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::GET);
        expect($context->getUrl())->toBe('/stores/my-store/authorization-models?page_size=25');
    });

    test('generates correct request context with all pagination parameters', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);

        $request = new ListAuthorizationModelsRequest(
            store: 'my-store',
            continuationToken: 'next-token',
            pageSize: 100,
        );
        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::GET);
        expect($context->getUrl())->toBe(
            '/stores/my-store/authorization-models?continuation_token=next-token&page_size=100',
        );
    });

    test('handles special characters in continuation token', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);

        $token = 'token with spaces & special=chars';
        $request = new ListAuthorizationModelsRequest(
            store: 'my-store',
            continuationToken: $token,
        );
        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::GET);
        expect($context->getUrl())->toBe(
            '/stores/my-store/authorization-models?continuation_token=' . urlencode($token),
        );
    });

    test('filters out null values from query parameters', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);

        $request = new ListAuthorizationModelsRequest(
            store: 'my-store',
            continuationToken: null,
            pageSize: null,
        );
        $context = $request->getRequest($streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::GET);
        expect($context->getUrl())->toBe('/stores/my-store/authorization-models');
    });

    test('throws when store ID is empty', function (): void {
        new ListAuthorizationModelsRequest(store: '');
    })->throws(ClientException::class);

    test('throws when continuation token is empty', function (): void {
        new ListAuthorizationModelsRequest(store: 'store-1', continuationToken: '');
    })->throws(ClientException::class, trans(Messages::REQUEST_CONTINUATION_TOKEN_EMPTY));
});
