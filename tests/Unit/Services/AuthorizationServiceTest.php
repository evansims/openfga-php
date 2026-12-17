<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Exception;
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\Messages;
use OpenFGA\Models\{AuthorizationModelInterface, BatchCheckItem, TupleKey, UserTypeFilter};
use OpenFGA\Models\Collections\{BatchCheckItems, TupleKeys, UserTypeFilters};
use OpenFGA\Models\Enums\Consistency;
use OpenFGA\Requests\{BatchCheckRequest, CheckRequest, ExpandRequest, ListObjectsRequest, ListUsersRequest, StreamedListObjectsRequest};
use OpenFGA\Responses\{BatchCheckResponse, CheckResponse, ExpandResponse, ListObjectsResponse, ListUsersResponse};
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Services\{AuthorizationService, HttpServiceInterface};
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface, StreamInterface};

use function OpenFGA\trans;

describe('AuthorizationService', function (): void {
    beforeEach(function (): void {
        $this->httpService = test()->createMock(HttpServiceInterface::class);
        $this->service = new AuthorizationService($this->httpService);

        // Create mock responses
        $this->mockResponse = $this->createStub(HttpResponseInterface::class);
        $this->mockRequest = $this->createStub(HttpRequestInterface::class);
        $this->mockStream = $this->createStub(StreamInterface::class);

        // Default response behavior
        $this->mockResponse->method('getStatusCode')->willReturn(200);
        $this->mockResponse->method('getBody')->willReturn($this->mockStream);
        $this->mockStream->method('__toString')->willReturn('{"allowed": true}');
    });

    describe('check', function (): void {
        test('performs a successful authorization check', function (): void {
            $store = 'test-store';
            $model = 'test-model';
            $tupleKey = new TupleKey(
                user: 'user:anne',
                relation: 'reader',
                object: 'document:budget',
            );

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->with($this->isInstanceOf(CheckRequest::class))
                ->willReturn($this->mockResponse);

            $this->httpService
                ->expects(test()->once())
                ->method('getLastRequest')
                ->willReturn($this->mockRequest);

            $result = $this->service->check($store, $model, $tupleKey);

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeInstanceOf(CheckResponse::class);
        });

        test('handles authorization check with all optional parameters', function (): void {
            $store = 'test-store';
            $model = 'test-model';
            $tupleKey = new TupleKey(
                user: 'user:anne',
                relation: 'reader',
                object: 'document:budget',
            );
            $contextualTuples = new TupleKeys([
                new TupleKey(
                    user: 'user:anne',
                    relation: 'member',
                    object: 'group:finance',
                ),
            ]);

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->with($this->callback(fn ($request) => $request instanceof CheckRequest
                        && true === $request->getTrace()
                        && Consistency::HIGHER_CONSISTENCY === $request->getConsistency()))
                ->willReturn($this->mockResponse);

            $this->httpService
                ->expects(test()->once())
                ->method('getLastRequest')
                ->willReturn($this->mockRequest);

            $result = $this->service->check(
                $store,
                $model,
                $tupleKey,
                trace: true,
                context: (object) ['time' => '2024-01-01'],
                contextualTuples: $contextualTuples,
                consistency: Consistency::HIGHER_CONSISTENCY,
            );

            expect($result)->toBeInstanceOf(Success::class);
        });

        test('returns failure when HTTP request fails', function (): void {
            $tupleKey = new TupleKey(
                user: 'user:anne',
                relation: 'reader',
                object: 'document:budget',
            );

            $exception = new Exception('Network error');
            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->willThrowException($exception);

            $result = $this->service->check('store', 'model', $tupleKey);

            expect($result)->toBeInstanceOf(Failure::class);
            expect(fn () => $result->unwrap())->toThrow(Exception::class);
        });

        test('returns failure when last request is not available', function (): void {
            $tupleKey = new TupleKey(
                user: 'user:anne',
                relation: 'reader',
                object: 'document:budget',
            );

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->willReturn($this->mockResponse);

            $this->httpService
                ->expects(test()->once())
                ->method('getLastRequest')
                ->willReturn(null);

            $result = $this->service->check('store', 'model', $tupleKey);

            expect($result)->toBeInstanceOf(Failure::class);
        });
    });

    describe('expand', function (): void {
        test('expands a relationship successfully', function (): void {
            $store = 'test-store';
            $tupleKey = new TupleKey(
                user: 'user:anne',
                relation: 'reader',
                object: 'document:budget',
            );

            $this->mockStream->method('__toString')->willReturn('{"tree": {"root": {"type": "leaf"}}}');

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->with($this->isInstanceOf(ExpandRequest::class))
                ->willReturn($this->mockResponse);

            $this->httpService
                ->expects(test()->once())
                ->method('getLastRequest')
                ->willReturn($this->mockRequest);

            $result = $this->service->expand($store, $tupleKey);

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeInstanceOf(ExpandResponse::class);
        });

        test('expands with optional model parameter', function (): void {
            $store = 'test-store';
            $model = 'test-model';
            $tupleKey = new TupleKey(
                user: 'user:anne',
                relation: 'reader',
                object: 'document:budget',
            );

            $this->mockStream->method('__toString')->willReturn('{"tree": {"root": {"type": "leaf"}}}');

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->with($this->callback(fn ($request) => $request instanceof ExpandRequest
                        && $request->getModel() === $model))
                ->willReturn($this->mockResponse);

            $this->httpService
                ->expects(test()->once())
                ->method('getLastRequest')
                ->willReturn($this->mockRequest);

            $result = $this->service->expand($store, $tupleKey, $model);

            expect($result)->toBeInstanceOf(Success::class);
        });
    });

    describe('listObjects', function (): void {
        test('lists objects with a relationship successfully', function (): void {
            $store = 'test-store';
            $model = 'test-model';

            // Create a fresh mock response for this test
            $mockResponse = $this->createStub(HttpResponseInterface::class);
            $mockStream = $this->createStub(StreamInterface::class);

            $mockResponse->method('getStatusCode')->willReturn(200);
            $mockResponse->method('getBody')->willReturn($mockStream);
            $mockStream->method('__toString')->willReturn('{"objects": ["document:budget", "document:roadmap"]}');

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->with($this->isInstanceOf(ListObjectsRequest::class))
                ->willReturn($mockResponse);

            $this->httpService
                ->expects(test()->once())
                ->method('getLastRequest')
                ->willReturn($this->mockRequest);

            $result = $this->service->listObjects(
                $store,
                $model,
                'document',
                'reader',
                'user:anne',
            );

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeInstanceOf(ListObjectsResponse::class);
        });
    });

    describe('listUsers', function (): void {
        test('lists users with a relationship successfully', function (): void {
            $store = 'test-store';
            $model = 'test-model';
            $userFilters = new UserTypeFilters([
                new UserTypeFilter(type: 'user'),
                new UserTypeFilter(type: 'group'),
            ]);

            // Create a fresh mock response for this test
            $mockResponse = $this->createStub(HttpResponseInterface::class);
            $mockStream = $this->createStub(StreamInterface::class);

            $mockResponse->method('getStatusCode')->willReturn(200);
            $mockResponse->method('getBody')->willReturn($mockStream);
            $mockStream->method('__toString')->willReturn('{"users": [{"object": {"type": "user", "id": "anne"}}]}');

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->with($this->isInstanceOf(ListUsersRequest::class))
                ->willReturn($mockResponse);

            $this->httpService
                ->expects(test()->once())
                ->method('getLastRequest')
                ->willReturn($this->mockRequest);

            $result = $this->service->listUsers(
                $store,
                $model,
                'document:budget',
                'reader',
                $userFilters,
            );

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeInstanceOf(ListUsersResponse::class);
        });
    });

    describe('batchCheck', function (): void {
        test('performs batch authorization checks successfully', function (): void {
            $store = 'test-store';
            $model = 'test-model';
            $checks = new BatchCheckItems([
                new BatchCheckItem(
                    correlationId: 'check1',
                    tupleKey: new TupleKey(
                        user: 'user:anne',
                        relation: 'reader',
                        object: 'document:budget',
                    ),
                ),
                new BatchCheckItem(
                    correlationId: 'check2',
                    tupleKey: new TupleKey(
                        user: 'user:bob',
                        relation: 'writer',
                        object: 'document:roadmap',
                    ),
                ),
            ]);

            $this->mockStream->method('__toString')->willReturn(
                '{"results": {"check1": {"allowed": true}, "check2": {"allowed": false}}}',
            );

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->with($this->isInstanceOf(BatchCheckRequest::class))
                ->willReturn($this->mockResponse);

            $this->httpService
                ->expects(test()->once())
                ->method('getLastRequest')
                ->willReturn($this->mockRequest);

            $result = $this->service->batchCheck($store, $model, $checks);

            expect($result)->toBeInstanceOf(Success::class);
            expect($result->unwrap())->toBeInstanceOf(BatchCheckResponse::class);
        });
    });

    describe('optional model', function (): void {
        test('a null model reaches the request as null, so the store\'s latest model is used', function (string $method, string $requestClass, string $getter): void {
            $sent = null;

            $this->httpService
                ->expects(test()->once())
                ->method('send')
                ->willReturnCallback(function ($request) use (&$sent): never {
                    $sent = $request;

                    throw new Exception('stop');
                });

            $result = queryWithModel($this->service, $method, null);

            expect($result)->toBeInstanceOf(Failure::class);
            expect($sent)->toBeInstanceOf($requestClass);
            expect($sent->{$getter}())->toBeNull();
        })->with([
            'check' => ['check', CheckRequest::class, 'getAuthorizationModel'],
            'batchCheck' => ['batchCheck', BatchCheckRequest::class, 'getModel'],
            'listObjects' => ['listObjects', ListObjectsRequest::class, 'getModel'],
            'streamedListObjects' => ['streamedListObjects', StreamedListObjectsRequest::class, 'getModel'],
            'listUsers' => ['listUsers', ListUsersRequest::class, 'getModel'],
        ]);

        test('an authorization model object with an empty id is refused like an empty string', function (string $method): void {
            $model = $this->createStub(AuthorizationModelInterface::class);
            $model->method('getId')->willReturn('');

            $this->httpService->expects(test()->never())->method('send');

            foreach ([$model, ''] as $given) {
                $error = queryWithModel($this->service, $method, $given)->err();

                expect($error)->toBeInstanceOf(ClientException::class);
                expect($error->kind())->toBe(ClientError::Validation);
                expect($error->getMessage())->toBe(trans(Messages::REQUEST_MODEL_ID_EMPTY));
            }
        })->with(['check', 'batchCheck', 'listObjects', 'streamedListObjects', 'listUsers']);
    });
});

function queryWithModel(
    AuthorizationService $service,
    string $method,
    AuthorizationModelInterface | string | null $model,
): FailureInterface | SuccessInterface {
    $tuple = new TupleKey(user: 'user:anne', relation: 'reader', object: 'document:budget');

    return match ($method) {
        'check' => $service->check('test-store', $model, $tuple),
        'batchCheck' => $service->batchCheck(
            'test-store',
            $model,
            new BatchCheckItems([new BatchCheckItem(tupleKey: $tuple, correlationId: 'check-1')]),
        ),
        'listObjects' => $service->listObjects('test-store', $model, 'document', 'reader', 'user:anne'),
        'streamedListObjects' => $service->streamedListObjects('test-store', $model, 'document', 'reader', 'user:anne'),
        'listUsers' => $service->listUsers(
            'test-store',
            $model,
            'document:budget',
            'reader',
            new UserTypeFilters([new UserTypeFilter('user')]),
        ),
    };
}
