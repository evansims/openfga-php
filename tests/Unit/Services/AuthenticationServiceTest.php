<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Closure;
use Exception;
use JsonException;
use OpenFGA\Authentication\{
    AccessToken,
    AuthenticationInterface,
    RenewableAuthenticationInterface,
    TokenAuthentication,
};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, ClientThrowable};
use OpenFGA\Network\{RequestContext, RequestMethod};
use OpenFGA\Services\{AuthenticationService, AuthenticationServiceInterface, TelemetryServiceInterface};
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface};
use RuntimeException;
use Throwable;

use function get_debug_type;
use function in_array;
use function is_float;

function stubPendingTokenRequest(MockObject $authentication): void
{
    $authentication->method('getAuthorizationHeader')->willReturn(null);
    $authentication->method('requiresAuthentication')->willReturn(true);
    $authentication
        ->method('getAuthenticationRequest')
        ->willReturn(new RequestContext(RequestMethod::POST, '/oauth/token'));
}

function authenticationServiceFailureOf(Closure $call): AuthenticationException
{
    try {
        $call();
    } catch (AuthenticationException $exception) {
        return $exception;
    }

    throw new RuntimeException('Expected an AuthenticationException');
}

beforeEach(function (): void {
    $this->mockAuthentication = test()->createMock(AuthenticationInterface::class);
    $this->mockTelemetryService = test()->createMock(TelemetryServiceInterface::class);
    $this->mockStreamFactory = $this->createStub(StreamFactoryInterface::class);
    $this->mockResponse = $this->createStub(ResponseInterface::class);

    $this->service = new AuthenticationService(
        $this->mockAuthentication,
        $this->mockTelemetryService,
    );

    $this->serviceWithoutTelemetry = new AuthenticationService($this->mockAuthentication);
    $this->serviceWithoutAuth = new AuthenticationService;
});

