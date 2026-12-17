<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Messages;
use OpenFGA\Models\Collections\{TupleKeys, UserTypeFilters};
use OpenFGA\Models\Enums\Consistency;
use OpenFGA\Models\{TupleKey, UserTypeFilter};
use OpenFGA\Network\{RequestMethod};
use OpenFGA\Requests\{ListUsersRequest, ListUsersRequestInterface};
use Psr\Http\Message\{StreamFactoryInterface, StreamInterface};

use function OpenFGA\trans;

describe('ListUsersRequest', function (): void {
    beforeEach(function (): void {
        $this->stream = $this->createStub(StreamInterface::class);
        $this->streamFactory = $this->createStub(StreamFactoryInterface::class);
        $this->streamFactory->method('createStream')->willReturn($this->stream);
    });

    test('implements ListUsersRequestInterface', function (): void {
        $userFilters = new UserTypeFilters;
        $request = new ListUsersRequest('store', 'model', 'object', 'relation', $userFilters);
        expect($request)->toBeInstanceOf(ListUsersRequestInterface::class);
    });

    test('constructs with required parameters', function (): void {
        $userFilters = new UserTypeFilters(
            new UserTypeFilter('user'),
            new UserTypeFilter('group', 'members'),
        );

        $request = new ListUsersRequest(
            store: 'test-store',
            model: 'model-id-123',
            object: 'document:budget.pdf',
            relation: 'viewer',
            userFilters: $userFilters,
        );

        expect($request->getStore())->toBe('test-store');
        expect($request->getModel())->toBe('model-id-123');
        expect($request->getObject())->toBe('document:budget.pdf');
        expect($request->getRelation())->toBe('viewer');
        expect($request->getUserFilters())->toBe($userFilters);
        expect($request->getContext())->toBeNull();
        expect($request->getContextualTuples())->toBeNull();
        expect($request->getConsistency())->toBeNull();
    });

    test('constructs with all parameters', function (): void {
        $userFilters = new UserTypeFilters(new UserTypeFilter('user'));
        $context = (object) ['ip_address' => '192.168.1.1'];
        $contextualTuples = new TupleKeys(
            new TupleKey('user:anne', 'member', 'group:engineering'),
            new TupleKey('group:engineering', 'viewer', 'document:budget.pdf'),
        );

        $request = new ListUsersRequest(
            store: 'test-store',
            model: 'model-id',
            object: 'document:123',
            relation: 'editor',
            userFilters: $userFilters,
            context: $context,
            contextualTuples: $contextualTuples,
            consistency: Consistency::HIGHER_CONSISTENCY,
        );

        expect($request->getStore())->toBe('test-store');
        expect($request->getModel())->toBe('model-id');
        expect($request->getObject())->toBe('document:123');
        expect($request->getRelation())->toBe('editor');
        expect($request->getUserFilters())->toBe($userFilters);
        expect($request->getContext())->toBe($context);
        expect($request->getContextualTuples())->toBe($contextualTuples);
        expect($request->getConsistency())->toBe(Consistency::HIGHER_CONSISTENCY);
    });

    test('getRequest returns RequestContext with minimal body', function (): void {
        $userFilters = new UserTypeFilters(new UserTypeFilter('user'));

        $request = new ListUsersRequest(
            store: 'test-store',
            model: 'model-123',
            object: 'doc:1',
            relation: 'viewer',
            userFilters: $userFilters,
        );

        $context = $request->getRequest($this->streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/test-store/list-users');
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

        expect($capturedBody)->toHaveKeys(['authorization_model_id', 'object', 'relation', 'user_filters']);
        expect($capturedBody['authorization_model_id'])->toBe('model-123');
        expect($capturedBody['object'])->toBe(['type' => 'doc', 'id' => '1']);
        expect($capturedBody['relation'])->toBe('viewer');
        expect($capturedBody['user_filters'])->toBe([['type' => 'user']]);
    });

    test('getRequest returns RequestContext with full body', function (): void {
        $userFilters = new UserTypeFilters(
            new UserTypeFilter('user'),
            new UserTypeFilter('group', 'members'),
        );
        $context = (object) ['location' => 'US'];
        $contextualTuples = new TupleKeys(
            new TupleKey('user:bob', 'editor', 'document:123'),
        );

        $request = new ListUsersRequest(
            store: 'store-id',
            model: 'model-xyz',
            object: 'resource:456',
            relation: 'owner',
            userFilters: $userFilters,
            context: $context,
            contextualTuples: $contextualTuples,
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

        $context = $request->getRequest($streamFactory);

        expect($capturedBody)->toHaveKeys([
            'authorization_model_id',
            'object',
            'relation',
            'user_filters',
            'context',
            'contextual_tuples',
            'consistency',
        ]);
        expect($capturedBody['authorization_model_id'])->toBe('model-xyz');
        expect($capturedBody['object'])->toBe(['type' => 'resource', 'id' => '456']);
        expect($capturedBody['relation'])->toBe('owner');
        expect($capturedBody['user_filters'])->toBe([
            ['type' => 'user'],
            ['type' => 'group', 'relation' => 'members'],
        ]);
        expect($capturedBody['context'])->toBe(['location' => 'US']);
        expect($capturedBody['contextual_tuples'])->toBe([
            ['user' => 'user:bob', 'relation' => 'editor', 'object' => 'document:123'],
        ]);
        expect($capturedBody['consistency'])->toBe('HIGHER_CONSISTENCY');
    });

    test('handles empty user filters', function (): void {
        $userFilters = new UserTypeFilters;

        $request = new ListUsersRequest(
            store: 'store',
            model: 'model',
            object: 'object',
            relation: 'relation',
            userFilters: $userFilters,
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

        // Empty user_filters should be omitted from the request
        expect($capturedBody)->not->toHaveKey('user_filters');
    });

    test('handles complex context objects', function (): void {
        $userFilters = new UserTypeFilters(new UserTypeFilter('user'));
        $context = (object) [
            'nested' => (object) [
                'deep' => ['array' => true],
                'value' => 123,
            ],
            'list' => [1, 2, 3],
        ];

        $request = new ListUsersRequest(
            store: 'store',
            model: 'model',
            object: 'object',
            relation: 'relation',
            userFilters: $userFilters,
            context: $context,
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

        expect($capturedBody['context'])->toBe([
            'nested' => [
                'deep' => ['array' => true],
                'value' => 123,
            ],
            'list' => [1, 2, 3],
        ]);
    });

    test('throws when store is empty', function (): void {
        new ListUsersRequest(
            store: '',
            model: 'model',
            object: 'object',
            relation: 'relation',
            userFilters: new UserTypeFilters,
        );
    })->throws(ClientException::class);

    test('omits the model when it is null', function (): void {
        $request = new ListUsersRequest(
            store: 'store',
            model: null,
            object: 'document:1',
            relation: 'reader',
            userFilters: new UserTypeFilters([new UserTypeFilter('user')]),
        );
        $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), true);

        expect($request->getModel())->toBeNull();
        expect($body)->not->toHaveKey('authorization_model_id');
    });

    test('still refuses an empty model', function (): void {
        expect(
            fn () => new ListUsersRequest(
                store: 'store',
                model: '',
                object: 'document:1',
                relation: 'reader',
                userFilters: new UserTypeFilters,
            ),
        )
            ->toThrow(function (ClientException $exception): void {
                expect($exception->kind())->toBe(ClientError::Validation);
                expect($exception->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
            });
    });

    test('throws when object is empty', function (): void {
        new ListUsersRequest(
            store: 'store',
            model: 'model',
            object: '',
            relation: 'relation',
            userFilters: new UserTypeFilters,
        );
    })->throws(ClientException::class);

    test('throws when relation is empty', function (): void {
        new ListUsersRequest(
            store: 'store',
            model: 'model',
            object: 'object',
            relation: '',
            userFilters: new UserTypeFilters,
        );
    })->throws(ClientException::class);

    test('an empty context is sent as an empty object', function (): void {
        $request = new ListUsersRequest(
            store: 'test-store',
            model: 'model-id',
            object: 'document:1',
            relation: 'viewer',
            userFilters: new UserTypeFilters([new UserTypeFilter('user')]),
            context: (object) [],
        );

        expect((string) $request->getRequest(new Psr17Factory)->getBody())->toContain('"context":{}');
    });

    test('a keyed context is sent unchanged', function (): void {
        $request = new ListUsersRequest(
            store: 'test-store',
            model: 'model-id',
            object: 'document:1',
            relation: 'viewer',
            userFilters: new UserTypeFilters([new UserTypeFilter('user')]),
            context: (object) ['region' => 'us'],
        );

        expect((string) $request->getRequest(new Psr17Factory)->getBody())->toContain('"context":{"region":"us"}');
    });
});
