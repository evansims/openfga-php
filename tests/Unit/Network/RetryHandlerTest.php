<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Nyholm\Psr7\{Request, Response};
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Network\{AbstractRetryHandler, CircuitBreaker, CircuitBreakerInterface};
use OpenFGA\Tests\Support\Network\RapidRetryHandler;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;
use Throwable;

use function array_shift;
use function gmdate;
use function time;

function retryHandlerSleepsAfter(ResponseInterface $first): array
{
    $handler = new RapidRetryHandler(new CircuitBreaker, 1);
    $responses = [$first, new Response(200)];

    $handler->executeWithRetry(
        static function () use (&$responses): ResponseInterface {
            return array_shift($responses);
        },
        new Request('GET', 'https://fga.example.test/stores'),
        'stores',
    );

    return $handler->sleeps->getArrayCopy();
}

function retryHandlerHttpDate(int $offsetSeconds): string
{
    return gmdate('D, d M Y H:i:s', time() + $offsetSeconds) . ' GMT';
}

describe('RetryHandler', function (): void {
    describe('constructor', function (): void {
        test('creates with default max retries', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $handler = new RapidRetryHandler($circuitBreaker);

            expect($handler)->toBeInstanceOf(AbstractRetryHandler::class);
        });

        test('creates with custom max retries', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $handler = new RapidRetryHandler($circuitBreaker, 5);

            expect($handler)->toBeInstanceOf(AbstractRetryHandler::class);
        });
    });

    describe('executeWithRetry()', function (): void {
        test('returns response on successful first attempt', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $response->method('getStatusCode')->willReturn(200);
            $response->method('getHeaders')->willReturn([]);

            $circuitBreaker->expects(test()->once())
                ->method('shouldRetry')
                ->with('https://api.example.com')
                ->willReturn(true);
            $circuitBreaker->expects(test()->once())
                ->method('recordSuccess')
                ->with('https://api.example.com');

            $requestExecutor = fn () => $response;

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
        });

        test('throws when circuit breaker is open', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);

            $circuitBreaker->expects(test()->once())
                ->method('shouldRetry')
                ->with('https://api.example.com')
                ->willReturn(false);

            $requestExecutor = fn () => $response;

            $handler = new RapidRetryHandler($circuitBreaker);

            expect(fn () => $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com'))
                ->toThrow(NetworkException::class);
        });

        test('retries on 429 status code and succeeds', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(429);
            $failureResponse->method('getHeaders')->willReturn(['retry-after' => ['0']]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(2);
        });

        test('retries on 502 status code', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(502);
            $failureResponse->method('getHeaders')->willReturn([]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(2);
        });

        test('retries on 503 status code with maintenance delay', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(503);
            $failureResponse->method('getHeaders')->willReturn([]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(2);
            expect($handler->sleeps->getArrayCopy())->toBe([5000]);
        });

        test('retries on 504 status code', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(504);
            $failureResponse->method('getHeaders')->willReturn([]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(2);
        });

        test('does not retry on 400 status code', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(400);

            $circuitBreaker->method('shouldRetry')->willReturn(true);

            $requestExecutor = fn () => $failureResponse;

            $handler = new RapidRetryHandler($circuitBreaker);

            expect(fn () => $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com'))
                ->toThrow(NetworkException::class);
        });

        test('does not retry on 404 status code', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(404);

            $circuitBreaker->method('shouldRetry')->willReturn(true);

            $requestExecutor = fn () => $failureResponse;

            $handler = new RapidRetryHandler($circuitBreaker);

            expect(fn () => $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com'))
                ->toThrow(NetworkException::class);
        });

        test('exhausts retries and throws exception', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(429);
            $failureResponse->method('getHeaders')->willReturn(['retry-after' => ['0']]);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordFailure');

            $requestExecutor = fn () => $failureResponse;

            $handler = new RapidRetryHandler($circuitBreaker, 2);

            expect(fn () => $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com'))
                ->toThrow(NetworkException::class);
        });

        test('retries on network exception and succeeds', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $networkException = test()->createMock(NetworkExceptionInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($networkException, $response, &$callCount) {
                ++$callCount;

                if (1 === $callCount) {
                    throw $networkException;
                }

                return $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(2);
        });

        test('throws network exception after max retries', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $networkException = test()->createMock(NetworkExceptionInterface::class);

            $request->method('getMethod')->willReturn('GET');

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordFailure');

            $requestExecutor = function () use ($networkException): void {
                throw $networkException;
            };

            $handler = new RapidRetryHandler($circuitBreaker, 1);

            try {
                $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');
                expect(false)->toBeTrue('Should have thrown an exception');
            } catch (Throwable $e) {
                expect($e)->toBeInstanceOf(NetworkExceptionInterface::class);
            }
        });

        test('does not retry non-network exceptions', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $exception = new RuntimeException('Test exception');

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordFailure');

            $requestExecutor = function () use ($exception): void {
                throw $exception;
            };

            $handler = new RapidRetryHandler($circuitBreaker);

            expect(fn () => $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com'))
                ->toThrow(RuntimeException::class);
        });

        test('respects retry-after header with seconds', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(429);
            $failureResponse->method('getHeaders')->willReturn(['retry-after' => ['2']]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($handler->sleeps->getArrayCopy())->toBe([2000]);
        });

        test('respects retry-after header with HTTP date', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $futureTime = time() + 5;
            $httpDate = gmdate('D, d M Y H:i:s T', $futureTime);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(429);
            $failureResponse->method('getHeaders')->willReturn(['retry-after' => [$httpDate]]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($handler->sleeps)->toHaveCount(1);
            expect($handler->sleeps[0])->toBeGreaterThanOrEqual(3000)->toBeLessThanOrEqual(5000);
        });

        test('respects x-rate-limit-reset header', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $resetTime = time() + 5;

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(429);
            $failureResponse->method('getHeaders')->willReturn(['x-rate-limit-reset' => [(string) $resetTime]]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($handler->sleeps)->toHaveCount(1);
            expect($handler->sleeps[0])->toBeGreaterThanOrEqual(3000)->toBeLessThanOrEqual(5000);
        });

        test('handles invalid retry-after header gracefully', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(429);
            $failureResponse->method('getHeaders')->willReturn(['retry-after' => ['invalid-value']]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(2);
        });

        test('handles case insensitive headers', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(429);
            $failureResponse->method('getHeaders')->willReturn(['Retry-After' => ['1']]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($handler->sleeps->getArrayCopy())->toBe([1000]);
        });

        test('uses fast retry for first network error', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $networkException = test()->createMock(NetworkExceptionInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($networkException, $response, &$callCount) {
                ++$callCount;

                if (1 === $callCount) {
                    throw $networkException;
                }

                return $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($handler->sleeps->getArrayCopy())->toBe([50]);
        });

        test('handles non-idempotent methods conservatively for network errors', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $networkException = test()->createMock(NetworkExceptionInterface::class);

            $request->method('getMethod')->willReturn('POST');
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($networkException, $response, &$callCount) {
                ++$callCount;

                if (1 === $callCount) {
                    throw $networkException;
                }

                return $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(2);
        });

        test('does not retry non-idempotent methods after first network error', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $networkException = test()->createMock(NetworkExceptionInterface::class);

            $request->method('getMethod')->willReturn('POST');

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordFailure');

            $callCount = 0;
            $requestExecutor = function () use ($networkException, &$callCount) {
                ++$callCount;

                if (1 === $callCount) {
                    // Simulate first attempt succeeding to test second failure
                    $response = test()->createMock(ResponseInterface::class);
                    $response->method('getStatusCode')->willReturn(429);
                    $response->method('getHeaders')->willReturn(['retry-after' => ['0']]);

                    return $response;
                }

                throw $networkException;
            };

            $handler = new RapidRetryHandler($circuitBreaker, 3);

            try {
                $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');
                expect(false)->toBeTrue('Should have thrown an exception');
            } catch (Throwable $e) {
                expect($e)->toBeInstanceOf(NetworkExceptionInterface::class);
            }
        });

        test('retries 429 status for non-idempotent methods', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('POST');
            $failureResponse->method('getStatusCode')->willReturn(429);
            $failureResponse->method('getHeaders')->willReturn(['retry-after' => ['0']]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 1 === $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(2);
        });

        test('does not retry 502 status for non-idempotent methods', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('POST');
            $failureResponse->method('getStatusCode')->willReturn(502);

            $circuitBreaker->method('shouldRetry')->willReturn(true);

            $requestExecutor = fn () => $failureResponse;

            $handler = new RapidRetryHandler($circuitBreaker);

            expect(fn () => $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com'))
                ->toThrow(NetworkException::class);
        });

        test('doubles the backoff with each attempt', function (): void {
            $circuitBreaker = test()->createMock(CircuitBreakerInterface::class);
            $request = test()->createMock(RequestInterface::class);
            $response = test()->createMock(ResponseInterface::class);
            $failureResponse = test()->createMock(ResponseInterface::class);

            $request->method('getMethod')->willReturn('GET');
            $failureResponse->method('getStatusCode')->willReturn(502);
            $failureResponse->method('getHeaders')->willReturn([]);
            $response->method('getStatusCode')->willReturn(200);

            $circuitBreaker->method('shouldRetry')->willReturn(true);
            $circuitBreaker->expects(test()->once())->method('recordSuccess');

            $callCount = 0;
            $requestExecutor = function () use ($failureResponse, $response, &$callCount) {
                ++$callCount;

                return 3 > $callCount ? $failureResponse : $response;
            };

            $handler = new RapidRetryHandler($circuitBreaker, 3);
            $result = $handler->executeWithRetry($requestExecutor, $request, 'https://api.example.com');

            expect($result)->toBe($response);
            expect($callCount)->toBe(3);
            expect($handler->sleeps->getArrayCopy())->toBe([100, 200]);
        });
    });
});