describe('AuthenticationService', function (): void {
    it('implements AuthenticationServiceInterface', function (): void {
        $this->mockAuthentication->expects($this->never())->method($this->anything());
        $this->mockTelemetryService->expects($this->never())->method($this->anything());

        expect($this->service)->toBeInstanceOf(AuthenticationServiceInterface::class);
    });

    describe('getAuthorizationHeader', function (): void {
        it('returns null when no authentication is configured', function (): void {
            $this->mockAuthentication->expects($this->never())->method($this->anything());
            $this->mockTelemetryService->expects($this->never())->method($this->anything());

            $result = $this->serviceWithoutAuth->getAuthorizationHeader($this->mockStreamFactory);

            expect($result)->toBeNull();
        });

        it('returns cached header when available', function (): void {
            $cachedHeader = 'Bearer cached-token';

            $this->mockAuthentication
                ->expects(test()->once())
                ->method('getAuthorizationHeader')
                ->willReturn($cachedHeader);

            $this->mockTelemetryService->expects(test()->never())->method('recordAuthenticationEvent');

            $result = $this->service->getAuthorizationHeader($this->mockStreamFactory);

            expect($result)->toBe($cachedHeader);
        });

        it('returns null when the strategy does not require authentication', function (): void {
            $this->mockAuthentication->method('getAuthorizationHeader')->willReturn(null);
            $this->mockAuthentication->method('requiresAuthentication')->willReturn(false);
            $this->mockAuthentication->expects(test()->never())->method('getAuthenticationRequest');
            $this->mockTelemetryService->expects(test()->never())->method('recordAuthenticationEvent');

            expect($this->service->getAuthorizationHeader($this->mockStreamFactory))->toBeNull();
        });

        it('throws TokenExpired when a TokenAuthentication holds an expired AccessToken', function (): void {
            $this->mockAuthentication->expects($this->never())->method($this->anything());
            $this->mockTelemetryService->expects($this->never())->method($this->anything());

            $service = new AuthenticationService(new TokenAuthentication(new AccessToken('abc', time() - 1)));

            $exception = authenticationServiceFailureOf(
                fn () => $service->getAuthorizationHeader($this->mockStreamFactory),
            );

            expect($exception->kind())->toBe(AuthenticationError::TokenExpired)
                ->and($exception->request())->toBeNull()
                ->and($exception->response())->toBeNull()
                ->and($exception->getPrevious())->toBeNull();
        });

        it('throws TokenInvalid when there is no header and no token request', function (): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $this->mockAuthentication->method('getAuthorizationHeader')->willReturn(null);
            $this->mockAuthentication->method('requiresAuthentication')->willReturn(true);
            $this->mockAuthentication
                ->expects(test()->once())
                ->method('getAuthenticationRequest')
                ->with($this->mockStreamFactory)
                ->willReturn(null);

            $exception = authenticationServiceFailureOf(
                fn () => $this->service->getAuthorizationHeader($this->mockStreamFactory),
            );

            expect($exception->kind())->toBe(AuthenticationError::TokenInvalid)
                ->and($exception->request())->toBeNull()
                ->and($exception->response())->toBeNull()
                ->and($exception->getPrevious())->toBeNull();
        });

        it('throws TokenRequestFailed when a token request exists but no sender is given', function (): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $this->mockAuthentication->method('getAuthorizationHeader')->willReturn(null);
            $this->mockAuthentication->method('requiresAuthentication')->willReturn(true);
            $this->mockAuthentication
                ->expects(test()->once())
                ->method('getAuthenticationRequest')
                ->with($this->mockStreamFactory)
                ->willReturn(new RequestContext(RequestMethod::POST, '/oauth/token'));

            $exception = authenticationServiceFailureOf(
                fn () => $this->service->getAuthorizationHeader($this->mockStreamFactory),
            );

            expect($exception->kind())->toBe(AuthenticationError::TokenRequestFailed)
                ->and($exception->context())->toBe(['reason' => 'no request sender is available'])
                ->and($exception->request())->toBeNull()
                ->and($exception->response())->toBeNull()
                ->and($exception->getPrevious())->toBeNull();
        });

        it('rethrows an AuthenticationException from getAuthenticationRequest', function (): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $thrown = AuthenticationError::TokenInvalid->exception(context: ['message' => 'client_id is blank']);

            $this->mockAuthentication->method('getAuthorizationHeader')->willReturn(null);
            $this->mockAuthentication->method('requiresAuthentication')->willReturn(true);
            $this->mockAuthentication
                ->expects($this->once())
                ->method('getAuthenticationRequest')
                ->willThrowException($thrown);

            $exception = authenticationServiceFailureOf(
                fn () => $this->service->getAuthorizationHeader($this->mockStreamFactory, fn () => $this->mockResponse),
            );

            expect($exception)->toBe($thrown);
        });

        it('rethrows an AuthenticationException from the request sender', function (): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $thrown = AuthenticationError::TokenRequestFailed->exception(context: ['reason' => 'issuer is not a URL']);

            stubPendingTokenRequest($this->mockAuthentication);
            $this->mockAuthentication->expects(test()->never())->method('handleAuthenticationResponse');

            $exception = authenticationServiceFailureOf(fn () => $this->service->getAuthorizationHeader(
                $this->mockStreamFactory,
                static function () use ($thrown): never {
                    throw $thrown;
                },
            ));

            expect($exception)->toBe($thrown);
        });

        it('throws TokenRequestFailed and records the failure kind when the request sender throws', function (): void {
            stubPendingTokenRequest($this->mockAuthentication);
            $this->mockAuthentication->expects(test()->never())->method('handleAuthenticationResponse');

            $this->mockTelemetryService
                ->expects(test()->once())
                ->method('recordAuthenticationEvent')
                ->with(
                    'auth_failure',
                    false,
                    $this->callback(fn ($duration) => is_float($duration) && 0 <= $duration),
                    $this->callback(
                        fn ($attrs) => 'token_request_failed' === $attrs['error']
                        && ! in_array('Connection refused', $attrs, true),
                    ),
                );

            $exception = authenticationServiceFailureOf(fn () => $this->service->getAuthorizationHeader(
                $this->mockStreamFactory,
                static function (): never {
                    throw new Exception('Connection refused');
                },
            ));

            expect($exception->kind())->toBe(AuthenticationError::TokenRequestFailed)
                ->and($exception->context())->toBe(['reason' => 'Connection refused'])
                ->and($exception->getMessage())->toBe('Could not obtain an access token: Connection refused')
                ->and($exception->request())->toBeNull()
                ->and($exception->response())->toBeNull()
                ->and($exception->getPrevious())->toBeNull();
        });

        it('records one auth_failure for a failure before the token request', function (
            string $step,
            string $error,
        ): void {
            $thrown = new RuntimeException('the vault rejected SECRET-VALUE');

            if ('header' === $step) {
                $this->mockAuthentication
                    ->expects($this->once())
                    ->method('getAuthorizationHeader')
                    ->willThrowException($thrown);
            } else {
                $this->mockAuthentication->expects($this->once())->method('getAuthorizationHeader')->willReturn(null);
                $this->mockAuthentication->method('requiresAuthentication')->willReturn(true);
                $this->mockAuthentication->method('getAuthenticationRequest')->willReturnCallback(
                    static fn (): ?RequestContext => match ($step) {
                        'request' => throw $thrown,
                        'missing' => null,
                        default => new RequestContext(RequestMethod::POST, '/oauth/token'),
                    },
                );
            }

            $this->mockTelemetryService
                ->expects(test()->once())
                ->method('recordAuthenticationEvent')
                ->with(
                    'auth_failure',
                    false,
                    $this->callback(fn ($duration) => is_float($duration) && 0 <= $duration),
                    ['strategy' => get_debug_type($this->mockAuthentication), 'error' => $error],
                );

            try {
                $this->service->getAuthorizationHeader($this->mockStreamFactory);
                $caught = null;
            } catch (Throwable $throwable) {
                $caught = $throwable;
            }

            if (RuntimeException::class === $error) {
                expect($caught)->toBe($thrown);
            } else {
                expect($caught)->toBeInstanceOf(ClientThrowable::class)
                    ->and($caught->kind()->value)->toBe($error);
            }
        })->with([
            'getAuthorizationHeader() throws' => ['header', RuntimeException::class],
            'getAuthenticationRequest() throws' => ['request', RuntimeException::class],
            'no header and no token request' => ['missing', 'token_invalid'],
            'no request sender' => ['sender', 'token_request_failed'],
        ]);

        it('throws TokenRequestFailed when the request sender returns no response', function (): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            stubPendingTokenRequest($this->mockAuthentication);
            $this->mockAuthentication->expects(test()->never())->method('handleAuthenticationResponse');

            $exception = authenticationServiceFailureOf(
                fn () => $this->service->getAuthorizationHeader(
                    $this->mockStreamFactory,
                    static fn (): string => 'not a response',
                ),
            );

            expect($exception->kind())->toBe(AuthenticationError::TokenRequestFailed)
                ->and($exception->context())->toBe(['reason' => 'the request sender returned no response'])
                ->and($exception->request())->toBeNull()
                ->and($exception->response())->toBeNull()
                ->and($exception->getPrevious())->toBeNull();
        });

        it('throws TokenRequestFailed when the issuer answers outside 200-299', function (int $status): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $this->mockResponse->method('getStatusCode')->willReturn($status);
            stubPendingTokenRequest($this->mockAuthentication);
            $this->mockAuthentication->expects(test()->never())->method('handleAuthenticationResponse');

            $exception = authenticationServiceFailureOf(
                fn () => $this->service->getAuthorizationHeader($this->mockStreamFactory, fn () => $this->mockResponse),
            );

            expect($exception->kind())->toBe(AuthenticationError::TokenRequestFailed)
                ->and($exception->context())->toBe(['reason' => "the issuer answered with status {$status}"])
                ->and($exception->request())->toBeNull()
                ->and($exception->response())->toBeNull()
                ->and($exception->getPrevious())->toBeNull();
        })->with([199, 300, 302, 401, 503]);

        it('accepts any status from 200 to 299 from the issuer', function (int $status): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $this->mockResponse->method('getStatusCode')->willReturn($status);
            $this->mockAuthentication
                ->method('getAuthorizationHeader')
                ->willReturnOnConsecutiveCalls(null, 'Bearer issued-token');
            $this->mockAuthentication->method('requiresAuthentication')->willReturn(true);
            $this->mockAuthentication
                ->method('getAuthenticationRequest')
                ->willReturn(new RequestContext(RequestMethod::POST, '/oauth/token'));
            $this->mockAuthentication
                ->expects(test()->once())
                ->method('handleAuthenticationResponse')
                ->with($this->mockResponse);

            $header = $this->service->getAuthorizationHeader($this->mockStreamFactory, fn () => $this->mockResponse);

            expect($header)->toBe('Bearer issued-token');
        })->with([200, 204, 299]);

        it('rethrows an AuthenticationException from handleAuthenticationResponse', function (): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $thrown = AuthenticationError::TokenInvalid->exception(
                context: ['message' => 'expires_in must be positive'],
            );

            $this->mockResponse->method('getStatusCode')->willReturn(200);
            stubPendingTokenRequest($this->mockAuthentication);
            $this->mockAuthentication
                ->expects($this->once())
                ->method('handleAuthenticationResponse')
                ->willThrowException($thrown);

            $exception = authenticationServiceFailureOf(
                fn () => $this->service->getAuthorizationHeader($this->mockStreamFactory, fn () => $this->mockResponse),
            );

            expect($exception)->toBe($thrown);
        });

        it('throws TokenInvalid when handleAuthenticationResponse throws anything else', function (): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $this->mockResponse->method('getStatusCode')->willReturn(200);
            stubPendingTokenRequest($this->mockAuthentication);
            $this->mockAuthentication
                ->expects($this->once())
                ->method('handleAuthenticationResponse')
                ->willThrowException(new JsonException('Syntax error'));

            $exception = authenticationServiceFailureOf(
                fn () => $this->service->getAuthorizationHeader($this->mockStreamFactory, fn () => $this->mockResponse),
            );

            expect($exception->kind())->toBe(AuthenticationError::TokenInvalid)
                ->and($exception->context())->toBe(['message' => 'Syntax error'])
                ->and($exception->getMessage())->toBe('Syntax error')
                ->and($exception->request())->toBeNull()
                ->and($exception->response())->toBeNull()
                ->and($exception->getPrevious())->toBeNull();
        });

        it('throws TokenInvalid when there is still no header after handling the response', function (): void {
            $this->mockTelemetryService->expects($this->once())->method('recordAuthenticationEvent');

            $this->mockResponse->method('getStatusCode')->willReturn(200);
            stubPendingTokenRequest($this->mockAuthentication);
            $this->mockAuthentication
                ->expects(test()->once())
                ->method('handleAuthenticationResponse')
                ->with($this->mockResponse);

            $exception = authenticationServiceFailureOf(
                fn () => $this->service->getAuthorizationHeader($this->mockStreamFactory, fn () => $this->mockResponse),
            );

            expect($exception->kind())->toBe(AuthenticationError::TokenInvalid)
                ->and($exception->context())->toBe([])
                ->and($exception->request())->toBeNull()
                ->and($exception->response())->toBeNull()
                ->and($exception->getPrevious())->toBeNull();
        });

        it('returns token after successful authentication request', function (): void {
            $requestContext = new RequestContext(RequestMethod::POST, '/oauth/token');
            $requestSender = fn ($context) => $this->mockResponse;

            $this->mockResponse->method('getStatusCode')->willReturn(200);
            $this->mockAuthentication->method('requiresAuthentication')->willReturn(true);
            $this->mockAuthentication
                ->expects(test()->once())
                ->method('handleAuthenticationResponse')
                ->with($this->mockResponse);

            $this->mockAuthentication
                ->expects(test()->exactly(2))
                ->method('getAuthorizationHeader')
                ->willReturnOnConsecutiveCalls(null, 'Bearer new-token');

            $this->mockAuthentication
                ->expects(test()->once())
                ->method('getAuthenticationRequest')
                ->with($this->mockStreamFactory)
                ->willReturn($requestContext);

            $this->mockTelemetryService
                ->expects(test()->once())
                ->method('recordAuthenticationEvent');

            $result = $this->service->getAuthorizationHeader($this->mockStreamFactory, $requestSender);

            expect($result)->toBe('Bearer new-token');
        });

        it('works without telemetry service', function (): void {
            $this->mockTelemetryService->expects($this->never())->method($this->anything());

            $cachedHeader = 'Bearer no-telemetry-token';

            $this->mockAuthentication
                ->expects(test()->once())
                ->method('getAuthorizationHeader')
                ->willReturn($cachedHeader);

            $result = $this->serviceWithoutTelemetry->getAuthorizationHeader($this->mockStreamFactory);

            expect($result)->toBe($cachedHeader);
        });
    });

    describe('renew', function (): void {
        it('discards the token while the strategy still offers the refused header', function (string $offered): void {
            $this->mockAuthentication->expects($this->never())->method($this->anything());
            $this->mockTelemetryService->expects($this->never())->method($this->anything());
            $strategy = $this->createMock(RenewableAuthenticationInterface::class);
            $strategy->method('getAuthorizationHeader')->willReturn($offered);
            $strategy->expects($this->once())->method('clearToken');

            expect((new AuthenticationService($strategy))->renew('Bearer token-1'))->toBeTrue();
        })->with([
            'as it was sent' => ['Bearer token-1'],
            'with spaces the PSR-7 library trimmed' => [" Bearer token-1 \t"],
        ]);

        it('keeps the token when the refused one was replaced or discarded already', function (?string $offered): void {
            $this->mockAuthentication->expects($this->never())->method($this->anything());
            $this->mockTelemetryService->expects($this->never())->method($this->anything());
            $strategy = $this->createMock(RenewableAuthenticationInterface::class);
            $strategy->method('getAuthorizationHeader')->willReturn($offered);
            $strategy->expects($this->never())->method('clearToken');

            expect((new AuthenticationService($strategy))->renew('Bearer token-1'))->toBeTrue();
        })->with([
            'replaced' => ['Bearer token-2'],
            'discarded' => [null],
        ]);

        it('declines without a renewable strategy', function (): void {
            $this->mockAuthentication->expects($this->never())->method($this->anything());
            $this->mockTelemetryService->expects($this->never())->method($this->anything());

            expect($this->service->renew('Bearer token-1'))->toBeFalse();
            expect($this->serviceWithoutAuth->renew('Bearer token-1'))->toBeFalse();
        });
    });

    describe('sendAuthenticationRequest', function (): void {
        it('sends request and records successful telemetry', function (): void {
            $this->mockAuthentication->expects($this->never())->method($this->anything());

            $requestContext = new RequestContext(RequestMethod::POST, '/oauth/token');
            $requestSender = function ($context) use ($requestContext) {
                expect($context)->toBe($requestContext);

                return $this->mockResponse;
            };

            // Expect successful telemetry recording
            $this->mockTelemetryService
                ->expects(test()->once())
                ->method('recordAuthenticationEvent')
                ->with(
                    'auth_http_request',
                    true,
                    $this->callback(fn ($duration) => is_float($duration) && 0 <= $duration),
                    $this->callback(fn ($attrs) => 'POST' === $attrs['method'] && '/oauth/token' === $attrs['url']),
                );

            $result = $this->service->sendAuthenticationRequest($requestContext, $requestSender);

            expect($result)->toBe($this->mockResponse);
        });

        it('records failed telemetry and rethrows exception', function (): void {
            $this->mockAuthentication->expects($this->never())->method($this->anything());

            $requestContext = new RequestContext(RequestMethod::POST, '/oauth/token');
            $exception = new Exception('Request failed');
            $requestSender = function ($context) use ($exception): void {
                throw $exception;
            };

            // Expect failed telemetry recording
            $this->mockTelemetryService
                ->expects(test()->once())
                ->method('recordAuthenticationEvent')
                ->with(
                    'auth_http_request',
                    false,
                    $this->callback(fn ($duration) => is_float($duration) && 0 <= $duration),
                    $this->callback(
                        fn ($attrs) => 'POST' === $attrs['method']
                        && '/oauth/token' === $attrs['url']
                        && Exception::class === $attrs['error'],
                    ),
                );

            expect(fn () => $this->service->sendAuthenticationRequest($requestContext, $requestSender))
                ->toThrow(Exception::class, 'Request failed');
        });

        it('works without telemetry service', function (): void {
            $this->mockAuthentication->expects($this->never())->method($this->anything());
            $this->mockTelemetryService->expects($this->never())->method($this->anything());

            $requestContext = new RequestContext(RequestMethod::GET, '/auth');
            $requestSender = fn ($context) => $this->mockResponse;

            $result = $this->serviceWithoutTelemetry->sendAuthenticationRequest($requestContext, $requestSender);

            expect($result)->toBe($this->mockResponse);
        });
    });
});
