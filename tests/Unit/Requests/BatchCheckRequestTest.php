<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Requests;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Messages;
use OpenFGA\Models\{BatchCheckItem, RelationshipCondition};
use OpenFGA\Models\Collections\{BatchCheckItems, TupleKeys};
use OpenFGA\Models\Enums\Consistency;
use OpenFGA\Network\{RequestContext, RequestMethod};
use OpenFGA\Requests\BatchCheckRequest;
use Psr\Http\Message\{StreamFactoryInterface, StreamInterface};

use function OpenFGA\{trans, tuple};

beforeEach(function (): void {
    $this->stream = $this->createMock(StreamInterface::class);
    $this->streamFactory = $this->createMock(StreamFactoryInterface::class);
    $this->streamFactory->method('createStream')->willReturn($this->stream);
});

it('creates a batch check request with valid parameters', function (): void {
    $tupleKey = tuple('user:anne', 'reader', 'document:budget');
    $item = new BatchCheckItem(
        tupleKey: $tupleKey,
        correlationId: 'test-correlation-id-1',
    );

    $items = new BatchCheckItems;
    $items->add($item);

    $request = new BatchCheckRequest(
        store: 'test-store-id',
        model: 'test-model-id',
        checks: $items,
    );

    expect($request->getChecks())->toBe($items);

    $requestContext = $request->getRequest($this->streamFactory);
    expect($requestContext)->toBeInstanceOf(RequestContext::class);
    expect($requestContext->getMethod())->toBe(RequestMethod::POST);
    expect($requestContext->getUrl())->toBe('/stores/test-store-id/batch-check');
    expect($requestContext->getBody())->toBe($this->stream);
});

it('builds correct request body content', function (): void {
    $tupleKey = tuple('user:anne', 'reader', 'document:budget');
    $item = new BatchCheckItem(
        tupleKey: $tupleKey,
        correlationId: 'test-correlation-id-1',
    );

    $items = new BatchCheckItems;
    $items->add($item);

    $request = new BatchCheckRequest(
        store: 'test-store-id',
        model: 'test-model-id',
        checks: $items,
    );

    $streamFactory = test()->createMock(StreamFactoryInterface::class);
    $streamFactory->expects(test()->once())
        ->method('createStream')
        ->with($this->callback(function (string $json): bool {
            $data = json_decode($json, true);

            expect($data)->toHaveKeys(['authorization_model_id', 'checks']);
            expect($data['authorization_model_id'])->toBe('test-model-id');
            expect($data['checks'])->toBeArray();
            expect($data['checks'])->toHaveCount(1);

            return true;
        }))
        ->willReturn(test()->createMock(StreamInterface::class));

    $request->getRequest($streamFactory);
});

it('sends the tuple key of each check by its user, relation and object alone', function (): void {
    $condition = new RelationshipCondition('in_region', ['region' => 'us']);
    $items = new BatchCheckItems([
        new BatchCheckItem(
            tupleKey: tuple('user:anne', 'viewer', 'document:1', $condition),
            correlationId: 'check-1',
            contextualTuples: new TupleKeys([tuple('user:bob', 'viewer', 'document:1', $condition)]),
        ),
    ]);

    $request = new BatchCheckRequest(store: 'test-store-id', model: 'test-model-id', checks: $items);
    $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), true);

    expect($body['checks'][0]['tuple_key'])
        ->toBe(['user' => 'user:anne', 'relation' => 'viewer', 'object' => 'document:1']);
    expect($body['checks'][0]['contextual_tuples']['tuple_keys'][0]['condition'])
        ->toBe(['name' => 'in_region', 'context' => ['region' => 'us']]);
});

it('sends consistency when given and omits it otherwise', function (): void {
    $items = new BatchCheckItems([
        new BatchCheckItem(tupleKey: tuple('user:anne', 'reader', 'document:budget'), correlationId: 'check-1'),
    ]);

    $preferred = new BatchCheckRequest(
        store: 'test-store-id',
        model: 'test-model-id',
        checks: $items,
        consistency: Consistency::MINIMIZE_LATENCY,
    );
    $default = new BatchCheckRequest(store: 'test-store-id', model: 'test-model-id', checks: $items);

    $preferredBody = json_decode((string) $preferred->getRequest(new Psr17Factory)->getBody(), true);
    $defaultBody = json_decode((string) $default->getRequest(new Psr17Factory)->getBody(), true);

    expect($preferred->getConsistency())->toBe(Consistency::MINIMIZE_LATENCY);
    expect($preferredBody['consistency'])->toBe('MINIMIZE_LATENCY');
    expect($default->getConsistency())->toBeNull();
    expect($defaultBody)->not->toHaveKey('consistency');
});

it('throws exception for empty store ID', function (): void {
    $items = new BatchCheckItems;

    expect(fn () => new BatchCheckRequest(
        store: '',
        model: 'test-model-id',
        checks: $items,
    ))->toThrow(ClientException::class);
});

it('throws exception for empty checks collection', function (): void {
    $items = new BatchCheckItems;

    expect(fn () => new BatchCheckRequest(
        store: 'test-store-id',
        model: 'test-model-id',
        checks: $items,
    ))->toThrow(ClientException::class);
});

it('omits the model when it is null', function (): void {
    $items = new BatchCheckItems([
        new BatchCheckItem(tupleKey: tuple('user:anne', 'reader', 'document:1'), correlationId: 'check-1'),
    ]);

    $request = new BatchCheckRequest(store: 'test-store-id', model: null, checks: $items);
    $body = json_decode((string) $request->getRequest(new Psr17Factory)->getBody(), true);

    expect($request->getModel())->toBeNull();
    expect($body)->not->toHaveKey('authorization_model_id');
});

it('still refuses an empty model', function (): void {
    $items = new BatchCheckItems([
        new BatchCheckItem(tupleKey: tuple('user:anne', 'reader', 'document:1'), correlationId: 'check-1'),
    ]);

    expect(fn () => new BatchCheckRequest(store: 'test-store-id', model: '', checks: $items))
        ->toThrow(function (ClientException $exception): void {
            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
        });
});