describe('RetryHandler delays read from response headers', function (): void {
    test('a Retry-After header gives a bounded delay', function (string $header, int $min, int $max): void {
        $sleeps = retryHandlerSleepsAfter(new Response(429, ['Retry-After' => $header]));

        expect($sleeps)->toHaveCount(1);
        expect($sleeps[0])->toBeGreaterThanOrEqual($min)->toBeLessThanOrEqual($max);
    })->with([
        ['0', 100, 100], ['1', 1000, 1000], ['30', 30000, 30000], ['31', 30000, 30000], ['86400', 30000, 30000],
        ['99999999999999999999', 100, 100], ['-1', 100, 100], ['1.5', 100, 100], ['1e3', 100, 100],
        ['+5', 100, 100], ['soon', 100, 100], ['Sunday, 06-Nov-94 08:49:37 GMT', 100, 100],
        ['Fri, 30 Feb 2027 10:00:00 GMT', 100, 100], ['999999999', 30000, 30000], ['1000000000', 100, 100],
    ]);

    test('a Retry-After with a null byte falls back to the backoff', function (string $header): void {
        $response = test()->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(429);
        $response->method('getHeaders')->willReturn(['Retry-After' => [$header]]);

        expect(retryHandlerSleepsAfter($response))->toBe([100]);
    })->with(["5\0", "a\0b"]);

    test('the backoff for the attempt is the shortest delay a header can give', function (): void {
        $handler = new RapidRetryHandler(new CircuitBreaker, 2);
        $responses = [
            new Response(429, ['Retry-After' => '0']),
            new Response(429, ['Retry-After' => '0']),
            new Response(200),
        ];

        $handler->executeWithRetry(
            static function () use (&$responses): ResponseInterface {
                return array_shift($responses);
            },
            new Request('GET', 'https://fga.example.test/stores'),
            'stores',
        );

        expect($handler->sleeps->getArrayCopy())->toBe([100, 200]);
    });

    test('a Retry-After date gives a bounded delay', function (int $offsetSeconds, int $min, int $max): void {
        $sleeps = retryHandlerSleepsAfter(new Response(429, ['Retry-After' => retryHandlerHttpDate($offsetSeconds)]));

        expect($sleeps)->toHaveCount(1);
        expect($sleeps[0])->toBeGreaterThanOrEqual($min)->toBeLessThanOrEqual($max);
    })->with([
        'ten seconds ahead' => [10, 8000, 10000],
        'in the past' => [-60, 100, 100],
        'a year ahead' => [31536000, 30000, 30000],
    ]);

    test('an X-Rate-Limit-Reset time gives a bounded delay', function (int $offsetSeconds, int $min, int $max): void {
        $header = (string) (time() + $offsetSeconds);
        $sleeps = retryHandlerSleepsAfter(new Response(429, ['X-Rate-Limit-Reset' => $header]));

        expect($sleeps)->toHaveCount(1);
        expect($sleeps[0])->toBeGreaterThanOrEqual($min)->toBeLessThanOrEqual($max);
    })->with([
        'five seconds ahead' => [5, 3000, 5000],
        'an hour ahead' => [3600, 30000, 30000],
        'in the past' => [-60, 100, 100],
    ]);

    test('an unusable X-Rate-Limit-Reset falls back to the backoff', function (string $header): void {
        expect(retryHandlerSleepsAfter(new Response(429, ['X-Rate-Limit-Reset' => $header])))->toBe([100]);
    })->with(['abc', '-5', '1.5', '10000000000', '99999999999999999999']);

    test('an unusable Retry-After leaves the decision to X-Rate-Limit-Reset', function (): void {
        $sleeps = retryHandlerSleepsAfter(new Response(429, [
            'Retry-After' => 'soon',
            'X-Rate-Limit-Reset' => (string) (time() + 3600),
        ]));

        expect($sleeps)->toBe([30000]);
    });

    test('a 503 with an unusable Retry-After keeps the maintenance delay', function (): void {
        expect(retryHandlerSleepsAfter(new Response(503, ['Retry-After' => 'soon'])))->toBe([5000]);
    });

    test('a 503 with a Retry-After of 0 waits for the backoff', function (): void {
        expect(retryHandlerSleepsAfter(new Response(503, ['Retry-After' => '0'])))->toBe([100]);
    });

    test('a 503 with a past X-Rate-Limit-Reset keeps the maintenance delay', function (): void {
        $header = (string) (time() - 60);

        expect(retryHandlerSleepsAfter(new Response(503, ['X-Rate-Limit-Reset' => $header])))->toBe([5000]);
    });
});
