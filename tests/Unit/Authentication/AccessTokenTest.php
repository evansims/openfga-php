<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use const PHP_INT_MAX;

use JsonException;
use Nyholm\Psr7\{Response, Stream};
use OpenFGA\Authentication\{AccessToken, AccessTokenInterface};
use OpenFGA\Exceptions\{SerializationError, SerializationException};
use OpenFGA\Messages;
use Psr\Http\Message\ResponseInterface;

use function strlen;

// Helper functions for JWT testing
function createMockResponse(array $data): ResponseInterface
{
    $stream = Stream::create(json_encode($data));

    return new Response(200, [], $stream);
}

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function createValidJwt(array $header, array $payload): string
{
    $headerEncoded = base64url_encode(json_encode($header));
    $payloadEncoded = base64url_encode(json_encode($payload));

    // For testing purposes, we don't need a valid signature
    $signature = base64url_encode('fake_signature');

    return $headerEncoded . '.' . $payloadEncoded . '.' . $signature;
}

describe('AccessToken', function (): void {
    test('implements AccessTokenInterface', function (): void {
        $token = new AccessToken('token123', time() + 3600);

        expect($token)->toBeInstanceOf(AccessTokenInterface::class);
    });

    test('constructs with required parameters', function (): void {
        $tokenValue = 'access_token_123';
        $expiresAt = time() + 3600;

        $token = new AccessToken($tokenValue, $expiresAt);

        expect($token->getToken())->toBe($tokenValue);
        expect($token->getExpires())->toBe($expiresAt);
        expect($token->getScope())->toBeNull();
    });

    test('constructs with scope', function (): void {
        $tokenValue = 'access_token_123';
        $expiresAt = time() + 3600;
        $scope = 'read write';

        $token = new AccessToken($tokenValue, $expiresAt, $scope);

        expect($token->getToken())->toBe($tokenValue);
        expect($token->getExpires())->toBe($expiresAt);
        expect($token->getScope())->toBe($scope);
    });

    test('toString returns token value', function (): void {
        $tokenValue = 'access_token_123';
        $token = new AccessToken($tokenValue, time() + 3600);

        expect((string) $token)->toBe($tokenValue);
    });

    test('isExpired returns false for future expiration', function (): void {
        $token = new AccessToken('token', time() + 3600); // 1 hour from now

        expect($token->isExpired())->toBeFalse();
    });

    test('isExpired returns true for past expiration', function (): void {
        $token = new AccessToken('token', time() - 3600); // 1 hour ago

        expect($token->isExpired())->toBeTrue();
    });

    test('isExpired returns true for current time', function (): void {
        $currentTime = time();
        $token = new AccessToken('token', $currentTime);

        // At exact expiration time the token should be considered expired
        expect($token->isExpired())->toBeTrue();

        // One second before expiration the token is still valid
        $validToken = new AccessToken('token', $currentTime + 1);
        expect($validToken->isExpired())->toBeFalse();
    });

    test('fromResponse parses valid response', function (): void {
        $responseData = [
            'access_token' => 'test_token_123',
            'expires_in' => 3600,
            'scope' => 'read write',
        ];

        $stream = Stream::create(json_encode($responseData));

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        $beforeTime = time();
        $token = AccessToken::fromResponse($response);
        $afterTime = time();

        expect($token)->toBeInstanceOf(AccessToken::class);
        expect($token->getToken())->toBe('test_token_123');
        expect($token->getExpires())->toBeGreaterThanOrEqual($beforeTime + 3600);
        expect($token->getExpires())->toBeLessThanOrEqual($afterTime + 3600);
        expect($token->getScope())->toBe('read write');
    });

    test('fromResponse handles response without scope', function (): void {
        $responseData = [
            'access_token' => 'test_token_456',
            'expires_in' => 7200,
        ];

        $stream = Stream::create(json_encode($responseData));

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        $token = AccessToken::fromResponse($response);

        expect($token->getToken())->toBe('test_token_456');
        expect($token->getScope())->toBeNull();
    });

    test('fromResponse throws on invalid JSON', function (): void {
        $stream = Stream::create('invalid json');

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        AccessToken::fromResponse($response);
    })->throws(JsonException::class);

    test('fromResponse throws on non-array response', function (): void {
        $stream = Stream::create('"not an array"');

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        AccessToken::fromResponse($response);
    })->throws(SerializationException::class, trans(Messages::AUTH_INVALID_RESPONSE_FORMAT));

    test('fromResponse throws on missing access_token', function (): void {
        $responseData = [
            'expires_in' => 3600,
        ];

        $stream = Stream::create(json_encode($responseData));

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        AccessToken::fromResponse($response);
    })->throws(SerializationException::class, trans(Messages::AUTH_MISSING_REQUIRED_FIELDS));

    test('fromResponse throws on missing expires_in', function (): void {
        $responseData = [
            'access_token' => 'test_token',
        ];

        $stream = Stream::create(json_encode($responseData));

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        AccessToken::fromResponse($response);
    })->throws(SerializationException::class, trans(Messages::AUTH_MISSING_REQUIRED_FIELDS));

    test('fromResponse throws on non-string access_token', function (): void {
        $responseData = [
            'access_token' => 123,
            'expires_in' => 3600,
        ];

        $stream = Stream::create(json_encode($responseData));

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        AccessToken::fromResponse($response);
    })->throws(SerializationException::class, trans(Messages::AUTH_ACCESS_TOKEN_MUST_BE_STRING));

    test('fromResponse throws on a blank access_token', function (string $accessToken): void {
        AccessToken::fromResponse(createMockResponse(['access_token' => $accessToken, 'expires_in' => 3600]));
    })->with(['', '   ', "\t\n\x0C"])->throws(
        SerializationException::class,
        trans(Messages::AUTH_MISSING_REQUIRED_FIELDS),
    );

    test('fromResponse throws on non-integer expires_in', function (): void {
        $responseData = [
            'access_token' => 'test_token',
            'expires_in' => '3600',
        ];

        $stream = Stream::create(json_encode($responseData));

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        AccessToken::fromResponse($response);
    })->throws(SerializationException::class, trans(Messages::AUTH_EXPIRES_IN_MUST_BE_INTEGER));

    test('fromResponse accepts a bearer token_type in any case, and a response without one', function (array $type): void {
        $token = AccessToken::fromResponse(createMockResponse(['access_token' => 't', 'expires_in' => 60, ...$type]));

        expect($token->getToken())->toBe('t');
    })->with([
        'Bearer' => [['token_type' => 'Bearer']],
        'bearer' => [['token_type' => 'bearer']],
        'BEARER' => [['token_type' => 'BEARER']],
        'missing' => [[]],
    ]);

    test('fromResponse rejects any other token_type and names it', function (mixed $type, string $shown): void {
        $response = createMockResponse(['access_token' => 't', 'expires_in' => 60, 'token_type' => $type]);

        try {
            AccessToken::fromResponse($response);
        } catch (SerializationException $exception) {
        }

        expect($exception ?? null)->toBeInstanceOf(SerializationException::class);
        expect($exception->kind())->toBe(SerializationError::InvalidItemType);
        expect($exception->getMessage())->toBe(trans(Messages::AUTH_UNSUPPORTED_TOKEN_TYPE, ['type' => $shown]));
    })->with([
        'DPoP' => ['DPoP', 'DPoP'],
        'MAC' => ['mac', 'mac'],
        'padded' => [' Bearer', ' Bearer'],
        'empty' => ['', ''],
        'control characters' => ["DPoP\n\x1B[31m", 'DPoP%0A%1B[31m'],
        'a long type' => [str_repeat('x', 20_000), str_repeat('x', 8_192)],
        'an integer' => [1, 'int'],
        'a list' => [['Bearer'], 'array'],
        'null' => [null, 'null'],
    ]);

    test('fromResponse limits expires_in to 24 hours', function (int $expiresIn, int $lifetime): void {
        $before = time();
        $token = AccessToken::fromResponse(createMockResponse(['access_token' => 't', 'expires_in' => $expiresIn]));
        $after = time();

        expect($token->getExpires())->toBeGreaterThanOrEqual($before + $lifetime);
        expect($token->getExpires())->toBeLessThanOrEqual($after + $lifetime);
    })->with([
        'under the limit' => [86_399, 86_399],
        'the limit' => [86_400, 86_400],
        'over the limit' => [86_401, 86_400],
        'far over the limit' => [999_999_999_999, 86_400],
        'the largest integer' => [PHP_INT_MAX, 86_400],
    ]);

    test('fromResponse handles non-string scope gracefully', function (): void {
        $responseData = [
            'access_token' => 'test_token',
            'expires_in' => 3600,
            'scope' => 123, // Invalid type
        ];

        $stream = Stream::create(json_encode($responseData));

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getBody')
            ->willReturn($stream);

        $token = AccessToken::fromResponse($response);

        expect($token->getScope())->toBeNull();
    });

    test('handles empty scope string', function (): void {
        $token = new AccessToken('token', time() + 3600, '');

        expect($token->getScope())->toBe('');
    });

    test('fromResponse rejects a token response larger than 1 MiB', function (): void {
        $prefix = '{"access_token":"';
        $suffix = '","expires_in":3600}';
        $body = $prefix . str_repeat('a', 1_048_577 - strlen($prefix) - strlen($suffix)) . $suffix;

        expect(strlen($body))->toBe(1_048_577);

        expect(fn () => AccessToken::fromResponse(new Response(200, [], $body)))
            ->toThrow(function (SerializationException $exception): void {
                expect($exception->kind())->toBe(SerializationError::Response);
                expect($exception->context()['message'])->toContain('1048576');
            });
    });

    test('fromResponse accepts a token response of exactly 1 MiB', function (): void {
        $prefix = '{"access_token":"';
        $suffix = '","expires_in":3600}';
        $tokenValue = str_repeat('a', 1_048_576 - strlen($prefix) - strlen($suffix));
        $body = $prefix . $tokenValue . $suffix;

        expect(strlen($body))->toBe(1_048_576);
        expect(AccessToken::fromResponse(new Response(200, [], $body))->getToken())->toBe($tokenValue);
    });

    describe('tokens that look like JWTs', function (): void {
        test('fromResponse accepts a JWT whose issuer and audience match', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iss' => 'https://auth.example.com',
                'aud' => 'https://api.example.com',
                'exp' => $currentTime + 3600,
                'nbf' => $currentTime - 60,
                'iat' => $currentTime,
            ];

            $jwtToken = createValidJwt($header, $payload);
            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse(
                $response,
                'https://auth.example.com',
                'https://api.example.com',
            );

            expect($token)->toBeInstanceOf(AccessToken::class);
            expect($token->getToken())->toBe($jwtToken);
        });

        test('fromResponse accepts a JWT with an array audience', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iss' => 'https://auth.example.com',
                'aud' => ['https://api.example.com', 'https://other.example.com'],
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
            ];

            $jwtToken = createValidJwt($header, $payload);
            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse(
                $response,
                'https://auth.example.com',
                'https://api.example.com',
            );

            expect($token)->toBeInstanceOf(AccessToken::class);
        });

        test('fromResponse accepts non-JWT tokens', function (): void {
            $responseData = [
                'access_token' => 'simple_bearer_token',
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse(
                $response,
                'https://auth.example.com',
                'https://api.example.com',
            );

            expect($token)->toBeInstanceOf(AccessToken::class);
            expect($token->getToken())->toBe('simple_bearer_token');
        });

        test('fromResponse accepts tokens with two segments', function (): void {
            $responseData = [
                'access_token' => 'invalid.jwt',
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);
            expect($token)->toBeInstanceOf(AccessToken::class);
        });

        test('fromResponse accepts tokens with four segments', function (): void {
            $invalidJwt = 'header.payload.signature.extra';

            $responseData = [
                'access_token' => $invalidJwt,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);
            expect($token)->toBeInstanceOf(AccessToken::class);
        });

        test('fromResponse accepts a JWT with an unexpected typ header', function (): void {
            $header = ['typ' => 'INVALID', 'alg' => 'HS256']; // Invalid typ
            $payload = ['exp' => time() + 3600];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT missing header fields', function (): void {
            $header = ['typ' => 'JWT']; // Missing alg
            $payload = ['exp' => time() + 3600];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT whose exp claim has passed', function (): void {
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'exp' => time() - 3600, // Expired 1 hour ago
                'iat' => time() - 7200,
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT that is not yet valid', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'nbf' => $currentTime + 3600, // Not valid for 1 hour
                'exp' => $currentTime + 7200,
                'iat' => $currentTime,
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT issued in the future beyond clock skew', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iat' => $currentTime + 400, // 400 seconds in future (beyond 300s skew)
                'exp' => $currentTime + 3600,
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse allows JWT with future issued at time within clock skew', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iat' => $currentTime + 200, // 200 seconds in future (within 300s skew)
                'exp' => $currentTime + 3600,
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token)->toBeInstanceOf(AccessToken::class);
        });

        test('fromResponse accepts a JWT from another issuer', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iss' => 'https://wrong-issuer.com',
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse(
                $response,
                'https://auth.example.com', // Expected issuer
                null,
            );

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT with no issuer when one is expected', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
                // Missing 'iss' claim
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse(
                $response,
                'https://auth.example.com', // Expected issuer
                null,
            );

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT for another audience', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'aud' => 'https://wrong-audience.com',
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse(
                $response,
                null,
                'https://api.example.com', // Expected audience
            );

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT with no audience when one is expected', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'exp' => $currentTime + 3600,
                'iat' => $currentTime,
                // Missing 'aud' claim
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse(
                $response,
                null,
                'https://api.example.com', // Expected audience
            );

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts three segments that do not decode', function (): void {
            // Create a JWT with valid base64url characters but invalid content
            $invalidJwt = 'invalidheader123.invalidpayload456.invalidsignature789';

            $responseData = [
                'access_token' => $invalidJwt,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT with malformed JSON in the header', function (): void {
            $invalidHeader = base64url_encode('{invalid json}');
            $validPayload = base64url_encode(json_encode(['exp' => time() + 3600]));
            $invalidJwt = $invalidHeader . '.' . $validPayload . '.signature';

            $responseData = [
                'access_token' => $invalidJwt,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT with malformed JSON in the payload', function (): void {
            $validHeader = base64url_encode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
            $invalidPayload = base64url_encode('{invalid json}');
            $invalidJwt = $validHeader . '.' . $invalidPayload . '.signature';

            $responseData = [
                'access_token' => $invalidJwt,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT with a non-numeric exp claim', function (): void {
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'exp' => 'invalid', // Should be numeric
                'iat' => time(),
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT with a non-numeric nbf claim', function (): void {
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'nbf' => 'invalid', // Should be numeric
                'exp' => time() + 3600,
                'iat' => time(),
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT with a non-numeric iat claim', function (): void {
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iat' => 'invalid', // Should be numeric
                'exp' => time() + 3600,
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts a JWT with a non-string issuer claim', function (): void {
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'iss' => 123, // Should be string
                'exp' => time() + 3600,
                'iat' => time(),
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse(
                $response,
                'https://auth.example.com',
                null,
            );

            expect($token->getToken())->toBe($responseData['access_token']);
        });

        test('fromResponse accepts JWT with float timestamp claims', function (): void {
            $currentTime = time();
            $header = ['typ' => 'JWT', 'alg' => 'HS256'];
            $payload = [
                'exp' => (float) ($currentTime + 3600),
                'nbf' => (float) ($currentTime - 60),
                'iat' => (float) $currentTime,
            ];
            $jwtToken = createValidJwt($header, $payload);

            $responseData = [
                'access_token' => $jwtToken,
                'expires_in' => 3600,
            ];

            $response = createMockResponse($responseData);

            $token = AccessToken::fromResponse($response);

            expect($token)->toBeInstanceOf(AccessToken::class);
        });
    });
});
