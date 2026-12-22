<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use const PHP_QUERY_RFC1738;

use Nyholm\Psr7\{Response, Stream};
use OpenFGA\Authentication\{AccessTokenInterface, AuthenticationInterface, ClientCredentialAuthentication};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException};
use OpenFGA\Network\{RequestContext, RequestMethod};
use Psr\Http\Message\{ResponseInterface, StreamFactoryInterface, StreamInterface};

// Helper functions for JWT testing in ClientCredentialAuthentication
function createMockResponseForClientCreds(array $data): ResponseInterface
{
    $stream = Stream::create(json_encode($data));

    return new Response(200, [], $stream);
}

function base64url_encodeForClientCreds(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function createValidJwtForClientCreds(array $header, array $payload): string
{
    $headerEncoded = base64url_encodeForClientCreds(json_encode($header));
    $payloadEncoded = base64url_encodeForClientCreds(json_encode($payload));

    // For testing purposes, we don't need a valid signature
    $signature = base64url_encodeForClientCreds('fake_signature');

    return $headerEncoded . '.' . $payloadEncoded . '.' . $signature;
}

describe('ClientCredentialAuthentication', function (): void {
    test('implements AuthenticationInterface', function (): void {
        $auth = new ClientCredentialAuthentication(
            'client_id',
            'client_secret',
            'audience',
            'issuer',
        );

        expect($auth)->toBeInstanceOf(AuthenticationInterface::class);
    });

    test('constructs with required parameters', function (): void {
        $clientId = 'test_client_id';
        $clientSecret = 'test_client_secret';
        $audience = 'https://api.example.com';
        $issuer = 'https://auth.example.com';

        $auth = new ClientCredentialAuthentication(
            $clientId,
            $clientSecret,
            $audience,
            $issuer,
        );

        expect($auth)->toBeInstanceOf(ClientCredentialAuthentication::class);
    });

    test('getRequest returns correct RequestContext', function (): void {
        $clientId = 'test_client_id';
        $clientSecret = 'test_client_secret';
        $audience = 'https://api.example.com';
        $issuer = 'https://auth.example.com';

        $auth = new ClientCredentialAuthentication(
            $clientId,
            $clientSecret,
            $audience,
            $issuer,
        );

        $expectedBody = http_build_query([
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'audience' => $audience,
        ], '', '&', PHP_QUERY_RFC1738);

        $stream = $this->createStub(StreamInterface::class);

        $streamFactory = test()->createMock(StreamFactoryInterface::class);
        $streamFactory->expects(test()->once())
            ->method('createStream')
            ->with($expectedBody)
            ->willReturn($stream);

        $requestContext = $auth->getAuthenticationRequest($streamFactory);

        expect($requestContext)->toBeInstanceOf(RequestContext::class);
        expect($requestContext->getMethod())->toBe(RequestMethod::POST);
        expect($requestContext->getUrl())->toBe('https://auth.example.com/oauth/token');
        expect($requestContext->useApiUrl())->toBe(false);
        expect($requestContext->getBody())->toBe($stream);
        expect($requestContext->getHeaders())->toBe([
            'Accept' => 'application/json',
            'Content-Type' => 'application/x-www-form-urlencoded',
        ]);
    });

    test('special characters in credentials', function (): void {
        $clientId = 'client!@#$%^&*()_+';
        $clientSecret = 'secret{}"\'\\';
        $audience = 'https://api.example.com/v1';
        $issuer = 'https://auth.example.com/oauth';

        $auth = new ClientCredentialAuthentication(
            $clientId,
            $clientSecret,
            $audience,
            $issuer,
        );

        $expectedBody = http_build_query([
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'audience' => $audience,
        ], '', '&', PHP_QUERY_RFC1738);

        $stream = $this->createStub(StreamInterface::class);

        $streamFactory = test()->createMock(StreamFactoryInterface::class);
        $streamFactory->expects(test()->once())
            ->method('createStream')
            ->with($expectedBody)
            ->willReturn($stream);

        $requestContext = $auth->getAuthenticationRequest($streamFactory);

        expect($requestContext)->toBeInstanceOf(RequestContext::class);
    });

    test('empty strings throw TokenRequestFailed', function (): void {
        $auth = new ClientCredentialAuthentication('', '', '', '');

        $streamFactory = test()->createMock(StreamFactoryInterface::class);
        $streamFactory->expects(test()->never())
            ->method('createStream');

        expect(fn () => $auth->getAuthenticationRequest($streamFactory))
            ->toThrow(AuthenticationException::class, 'the client ID is empty');
    });

    test('very long credentials', function (): void {
        $longString = str_repeat('a', 1000);
        $auth = new ClientCredentialAuthentication(
            $longString,
            $longString,
            $longString,
            'https://auth.example.com/' . $longString,
        );

        $expectedBody = http_build_query([
            'grant_type' => 'client_credentials',
            'client_id' => $longString,
            'client_secret' => $longString,
            'audience' => $longString,
        ], '', '&', PHP_QUERY_RFC1738);

        $stream = $this->createStub(StreamInterface::class);

        $streamFactory = test()->createMock(StreamFactoryInterface::class);
        $streamFactory->expects(test()->once())
            ->method('createStream')
            ->with($expectedBody)
            ->willReturn($stream);

        $requestContext = $auth->getAuthenticationRequest($streamFactory);

        expect($requestContext)->toBeInstanceOf(RequestContext::class);
        expect($requestContext->getUrl())->toBe('https://auth.example.com/' . $longString);
    });

    test('returns a request again on a second call while no token is held', function (): void {
        $auth = new ClientCredentialAuthentication(
            'client_id',
            'client_secret',
            'audience',
            'issuer',
        );

        $stream = $this->createStub(StreamInterface::class);

        $streamFactory = test()->createMock(StreamFactoryInterface::class);
        $streamFactory->expects(test()->exactly(2))
            ->method('createStream')
            ->willReturn($stream);

        $request1 = $auth->getAuthenticationRequest($streamFactory);
        $request2 = $auth->getAuthenticationRequest($streamFactory);

        expect($request1)->toBeInstanceOf(RequestContext::class);
        expect($request2)->toBeInstanceOf(RequestContext::class);
    });

    describe('JWT authentication integration', function (): void {
        test('handleAuthenticationResponse stores a JWT whose issuer and audience match the configuration', function (): void {
            $issuer = 'https://auth.example.com';
            $audience = 'https://api.example.com';

            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                $audience,
                $issuer,
            );

            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iss' => $issuer,
                'aud' => $audience,
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
            ];

            $jwtToken = createValidJwtForClientCreds($header, $payload);
            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponseForClientCreds($responseData);

            $auth->handleAuthenticationResponse($response);

            $token = $auth->getToken();
            expect($token)->toBeInstanceOf(AccessTokenInterface::class);
            expect($token->getToken())->toBe($jwtToken);
            expect($token->isExpired())->toBeFalse();
        });

        test('handleAuthenticationResponse stores a JWT whose issuer differs from the configuration', function (): void {
            $expectedIssuer = 'https://auth.example.com';
            $expectedAudience = 'https://api.example.com';

            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                $expectedAudience,
                $expectedIssuer,
            );

            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iss' => 'https://wrong-issuer.com', // Wrong issuer
                'aud' => $expectedAudience,
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
            ];

            $jwtToken = createValidJwtForClientCreds($header, $payload);
            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponseForClientCreds($responseData);

            $auth->handleAuthenticationResponse($response);

            expect($auth->getToken()?->getToken())->toBe($jwtToken);
            expect($auth->getAuthorizationHeader())->toBe('Bearer ' . $jwtToken);
        });

        test('handleAuthenticationResponse stores a JWT whose audience differs from the configuration', function (): void {
            $expectedIssuer = 'https://auth.example.com';
            $expectedAudience = 'https://api.example.com';

            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                $expectedAudience,
                $expectedIssuer,
            );

            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iss' => $expectedIssuer,
                'aud' => 'https://wrong-audience.com', // Wrong audience
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
            ];

            $jwtToken = createValidJwtForClientCreds($header, $payload);
            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponseForClientCreds($responseData);

            $auth->handleAuthenticationResponse($response);

            expect($auth->getToken()?->getToken())->toBe($jwtToken);
            expect($auth->getAuthorizationHeader())->toBe('Bearer ' . $jwtToken);
        });

        test('handleAuthenticationResponse accepts non-JWT tokens', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            $responseData = [
                'access_token' => 'simple_bearer_token',
                'expires_in' => 3600,
            ];

            $response = createMockResponseForClientCreds($responseData);

            $auth->handleAuthenticationResponse($response);

            $token = $auth->getToken();
            expect($token)->toBeInstanceOf(AccessTokenInterface::class);
            expect($token->getToken())->toBe('simple_bearer_token');
        });

        test('getAuthorizationHeader returns Bearer token when available and not expired', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            // Simulate authentication response
            $responseData = [
                'access_token' => 'test_token_123',
                'expires_in' => 3600,
            ];
            $response = createMockResponseForClientCreds($responseData);
            $auth->handleAuthenticationResponse($response);

            $authHeader = $auth->getAuthorizationHeader();
            expect($authHeader)->toBe('Bearer test_token_123');
        });

        test('getAuthorizationHeader returns null when the token arrived expired', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            $responseData = [
                'access_token' => 'expired_token',
                'expires_in' => -3600,
            ];
            $response = createMockResponseForClientCreds($responseData);

            expect(fn () => $auth->handleAuthenticationResponse($response))->toThrow(AuthenticationException::class);
            expect($auth->getAuthorizationHeader())->toBeNull();
        });

        test('clearToken removes stored token and forces re-authentication', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            // First authenticate
            $responseData = [
                'access_token' => 'test_token',
                'expires_in' => 3600,
            ];
            $response = createMockResponseForClientCreds($responseData);
            $auth->handleAuthenticationResponse($response);

            expect($auth->getToken())->not->toBeNull();
            expect($auth->getAuthorizationHeader())->toBe('Bearer test_token');

            // Clear token
            $auth->clearToken();

            expect($auth->getToken())->toBeNull();
            expect($auth->getAuthorizationHeader())->toBeNull();
        });

        test('requiresAuthentication always returns true', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            expect($auth->requiresAuthentication())->toBeTrue();
        });

        test('getAuthenticationRequest returns null when token exists and is not expired', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            // First authenticate
            $responseData = [
                'access_token' => 'valid_token',
                'expires_in' => 3600,
            ];
            $response = createMockResponseForClientCreds($responseData);
            $auth->handleAuthenticationResponse($response);

            $streamFactory = test()->createMock(StreamFactoryInterface::class);
            $streamFactory->expects(test()->never())
                ->method('createStream');

            $request = $auth->getAuthenticationRequest($streamFactory);
            expect($request)->toBeNull();
        });

        test('getAuthenticationRequest builds a new request after the token is cleared', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            $streamFactory = $this->createStub(StreamFactoryInterface::class);
            $streamFactory->method('createStream')
                ->willReturn($this->createStub(StreamInterface::class));

            // Trigger authentication request
            $request1 = $auth->getAuthenticationRequest($streamFactory);
            expect($request1)->toBeInstanceOf(RequestContext::class);

            // Process authentication response
            $responseData = [
                'access_token' => 'new_token',
                'expires_in' => 3600,
            ];
            $response = createMockResponseForClientCreds($responseData);
            $auth->handleAuthenticationResponse($response);

            // Clear token to allow new authentication request
            $auth->clearToken();

            // Should now allow new authentication request
            $request3 = $auth->getAuthenticationRequest($streamFactory);
            expect($request3)->toBeInstanceOf(RequestContext::class);
        });

        test('handleAuthenticationResponse stores a JWT with an array audience claim', function (): void {
            $expectedIssuer = 'https://auth.example.com';
            $expectedAudience = 'https://api.example.com';

            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                $expectedAudience,
                $expectedIssuer,
            );

            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iss' => $expectedIssuer,
                'aud' => [$expectedAudience, 'https://other.example.com'], // Array audience
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
            ];

            $jwtToken = createValidJwtForClientCreds($header, $payload);
            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponseForClientCreds($responseData);

            $auth->handleAuthenticationResponse($response);

            $token = $auth->getToken();
            expect($token)->toBeInstanceOf(AccessTokenInterface::class);
            expect($token->getToken())->toBe($jwtToken);
        });
    });

    describe('token lifetime', function (): void {
        test('a token is not reused past its refresh point', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            $auth->handleAuthenticationResponse(
                createMockResponseForClientCreds(['access_token' => 't', 'expires_in' => 3]),
            );

            expect($auth->getAuthorizationHeader())->toBe('Bearer t');

            sleep(2);

            $streamFactory = $this->createStub(StreamFactoryInterface::class);
            $streamFactory->method('createStream')
                ->willReturn($this->createStub(StreamInterface::class));

            expect($auth->getAuthorizationHeader())->toBeNull();
            expect($auth->getAuthenticationRequest($streamFactory))->toBeInstanceOf(RequestContext::class);
        });

        test('a short-lived token is usable as soon as it arrives', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            $auth->handleAuthenticationResponse(
                createMockResponseForClientCreds(['access_token' => 't', 'expires_in' => 1]),
            );

            expect($auth->getAuthorizationHeader())->toBe('Bearer t');
        });

        test('a token that arrives already expired is rejected', function (int $expiresIn): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            try {
                $auth->handleAuthenticationResponse(
                    createMockResponseForClientCreds(['access_token' => 't', 'expires_in' => $expiresIn]),
                );
                $thrown = null;
            } catch (AuthenticationException $exception) {
                $thrown = $exception;
            }

            expect($thrown)->toBeInstanceOf(AuthenticationException::class);
            expect($thrown->kind())->toBe(AuthenticationError::TokenInvalid);
            expect($auth->getToken())->toBeNull();
        })->with([0, -5]);

        test('clearToken also forgets the refresh point', function (): void {
            $auth = new ClientCredentialAuthentication(
                'client_id',
                'client_secret',
                'https://api.example.com',
                'https://auth.example.com',
            );

            $auth->handleAuthenticationResponse(
                createMockResponseForClientCreds(['access_token' => 't', 'expires_in' => 3600]),
            );
            $auth->clearToken();

            expect($auth->getAuthorizationHeader())->toBeNull();
        });
    });

    describe('debug info', function (): void {
        test('shows the scope and the audience, with null for one that is not sent', function (
            ?string $audience,
            ?string $scope,
        ): void {
            $auth = new ClientCredentialAuthentication('c', 's', $audience, 'https://issuer.example.test', $scope);

            expect($auth->__debugInfo())->toBe([
                'clientId' => 'c',
                'clientSecret' => '[redacted]',
                'audience' => $audience,
                'issuer' => 'https://issuer.example.test',
                'scope' => $scope,
                'token' => null,
            ]);
        })->with([
            'an audience alone' => ['https://api.example.com', null],
            'a scope alone' => [null, 'openfga.read openfga.write'],
        ]);
    });

    describe('token request validation', function (): void {
        test('a blank field throws TokenRequestFailed naming the field', function (array $fields, string $reason): void {
            $auth = new ClientCredentialAuthentication(...$fields);

            $streamFactory = test()->createMock(StreamFactoryInterface::class);
            $streamFactory->expects(test()->never())->method('createStream');

            try {
                $auth->getAuthenticationRequest($streamFactory);
                $thrown = null;
            } catch (AuthenticationException $exception) {
                $thrown = $exception;
            }

            expect($thrown)->toBeInstanceOf(AuthenticationException::class);
            expect($thrown->kind())->toBe(AuthenticationError::TokenRequestFailed);
            expect($thrown->getMessage())->toContain($reason);
        })->with([
            [
                ['clientId' => ' ', 'clientSecret' => 's', 'audience' => 'a', 'issuer' => 'issuer.example.test'],
                'the client ID is empty',
            ],
            [
                ['clientId' => 'c', 'clientSecret' => ' ', 'audience' => 'a', 'issuer' => 'issuer.example.test'],
                'the client secret is empty',
            ],
            [
                ['clientId' => 'c', 'clientSecret' => 's', 'audience' => ' ', 'issuer' => 'issuer.example.test'],
                'the audience is empty',
            ],
            [['clientId' => 'c', 'clientSecret' => 's', 'audience' => 'a', 'issuer' => ' '], 'the issuer is empty'],
        ]);

        test('an issuer that is not an http or https URL throws TokenRequestFailed', function (): void {
            $auth = new ClientCredentialAuthentication('c', 's', 'a', 'ftp://issuer.example.test');

            $streamFactory = test()->createMock(StreamFactoryInterface::class);
            $streamFactory->expects(test()->never())->method('createStream');

            expect(fn () => $auth->getAuthenticationRequest($streamFactory))
                ->toThrow(AuthenticationException::class, 'the issuer is not a valid http or https URL');
        });
    });
});
