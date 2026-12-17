<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Messages;
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\Enums\Consistency;
use OpenFGA\Models\{RelationshipCondition, TupleKey};
use OpenFGA\Network\RequestMethod;
use OpenFGA\Requests\{CheckRequest, CheckRequestInterface};
use Psr\Http\Message\{StreamFactoryInterface, StreamInterface};

use function OpenFGA\trans;

describe('CheckRequest', function (): void {
    beforeEach(function (): void {
        $this->stream = $this->createStub(StreamInterface::class);
        $this->streamFactory = $this->createStub(StreamFactoryInterface::class);
        $this->streamFactory->method('createStream')->willReturn($this->stream);
    });

    test('implements CheckRequestInterface', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');
        $request = new CheckRequest('store', 'model', $tupleKey);
        expect($request)->toBeInstanceOf(CheckRequestInterface::class);
    });

    test('constructs with required parameters', function (): void {
        $tupleKey = new TupleKey('user:anne', 'viewer', 'document:budget.pdf');

        $request = new CheckRequest(
            store: 'test-store',
            model: 'test-model',
            tupleKey: $tupleKey,
        );

        expect($request)->toBeInstanceOf(CheckRequest::class);
        expect($request->getStore())->toBe('test-store');
        expect($request->getAuthorizationModel())->toBe('test-model');
        expect($request->getTupleKey())->toBe($tupleKey);
        expect($request->getTrace())->toBeNull();
        expect($request->getContext())->toBeNull();
        expect($request->getContextualTuples())->toBeNull();
        expect($request->getConsistency())->toBeNull();
    });

    test('constructs with all parameters', function (): void {
        $tupleKey = new TupleKey('user:bob', 'editor', 'document:report.pdf');
        $context = (object) ['ip_address' => '192.168.1.1'];
        $contextualTuples = new TupleKeys(
            new TupleKey('user:alice', 'member', 'group:engineering'),
            new TupleKey('group:engineering', 'viewer', 'document:report.pdf'),
        );

        $request = new CheckRequest(
            store: 'test-store',
            model: 'test-model',
            tupleKey: $tupleKey,
            trace: true,
            context: $context,
            contextualTuples: $contextualTuples,
            consistency: Consistency::HIGHER_CONSISTENCY,
        );

        expect($request->getStore())->toBe('test-store');
        expect($request->getAuthorizationModel())->toBe('test-model');
        expect($request->getTupleKey())->toBe($tupleKey);
        expect($request->getTrace())->toBe(true);
        expect($request->getContext())->toBe($context);
        expect($request->getContextualTuples())->toBe($contextualTuples);
        expect($request->getConsistency())->toBe(Consistency::HIGHER_CONSISTENCY);
    });

    test('getRequest returns RequestContext with minimal parameters', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');

        $request = new CheckRequest(
            store: 'test-store',
            model: 'test-model',
            tupleKey: $tupleKey,
        );

        $context = $request->getRequest($this->streamFactory);

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/test-store/check');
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

        expect($capturedBody)->toHaveKeys(['tuple_key', 'authorization_model_id']);
        expect($capturedBody['tuple_key'])->toBe([
            'user' => 'user:test',
            'relation' => 'viewer',
            'object' => 'doc:1',
        ]);
        expect($capturedBody['authorization_model_id'])->toBe('test-model');
    });

    test('getRequest returns RequestContext with all parameters', function (): void {
        $tupleKey = new TupleKey('user:charlie', 'admin', 'system:core');
        $context = (object) ['location' => 'US'];
        $contextualTuples = new TupleKeys(
            new TupleKey('user:dave', 'member', 'group:admins'),
        );

        $request = new CheckRequest(
            store: 'main-store',
            model: 'main-model',
            tupleKey: $tupleKey,
            trace: true,
            context: $context,
            contextualTuples: $contextualTuples,
            consistency: Consistency::MINIMIZE_LATENCY,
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

        $requestContext = $request->getRequest($streamFactory);

        expect($requestContext->getMethod())->toBe(RequestMethod::POST);
        expect($requestContext->getUrl())->toBe('/stores/main-store/check');
        expect($requestContext->getBody())->toBe($this->stream);

        expect($capturedBody)->toHaveKeys([
            'tuple_key',
            'authorization_model_id',
            'trace',
            'context',
            'consistency',
            'contextual_tuples',
        ]);
        expect($capturedBody['tuple_key'])->toBe([
            'user' => 'user:charlie',
            'relation' => 'admin',
            'object' => 'system:core',
        ]);
        expect($capturedBody['authorization_model_id'])->toBe('main-model');
        expect($capturedBody['trace'])->toBe(true);
        expect($capturedBody['context'])->toBe(['location' => 'US']);
        expect($capturedBody['consistency'])->toBe('MINIMIZE_LATENCY');
        expect($capturedBody['contextual_tuples'])->toHaveCount(1);
    });

    test('filters out null values from request body', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');

        $request = new CheckRequest(
            store: 'test-store',
            model: 'test-model',
            tupleKey: $tupleKey,
            trace: false,
            context: null,
            contextualTuples: null,
            consistency: null,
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

        expect($context->getMethod())->toBe(RequestMethod::POST);
        expect($context->getUrl())->toBe('/stores/test-store/check');
        expect($context->getBody())->toBe($this->stream);

        // Should include trace: false but exclude null values
        expect($capturedBody)->toHaveKeys(['tuple_key', 'authorization_model_id', 'trace']);
        expect($capturedBody)->not->toHaveKeys(['context', 'contextual_tuples', 'consistency']);
        expect($capturedBody['trace'])->toBe(false);
    });

    test('handles different consistency values', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');

        foreach (Consistency::cases() as $consistency) {
            $request = new CheckRequest(
                store: 'test-store',
                model: 'test-model',
                tupleKey: $tupleKey,
                consistency: $consistency,
            );

            $capturedBody = null;
            $streamFactory = $this->createMock(StreamFactoryInterface::class);
            $stream = $this->createStub(StreamInterface::class);

            $streamFactory->expects($this->once())
                ->method('createStream')
                ->with($this->callback(function ($body) use (&$capturedBody) {
                    $capturedBody = json_decode($body, true);

                    return true;
                }))
                ->willReturn($stream);

            $context = $request->getRequest($streamFactory);

            expect($context->getMethod())->toBe(RequestMethod::POST);
            expect($context->getUrl())->toBe('/stores/test-store/check');
            expect($context->getBody())->toBe($stream);
            expect($capturedBody['consistency'])->toBe($consistency->value);
        }
    });

    test('throws when store ID is empty', function (): void {
        new CheckRequest(store: '', model: 'test-model', tupleKey: new TupleKey('user:test', 'viewer', 'doc:1'));
    })->throws(ClientException::class);

    test('omits the model when it is null', function (): void {
        $request = new CheckRequest(
            store: 'test-store',
            model: null,
            tupleKey: new TupleKey('user:anne', 'reader', 'document:1'),
        );
        $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), true);

        expect($request->getAuthorizationModel())->toBeNull();
        expect($body)->not->toHaveKey('authorization_model_id');
    });

    test('still refuses an empty model', function (): void {
        expect(
            fn () => new CheckRequest(
                store: 'test-store',
                model: '',
                tupleKey: new TupleKey('user:anne', 'reader', 'document:1'),
            ),
        )
            ->toThrow(function (ClientException $exception): void {
                expect($exception->kind())->toBe(ClientError::Validation);
                expect($exception->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
            });
    });

    test('omits empty contextual tuples from request body', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');
        $emptyTuples = new TupleKeys; // Empty collection

        $request = new CheckRequest(
            store: 'test-store',
            model: 'test-model',
            tupleKey: $tupleKey,
            contextualTuples: $emptyTuples,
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

        // Empty contextual_tuples is included but with empty tuple_keys array
        expect($capturedBody)->toHaveKey('contextual_tuples');
        expect($capturedBody['contextual_tuples'])->toBe(['tuple_keys' => []]);
    });

    test('contextual tuples are included as array not object', function (): void {
        $tupleKey = new TupleKey('user:test', 'viewer', 'doc:1');
        $contextualTuples = new TupleKeys(
            new TupleKey('user:alice', 'member', 'group:engineering'),
        );

        $request = new CheckRequest(
            store: 'test-store',
            model: 'test-model',
            tupleKey: $tupleKey,
            contextualTuples: $contextualTuples,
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

        // contextual_tuples should be an object with tuple_keys according to API spec
        expect($capturedBody)->toHaveKey('contextual_tuples');
        expect($capturedBody['contextual_tuples'])->toBeArray();
        expect($capturedBody['contextual_tuples'])->toHaveKey('tuple_keys');
        expect($capturedBody['contextual_tuples']['tuple_keys'])->toHaveCount(1);
        expect($capturedBody['contextual_tuples']['tuple_keys'][0])->toBe([
            'user' => 'user:alice',
            'relation' => 'member',
            'object' => 'group:engineering',
        ]);
    });

    test('an empty context is sent as an empty object', function (): void {
        $request = new CheckRequest(
            store: 'test-store',
            model: 'model-id',
            tupleKey: new TupleKey('user:anne', 'viewer', 'document:1'),
            context: (object) [],
        );

        expect((string) $request->getRequest(new Psr17Factory)->getBody())->toContain('"context":{}');
    });

    test('a keyed context is sent unchanged', function (): void {
        $request = new CheckRequest(
            store: 'test-store',
            model: 'model-id',
            tupleKey: new TupleKey('user:anne', 'viewer', 'document:1'),
            context: (object) ['region' => 'us'],
        );

        expect((string) $request->getRequest(new Psr17Factory)->getBody())->toContain('"context":{"region":"us"}');
    });

    test('sends the tuple key by its user, relation and object alone', function (): void {
        $condition = new RelationshipCondition('in_region', ['region' => 'us']);
        $request = new CheckRequest(
            store: 'test-store',
            model: 'model-id',
            tupleKey: new TupleKey('user:anne', 'viewer', 'document:1', $condition),
            contextualTuples: new TupleKeys([new TupleKey('user:bob', 'viewer', 'document:1', $condition)]),
        );

        $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), true);

        expect($body['tuple_key'])->toBe(['user' => 'user:anne', 'relation' => 'viewer', 'object' => 'document:1']);
        expect($body['contextual_tuples']['tuple_keys'][0]['condition'])
            ->toBe(['name' => 'in_region', 'context' => ['region' => 'us']]);
    });
});
