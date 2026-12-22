<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Exception;
use FilesystemIterator;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\{Client, Messages};
use OpenFGA\Exceptions\{ConfigurationError, ConfigurationException, NetworkException};
use OpenFGA\Network\{ConcurrentExecutorInterface, RequestContext, RequestManager, RequestMethod};
use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
use OpenFGA\Results\{Failure, FailureInterface, Success, SuccessInterface};
use OpenFGA\Services\AuthenticationServiceInterface;
use OpenFGA\Tests\Support\Http\UndiscoverableHttpClient;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseFactoryInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
use Psr\Http\Message\UriInterface;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

use function dirname;
use function file_get_contents;
use function OpenFGA\trans;
use function strlen;

describe('RequestManager', function (): void {
    test('constructs with required parameters', function (): void {
        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
        );

        expect($manager)->toBeInstanceOf(RequestManager::class);
    });

    test('constructs with all parameters', function (): void {
        $httpClient = $this->createStub(ClientInterface::class);
        $responseFactory = $this->createStub(ResponseFactoryInterface::class);
        $streamFactory = $this->createStub(StreamFactoryInterface::class);
        $requestFactory = $this->createStub(RequestFactoryInterface::class);

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            authorizationHeader: 'Bearer token123',
            httpClient: $httpClient,
            httpResponseFactory: $responseFactory,
            httpStreamFactory: $streamFactory,
            httpRequestFactory: $requestFactory,
        );

        expect($manager)->toBeInstanceOf(RequestManager::class);
    });

    test('getHttpClient returns provided client', function (): void {
        $httpClient = $this->createStub(ClientInterface::class);

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            httpClient: $httpClient,
        );

        expect($manager->getHttpClient())->toBe($httpClient);
    });

    test('getHttpRequestFactory returns provided factory', function (): void {
        $requestFactory = $this->createStub(RequestFactoryInterface::class);

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            httpRequestFactory: $requestFactory,
        );

        expect($manager->getHttpRequestFactory())->toBe($requestFactory);
    });

    test('getHttpResponseFactory returns provided factory', function (): void {
        $responseFactory = $this->createStub(ResponseFactoryInterface::class);

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            httpResponseFactory: $responseFactory,
        );

        expect($manager->getHttpResponseFactory())->toBe($responseFactory);
    });

    test('getHttpStreamFactory returns provided factory', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            httpStreamFactory: $streamFactory,
        );

        expect($manager->getHttpStreamFactory())->toBe($streamFactory);
    });

    test('request creates PSR-7 request with authorization header', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);
        $requestFactory = test()->createMock(RequestFactoryInterface::class);
        $psrRequest = test()->createMock(RequestInterface::class);
        $stream = $this->createStub(StreamInterface::class);

        $requestContext = new RequestContext(
            method: RequestMethod::POST,
            url: '/stores',
            body: $stream,
            headers: ['Content-Type' => 'application/json'],
            useApiUrl: true,
        );

        $clientRequest = test()->createMock(ClientRequestInterface::class);
        $clientRequest->expects(test()->once())
            ->method('getRequest')
            ->with($streamFactory)
            ->willReturn($requestContext);

        $requestFactory->expects(test()->once())
            ->method('createRequest')
            ->with('POST', 'https://api.example.com/stores')
            ->willReturn($psrRequest);

        $psrRequest->expects(test()->exactly(3))
            ->method('withHeader')
            ->willReturnCallback(function (string $name, string $value) use ($psrRequest): MockObject {
                // Verify expected headers
                expect($name)->toBeIn(['Content-Type', 'User-Agent', 'Authorization']);

                if ('Content-Type' === $name) {
                    expect($value)->toBe('application/json');
                } elseif ('User-Agent' === $name) {
                    expect($value)->toBe('openfga-sdk php/' . Client::VERSION);
                } elseif ('Authorization' === $name) {
                    expect($value)->toBe('Bearer token123');
                }

                return $psrRequest;
            });

        $psrRequest->expects(test()->once())
            ->method('withBody')
            ->with($stream)
            ->willReturn($psrRequest);

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            authorizationHeader: 'Bearer token123',
            httpStreamFactory: $streamFactory,
            httpRequestFactory: $requestFactory,
        );

        $result = $manager->request($clientRequest);

        expect($result)->toBe($psrRequest);
    });

    test('request gives the authentication service a sender that delivers the token request', function (): void {
        $factory = new Psr17Factory;
        $sent = [];

        $httpClient = test()->createMock(ClientInterface::class);
        $httpClient->expects(test()->once())
            ->method('sendRequest')
            ->willReturnCallback(function (RequestInterface $request) use (&$sent, $factory): ResponseInterface {
                $sent[] = $request;

                return $factory->createResponse(200);
            });

        $authenticationService = test()->createMock(AuthenticationServiceInterface::class);
        $authenticationService->expects(test()->once())
            ->method('getAuthorizationHeader')
            ->willReturnCallback(function (StreamFactoryInterface $streamFactory, ?callable $requestSender) use (
                $factory,
            ): string {
                expect($requestSender)->not->toBeNull();

                $response = $requestSender(new RequestContext(
                    method: RequestMethod::POST,
                    url: 'https://issuer.example.test/oauth/token',
                    body: $factory->createStream('grant_type=client_credentials'),
                    headers: ['Content-Type' => 'application/x-www-form-urlencoded'],
                    useApiUrl: false,
                ));

                expect($response->getStatusCode())->toBe(200);

                return 'Bearer tok';
            });

        $clientRequest = $this->createStub(ClientRequestInterface::class);
        $clientRequest->method('getRequest')
            ->willReturn(new RequestContext(method: RequestMethod::GET, url: '/stores'));

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 0,
            httpClient: $httpClient,
            httpResponseFactory: $factory,
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
            authenticationService: $authenticationService,
        );

        $request = $manager->request($clientRequest);

        expect($request->getHeaderLine('Authorization'))->toBe('Bearer tok');
        expect($sent)->toHaveCount(1);
        expect($sent[0]->getMethod())->toBe('POST');
        expect((string) $sent[0]->getUri())->toBe('https://issuer.example.test/oauth/token');
        expect($sent[0]->getHeaderLine('Content-Type'))->toBe('application/x-www-form-urlencoded');
        expect($sent[0]->hasHeader('Authorization'))->toBeFalse();
        expect((string) $sent[0]->getBody())->toBe('grant_type=client_credentials');
    });

    test('request handles non-API URLs', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);
        $requestFactory = test()->createMock(RequestFactoryInterface::class);
        $psrRequest = test()->createMock(RequestInterface::class);
        $stream = $this->createStub(StreamInterface::class);

        $requestContext = new RequestContext(
            method: RequestMethod::GET,
            url: 'https://other.example.com/resource',
            body: $stream,
            headers: [],
            useApiUrl: false,
        );

        $clientRequest = test()->createMock(ClientRequestInterface::class);
        $clientRequest->expects(test()->once())
            ->method('getRequest')
            ->with($streamFactory)
            ->willReturn($requestContext);

        $requestFactory->expects(test()->once())
            ->method('createRequest')
            ->with('GET', 'https://other.example.com/resource')
            ->willReturn($psrRequest);

        $psrRequest->expects(test()->exactly(2))
            ->method('withHeader')
            ->willReturn($psrRequest);

        $psrRequest->expects(test()->once())
            ->method('withBody')
            ->with($stream)
            ->willReturn($psrRequest);

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            httpStreamFactory: $streamFactory,
            httpRequestFactory: $requestFactory,
        );

        $result = $manager->request($clientRequest);

        expect($result)->toBe($psrRequest);
    });

    test('send executes request and returns response', function (): void {
        $httpClient = test()->createMock(ClientInterface::class);
        $psrRequest = $this->createStub(RequestInterface::class);
        $psrResponse = $this->createStub(ResponseInterface::class);
        $uri = $this->createStub(UriInterface::class);

        // Mock successful response (status 200)
        $psrResponse->method('getStatusCode')->willReturn(200);

        // Mock URI for circuit breaker tracking
        $uri->method('__toString')->willReturn('https://api.example.com/test');
        $psrRequest->method('getUri')->willReturn($uri);

        $httpClient->expects(test()->once())
            ->method('sendRequest')
            ->with($psrRequest)
            ->willReturn($psrResponse);

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            httpClient: $httpClient,
        );

        $result = $manager->send($psrRequest);

        expect($result)->toBe($psrResponse);
    });

    test('handleResponseException throws appropriate errors', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $response = $this->createStub(ResponseInterface::class);
        $body = $this->createStub(StreamInterface::class);

        $response->method('getStatusCode')->willReturn(400);
        $response->method('getBody')->willReturn($body);
        $body->method('getContents')->willReturn('{"error": "Invalid request"}');

        RequestManager::handleResponseException($response, $request);
    })->throws(NetworkException::class);

    test('handleResponseException throws error for 401', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $response = $this->createStub(ResponseInterface::class);
        $body = $this->createStub(StreamInterface::class);

        $response->method('getStatusCode')->willReturn(401);
        $response->method('getBody')->willReturn($body);
        $body->method('getContents')->willReturn('');

        RequestManager::handleResponseException($response, $request);
    })->throws(NetworkException::class);

    test('handleResponseException throws error for unknown status', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $response = $this->createStub(ResponseInterface::class);
        $body = $this->createStub(StreamInterface::class);

        $response->method('getStatusCode')->willReturn(418);
        $response->method('getBody')->willReturn($body);
        $body->method('getContents')->willReturn('');

        RequestManager::handleResponseException($response, $request);
    })->throws(NetworkException::class);

    test('handleResponseException cuts long server error text to 8 KiB without splitting a character', function (string $body): void {
        expect(fn () => RequestManager::handleResponseException(new Response(500, [], $body)))
            ->toThrow(function (NetworkException $exception): void {
                $error = $exception->context()['error'];

                expect(strlen($error))->toBeLessThanOrEqual(8_192);
                expect(strlen($error))->toBeGreaterThan(8_188);
                expect(mb_check_encoding($error, 'UTF-8'))->toBeTrue();
            });
    })->with([
        'a JSON string' => [json_encode(str_repeat('é', 9_000))],
        'plain text' => [str_repeat('é', 9_000)],
        'plain text cut inside a two-byte character' => ['a' . str_repeat('é', 9_000)],
        'plain text cut inside a three-byte character' => [str_repeat('€', 9_000)],
    ]);

    test('handleResponseException keeps short server error text as it is', function (string $body, string $expected): void {
        expect(fn () => RequestManager::handleResponseException(new Response(500, [], $body)))
            ->toThrow(function (NetworkException $exception) use ($expected): void {
                expect($exception->context()['error'])->toBe($expected);
            });
    })->with([
        'a JSON string' => ['"deadline exceeded"', 'deadline exceeded'],
        'plain text' => ['deadline exceeded', 'deadline exceeded'],
        'a JSON object that is not an OpenFGA error' => [
            '{"detail":"upstream timeout"}',
            '{"detail":"upstream timeout"}',
        ],
    ]);

    test('handleResponseException puts the server message under error and its code under code', function (string $body, int $status, string $error, ?string $code): void {
        expect(fn () => RequestManager::handleResponseException(new Response($status, [], $body)))
            ->toThrow(function (NetworkException $exception) use ($error, $code): void {
                expect($exception->context())->not->toHaveKey('%error%');
                expect($exception->context()['error'])->toBe($error);
                null === $code
                    ? expect($exception->context())->not->toHaveKey('code')
                    : expect($exception->context()['code'])->toBe($code);
            });
    })->with([
        'the usual JSON' => [
            '{"code":"validation_error","message":"invalid relation: nope"}',
            400,
            'invalid relation: nope',
            'validation_error',
        ],
        'a JSON object with only a code' => ['{"code":"internal_error"}', 500, 'internal_error', 'internal_error'],
        'an empty message with a code' => [
            '{"code":"validation_error","message":""}',
            400,
            'validation_error',
            'validation_error',
        ],
        'a blank message with a code' => [
            '{"code":"validation_error","message":"  "}',
            400,
            'validation_error',
            'validation_error',
        ],
        'an empty message and no code' => ['{"message":""}', 400, 'Bad Request', null],
        'an empty message and an empty code' => ['{"code":"","message":""}', 503, 'Service Unavailable', ''],
        'a code that is not a string and no message' => ['{"code":123}', 500, 'Internal Server Error', null],
        'a JSON object that is not an OpenFGA error' => [
            '{"error":"quota exceeded"}',
            429,
            '{"error":"quota exceeded"}',
            null,
        ],
        'a code that is not a string' => ['{"code":123,"message":"boom"}', 400, 'boom', null],
        'a message that is not a string' => ['{"code":"x","message":["boom"]}', 400, 'x', 'x'],
        'a JSON array' => ['[1,2]', 400, '[1,2]', null],
        'JSON null' => ['null', 500, 'null', null],
        'a JSON number' => ['42', 500, '42', null],
        'a JSON string' => ['"deadline exceeded"', 500, 'deadline exceeded', null],
        'plain text' => ['upstream connect error', 500, 'upstream connect error', null],
        'an empty body' => ['', 400, 'Unknown error', null],
        'an unexpected status with the usual JSON' => [
            '{"code":"rate_limit_exceeded","message":"slow down"}',
            429,
            'slow down',
            'rate_limit_exceeded',
        ],
    ]);

    test('handleResponseException describes an unexpected status with an empty body', function (): void {
        expect(fn () => RequestManager::handleResponseException(new Response(418, [], '')))
            ->toThrow(function (NetworkException $exception): void {
                expect($exception->context()['error'])->toBe(
                    trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => 418]),
                );
            });
    });

    test('handleResponseException describes an empty message by the status when the response has no reason phrase', function (): void {
        expect(fn () => RequestManager::handleResponseException(new Response(599, [], '{"message":""}')))
            ->toThrow(function (NetworkException $exception): void {
                expect($exception->context()['error'])->toBe(
                    trans(Messages::NETWORK_UNEXPECTED_STATUS, ['status_code' => 599]),
                );
            });
    });

    test('handleResponseException cuts a long server message inside JSON to 8 KiB', function (): void {
        $body = json_encode(['code' => 'internal_error', 'message' => str_repeat('é', 9_000)]);

        expect(fn () => RequestManager::handleResponseException(new Response(500, [], $body)))
            ->toThrow(function (NetworkException $exception): void {
                $error = $exception->context()['error'];
                expect(strlen($error))->toBeLessThanOrEqual(8_192)->toBeGreaterThan(8_188);
                expect(mb_check_encoding($error, 'UTF-8'))->toBeTrue();
                expect($exception->context()['code'])->toBe('internal_error');
            });
    });

    test('send throws exception on network failure', function (): void {
        $httpClient = test()->createMock(ClientInterface::class);
        $psrRequest = $this->createStub(RequestInterface::class);
        $uri = $this->createStub(UriInterface::class);

        // Mock URI for circuit breaker tracking
        $uri->method('__toString')->willReturn('https://api.example.com/test');
        $psrRequest->method('getUri')->willReturn($uri);

        $httpClient->expects(test()->once())
            ->method('sendRequest')
            ->with($psrRequest)
            ->willThrowException(new Exception('Network error'));

        $manager = new RequestManager(
            url: 'https://api.example.com',
            maxRetries: 3,
            httpClient: $httpClient,
        );

        $manager->send($psrRequest);
    })->throws(Exception::class, 'Network error');

    test('send throws a configuration error when no HTTP client is given and none can be discovered', function (): void {
        UndiscoverableHttpClient::during(static function (): void {
            $manager = new RequestManager(url: 'https://api.example.com', maxRetries: 3);
            $request = (new Psr17Factory)->createRequest('GET', 'https://api.example.com/stores');

            expect(fn () => $manager->send($request))->toThrow(function (ConfigurationException $exception): void {
                expect($exception->kind())->toBe(ConfigurationError::HttpClientMissing);
            });
        });
    });

    test('RequestMethod enum has correct values', function (): void {
        expect(RequestMethod::DELETE->value)->toBe('DELETE');
        expect(RequestMethod::GET->value)->toBe('GET');
        expect(RequestMethod::POST->value)->toBe('POST');
        expect(RequestMethod::PUT->value)->toBe('PUT');
    });

    test('handles URL with trailing slash', function (): void {
        $streamFactory = $this->createStub(StreamFactoryInterface::class);
        $requestFactory = test()->createMock(RequestFactoryInterface::class);
        $psrRequest = $this->createStub(RequestInterface::class);
        $stream = $this->createStub(StreamInterface::class);

        $requestContext = new RequestContext(
            method: RequestMethod::GET,
            url: '/stores/',
            body: $stream,
            headers: [],
            useApiUrl: true,
        );

        $clientRequest = test()->createMock(ClientRequestInterface::class);
        $clientRequest->expects(test()->once())
            ->method('getRequest')
            ->with($streamFactory)
            ->willReturn($requestContext);

        $requestFactory->expects(test()->once())
            ->method('createRequest')
            ->with('GET', 'https://api.example.com//stores')
            ->willReturn($psrRequest);

        $psrRequest->method('withHeader')->willReturn($psrRequest);
        $psrRequest->method('withBody')->willReturn($psrRequest);

        $manager = new RequestManager(
            url: 'https://api.example.com/',
            maxRetries: 3,
            httpStreamFactory: $streamFactory,
            httpRequestFactory: $requestFactory,
        );

        $result = $manager->request($clientRequest);

        expect($result)->toBe($psrRequest);
    });

    describe('executeParallel', function (): void {
        test('executes single task sequentially', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $task = fn () => new Success('result');
            $results = $manager->executeParallel([$task], 1, false);

            expect($results)->toHaveCount(1);
            expect($results[0])->toBeInstanceOf(SuccessInterface::class);
            expect($results[0]->unwrap())->toBe('result');
        });

        test('executes multiple tasks with parallelism limit', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $tasks = [
                fn () => new Success('result1'),
                fn () => new Success('result2'),
                fn () => new Success('result3'),
                fn () => new Success('result4'),
            ];

            $results = $manager->executeParallel($tasks, 2, false);

            expect($results)->toHaveCount(4);
            expect($results[0]->unwrap())->toBe('result1');
            expect($results[1]->unwrap())->toBe('result2');
            expect($results[2]->unwrap())->toBe('result3');
            expect($results[3]->unwrap())->toBe('result4');
        });

        test('handles empty task array', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $results = $manager->executeParallel([], 5, false);

            expect($results)->toBeEmpty();
        });

        test('preserves task order in results', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $tasks = [];

            for ($i = 0; 10 > $i; $i++) {
                $tasks[] = fn () => new Success("result{$i}");
            }

            $results = $manager->executeParallel($tasks, 3, false);

            expect($results)->toHaveCount(10);

            for ($i = 0; 10 > $i; $i++) {
                expect($results[$i]->unwrap())->toBe("result{$i}");
            }
        });

        test('handles task exceptions gracefully', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $tasks = [
                fn () => new Success('success'),
                fn () => new Failure(new Exception('test error')),
                fn () => new Success('success2'),
            ];

            $results = $manager->executeParallel($tasks, 2, false);

            expect($results)->toHaveCount(3);
            expect($results[0])->toBeInstanceOf(SuccessInterface::class);
            expect($results[1])->toBeInstanceOf(FailureInterface::class);
            expect($results[2])->toBeInstanceOf(SuccessInterface::class);
        });

        test('respects maxParallelRequests parameter correctly', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $startTime = microtime(true);
            $executionTimes = [];

            $tasks = [];

            for ($i = 0; 6 > $i; $i++) {
                $tasks[] = function () use (&$executionTimes, $startTime): SuccessInterface {
                    $executionTimes[] = microtime(true) - $startTime;
                    usleep(1000); // 1ms delay for faster tests

                    return new Success('result');
                };
            }

            $results = $manager->executeParallel($tasks, 3, false);

            expect($results)->toHaveCount(6);
            expect($executionTimes)->toHaveCount(6);
        });

        test('stops early on first error when stopOnFirstError is true', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $executedTasks = [];
            $tasks = [
                function () use (&$executedTasks): SuccessInterface {
                    $executedTasks[] = 'task1';

                    return new Success('result1');
                },
                function () use (&$executedTasks): FailureInterface {
                    $executedTasks[] = 'task2_error';

                    return new Failure(new Exception('Early stop error'));
                },
                function () use (&$executedTasks): SuccessInterface {
                    $executedTasks[] = 'task3';

                    return new Success('result3');
                },
                function () use (&$executedTasks): SuccessInterface {
                    $executedTasks[] = 'task4';

                    return new Success('result4');
                },
            ];

            // Force sequential execution by using maxParallelRequests of 1
            // This ensures stopOnFirstError behavior is testable
            $results = $manager->executeParallel($tasks, 1, true);

            // Should have stopped early, so only first two tasks execute
            expect($results)->toHaveCount(2);
            expect($results[0])->toBeInstanceOf(SuccessInterface::class);
            expect($results[1])->toBeInstanceOf(FailureInterface::class);

            // Verify the correct tasks were executed
            expect($executedTasks)->toContain('task1');
            expect($executedTasks)->toContain('task2_error');
            expect($executedTasks)->not->toContain('task3');
            expect($executedTasks)->not->toContain('task4');
        });

        test('continues execution when stopOnFirstError is false', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $tasks = [
                fn () => new Success('result1'),
                fn () => new Failure(new Exception('Mid error')),
                fn () => new Success('result3'),
                fn () => new Failure(new Exception('Another error')),
                fn () => new Success('result5'),
            ];

            $results = $manager->executeParallel($tasks, 2, false);

            expect($results)->toHaveCount(5);
            expect($results[0])->toBeInstanceOf(SuccessInterface::class);
            expect($results[1])->toBeInstanceOf(FailureInterface::class);
            expect($results[2])->toBeInstanceOf(SuccessInterface::class);
            expect($results[3])->toBeInstanceOf(FailureInterface::class);
            expect($results[4])->toBeInstanceOf(SuccessInterface::class);
        });

        test('tests concurrent execution with no errors', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $executionOrder = [];
            $tasks = [
                function () use (&$executionOrder): SuccessInterface {
                    $executionOrder[] = 'task1';

                    return new Success('result1');
                },
                function () use (&$executionOrder): SuccessInterface {
                    $executionOrder[] = 'task2';

                    return new Success('result2');
                },
                function () use (&$executionOrder): SuccessInterface {
                    $executionOrder[] = 'task3';

                    return new Success('result3');
                },
            ];

            $results = $manager->executeParallel($tasks, 2, false);

            expect($results)->toHaveCount(3);
            expect($results[0]->unwrap())->toBe('result1');
            expect($results[1]->unwrap())->toBe('result2');
            expect($results[2]->unwrap())->toBe('result3');

            // All tasks should have executed
            expect($executionOrder)->toContain('task1');
            expect($executionOrder)->toContain('task2');
            expect($executionOrder)->toContain('task3');
        });

        test('handles edge case with zero maxParallelRequests', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $tasks = [
                fn () => new Success('result1'),
                fn () => new Success('result2'),
            ];

            // Should fallback to sequential execution
            $results = $manager->executeParallel($tasks, 0, false);

            expect($results)->toHaveCount(2);
            expect($results[0]->unwrap())->toBe('result1');
            expect($results[1]->unwrap())->toBe('result2');
        });

        test('handles edge case with negative maxParallelRequests', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $tasks = [
                fn () => new Success('result1'),
                fn () => new Success('result2'),
            ];

            // Should fallback to sequential execution
            $results = $manager->executeParallel($tasks, -1, false);

            expect($results)->toHaveCount(2);
            expect($results[0]->unwrap())->toBe('result1');
            expect($results[1]->unwrap())->toBe('result2');
        });

        test('handles large maxParallelRequests value correctly', function (): void {
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
            );

            $tasks = [
                fn () => new Success('result1'),
                fn () => new Success('result2'),
                fn () => new Success('result3'),
            ];

            // maxParallelRequests larger than task count
            $results = $manager->executeParallel($tasks, 100, false);

            expect($results)->toHaveCount(3);
            expect($results[0]->unwrap())->toBe('result1');
            expect($results[1]->unwrap())->toBe('result2');
            expect($results[2]->unwrap())->toBe('result3');
        });

        test('hands parallel tasks to the concurrent executor it was given and wraps what a task threw', function (): void {
            $tasks = [
                fn () => new Success('result1'),
                fn () => throw new Exception('task failed'),
            ];
            $success = new Success('result1');
            $error = new Exception('task failed');
            $executor = $this->createMock(ConcurrentExecutorInterface::class);
            $executor->method('supportsConcurrency')->willReturn(true);
            $executor->expects($this->once())
                ->method('executeParallel')
                ->with($tasks, 2, true)
                ->willReturn([$success, $error]);
            $manager = new RequestManager(
                url: 'https://api.example.com',
                maxRetries: 3,
                concurrentExecutor: $executor,
            );

            $results = $manager->executeParallel($tasks, 2, true);

            expect($results)->toHaveCount(2);
            expect($results[0])->toBe($success);
            expect($results[1])->toBeInstanceOf(FailureInterface::class);
            expect($results[1]->err())->toBe($error);
        });
    });

    test('the SDK has no test-only override', function (): void {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(dirname(__DIR__, 3) . '/src', FilesystemIterator::SKIP_DOTS),
        );

        foreach ($files as $file) {
            expect(file_get_contents($file->getPathname()))->not->toContain('OPENFGA_TEST_');
        }
    });
});
