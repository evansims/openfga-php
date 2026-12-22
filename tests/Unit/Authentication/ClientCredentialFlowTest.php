<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use Closure;
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException};
use OpenFGA\Results\FailureInterface;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use RuntimeException;

use function OpenFGA\{tuple, tuples};

function clientCredentialFlowHttp(?Closure $token = null): RecordingHttpClient
{
    $token ??= static fn (): ResponseInterface => RecordingHttpClient::json(
        200,
        '{"access_token":"tok-1","expires_in":3600,"token_type":"Bearer"}',
    );

    return new RecordingHttpClient(static fn (
        RequestInterface $request,
        int $n,
    ): ResponseInterface => 'fga.example.test' === $request->getUri()->getHost()
        ? RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}')
        : $token($request, $n));
}

function clientCredentialFlowStrategy(array $overrides = []): ClientCredentialAuthentication
{
    return new ClientCredentialAuthentication(...array_merge([
        'clientId' => 'id',
        'clientSecret' => 's3cr3t&=',
        'audience' => 'https://api.example',
        'issuer' => 'issuer.example.test',
    ], $overrides));
}

function clientCredentialFlowJwt(array $header, array $payload): string
{
    $encode = static fn (string $data): string => rtrim(strtr(base64_encode($data), '+/', '-_'), '=');

    return $encode(json_encode($header)) . '.' . $encode(json_encode($payload)) . '.' . $encode('signature');
}

test('fetches a token with a form-encoded request and sends it as a Bearer header', function (): void {
    $http = clientCredentialFlowHttp();
    $http->client(clientCredentialFlowStrategy())->listStores()->unwrap();
    [$token, $api] = $http->requests;

    expect($token->getMethod())->toBe('POST');
    expect((string) $token->getUri())->toBe('https://issuer.example.test/oauth/token');
    expect($token->getHeaderLine('Content-Type'))->toBe('application/x-www-form-urlencoded');
    expect($token->getHeaderLine('Accept'))->toBe('application/json');
    expect($token->hasHeader('Authorization'))->toBeFalse();
    parse_str((string) $token->getBody(), $form);
    expect($form)->toBe(
        [
            'grant_type' => 'client_credentials',
            'client_id' => 'id',
            'client_secret' => 's3cr3t&=',
            'audience' => 'https://api.example',
        ],
    );
    expect($api->getHeaderLine('Authorization'))->toBe('Bearer tok-1');
});

test('the token request carries the audience and the scope only when they are set', function (
    ?string $audience,
    ?string $scope,
    string $sent,
): void {
    $http = clientCredentialFlowHttp();
    $strategy = clientCredentialFlowStrategy(['audience' => $audience, 'scope' => $scope]);
    $http->client($strategy)->listStores()->unwrap();

    expect((string) $http->requests[0]->getBody())
        ->toBe('grant_type=client_credentials&client_id=id&client_secret=s3cr3t%26%3D' . $sent);
    expect($http->requests[1]->getHeaderLine('Authorization'))->toBe('Bearer tok-1');
})->with([
    'an audience alone' => ['https://api.example', null, '&audience=https%3A%2F%2Fapi.example'],
    'a scope alone' => [null, 'openfga.read openfga.write', '&scope=openfga.read+openfga.write'],
    'both' => ['https://api.example', 'openfga.read', '&audience=https%3A%2F%2Fapi.example&scope=openfga.read'],
    'neither' => [null, null, ''],
    'a scope with whitespace around it' => [null, " \topenfga.read  openfga.write\n", '&scope=openfga.read++openfga.write'],
]);

test('reuses the token on later calls', function (): void {
    $http = clientCredentialFlowHttp();
    $client = $http->client(clientCredentialFlowStrategy());

    $client->listStores()->unwrap();
    $client->listStores()->unwrap();
    $client->listStores()->unwrap();

    expect($http->requests)->toHaveCount(4);
    expect((string) $http->requests[0]->getUri())->toBe('https://issuer.example.test/oauth/token');

    foreach ([1, 2, 3] as $index) {
        expect($http->requests[$index]->getHeaderLine('Authorization'))->toBe('Bearer tok-1');
    }
});

test('builds the token URL from the issuer', function (string $issuer, string $url): void {
    $http = clientCredentialFlowHttp();
    $http->client(clientCredentialFlowStrategy(['issuer' => $issuer]))->listStores()->unwrap();

    expect((string) $http->requests[0]->getUri())->toBe($url);
})->with([
    ['https://issuer.example.test', 'https://issuer.example.test/oauth/token'],
    ['https://issuer.example.test/', 'https://issuer.example.test/oauth/token'],
    ['issuer.example.test', 'https://issuer.example.test/oauth/token'],
    ['issuer.example.test:8443/custom', 'https://issuer.example.test:8443/custom'],
    ['https://issuer.example.test/oauth/token', 'https://issuer.example.test/oauth/token'],
    [
        'https://issuer.example.test/realms/acme/protocol/openid-connect/token',
        'https://issuer.example.test/realms/acme/protocol/openid-connect/token',
    ],
    ['https://issuer.example.test/oauth/token?tenant=acme', 'https://issuer.example.test/oauth/token?tenant=acme'],
    ['http://127.0.0.1:8090/default/token', 'http://127.0.0.1:8090/default/token'],
    ['http://mock_oauth:8080/default/token', 'http://mock_oauth:8080/default/token'],
    ['https://münchen.example', 'https://münchen.example/oauth/token'],
    ['https://città.example', 'https://città.example/oauth/token'],
    ["issuer.example.test\f", 'https://issuer.example.test/oauth/token'],
    ['https://issuer.example.test?tenant=acme', 'https://issuer.example.test/oauth/token?tenant=acme'],
]);

test('an invalid issuer fails the call and sends nothing', function (string $issuer): void {
    $http = clientCredentialFlowHttp();
    $result = $http->client(clientCredentialFlowStrategy(['issuer' => $issuer]))->listStores();

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(AuthenticationException::class);
    expect($result->err()->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($http->requests)->toBe([]);
})->with(
    [
        'ftp://issuer.example.test',
        'javascript:alert(1)',
        'https://',
        "issuer.example.test\r\nX-Injected: 1",
        'not a url',
    ],
);

test('an issuer with credentials fails the call and sends nothing', function (string $issuer): void {
    $http = clientCredentialFlowHttp();
    $result = $http->client(clientCredentialFlowStrategy(['issuer' => $issuer]))->listStores();

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(AuthenticationException::class);
    expect($result->err()->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($result->err()->getMessage())->toContain('the issuer must not contain credentials');
    expect($result->err()->getMessage())->not->toContain('pw');
    expect($http->requests)->toBe([]);
})->with(['https://user:pw@issuer.example.test', 'https://user@issuer.example.test/oauth/token']);

test('a blank credential fails the call and sends nothing', function (string $field, string $value, string $reason): void {
    $http = clientCredentialFlowHttp();
    $result = $http->client(clientCredentialFlowStrategy([$field => $value]))->listStores();

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(AuthenticationException::class);
    expect($result->err()->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($result->err()->getMessage())->toContain($reason);
    expect($http->requests)->toBe([]);
})->with([
    ['clientId', '  ', 'the client ID is empty'],
    ['clientSecret', '  ', 'the client secret is empty'],
    ['audience', '  ', 'the audience is empty (pass null to send none)'],
    ['audience', '', 'the audience is empty (pass null to send none)'],
    ['scope', '  ', 'the scope is empty (pass null to send none)'],
    ['scope', '', 'the scope is empty (pass null to send none)'],
    ['issuer', '  ', 'the issuer is empty'],
    ['clientId', "\f", 'the client ID is empty'],
]);

test('an issuer error fails the call and never reaches the API', function (int $status): void {
    $http = clientCredentialFlowHttp(
        static fn (): ResponseInterface => RecordingHttpClient::json(
            $status,
            '{"error":"invalid_client","access_token":"leaked","expires_in":3600}',
        ),
    );
    $error = $http->client(clientCredentialFlowStrategy())->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($error->getMessage())->toContain((string) $status);
    expect($error->request())->toBeNull();
    expect($error->response())->toBeNull();
    expect($error->getPrevious())->toBeNull();
    expect($http->requests)->toHaveCount(1);
})->with([400, 401, 403, 500]);

test('an unreachable issuer fails the call', function (): void {
    $http = clientCredentialFlowHttp(
        static fn (): ResponseInterface => throw new RuntimeException('connection refused'),
    );
    $error = $http->client(clientCredentialFlowStrategy())->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($error->getPrevious())->toBeNull();
    expect($http->requests)->toHaveCount(1);
});

test('an unusable token response fails the call', function (string $body): void {
    $http = clientCredentialFlowHttp(static fn (): ResponseInterface => RecordingHttpClient::json(200, $body));
    $error = $http->client(clientCredentialFlowStrategy())->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenInvalid);
    expect($error->request())->toBeNull();
    expect($error->response())->toBeNull();
    expect($error->getPrevious())->toBeNull();
    expect($http->requests)->toHaveCount(1);
})->with(
    [
        '',
        'not json',
        '<html>502</html>',
        '[]',
        '{}',
        '{"access_token":"t"}',
        '{"access_token":123,"expires_in":3600}',
        '{"access_token":"t","expires_in":"soon"}',
        '{"access_token":"t","expires_in":0}',
        '{"access_token":"t","expires_in":-5}',
        '{"access_token":"","expires_in":3600}',
        '{"access_token":"   ","expires_in":3600}',
        '{"access_token":"t","expires_in":3600,"token_type":"DPoP"}',
        '{"access_token":"t","expires_in":3600,"token_type":1}',
    ],
);

test('accepts a token it cannot read', function (string $token): void {
    $http = clientCredentialFlowHttp(
        static fn (): ResponseInterface => RecordingHttpClient::json(
            200,
            json_encode(['access_token' => $token, 'expires_in' => 3600]),
        ),
    );
    $http->client(clientCredentialFlowStrategy())->listStores()->unwrap();

    expect($http->requests[1]->getHeaderLine('Authorization'))->toBe('Bearer ' . $token);
})->with([
    'opaque' => ['opaque-token'],
    'three opaque segments' => ['a.b.c'],
    'JWT from another issuer' => [
        clientCredentialFlowJwt(
            ['alg' => 'RS256', 'typ' => 'JWT'],
            ['iss' => 'https://other.example/', 'aud' => 'something-else'],
        ),
    ],
    'at+jwt' => [
        clientCredentialFlowJwt(
            ['alg' => 'RS256', 'typ' => 'at+jwt'],
            ['iss' => 'https://issuer.example.test/', 'aud' => 'https://api.example'],
        ),
    ],
    'no typ' => [
        clientCredentialFlowJwt(
            ['alg' => 'RS256', 'kid' => 'k1'],
            ['iss' => 'https://issuer.example.test/', 'aud' => 'https://api.example'],
        ),
    ],
]);

test('the token request stays out of getLastRequest() and the events', function (): void {
    $http = clientCredentialFlowHttp();
    $sent = [];
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(HttpRequestSentEvent::class, function (HttpRequestSentEvent $event) use (&$sent): void {
        $sent[] = (string) $event->getRequest()->getUri();
    });
    $client = $http->client(clientCredentialFlowStrategy(), ['eventDispatcher' => $dispatcher]);
    $client->listStores()->unwrap();

    expect($http->requests)->toHaveCount(2);
    expect($sent)->toBe(['https://fga.example.test/stores']);
    expect((string) $client->getLastRequest()->getUri())->toBe('https://fga.example.test/stores');
});

test('retries the token request on a transport error', function (): void {
    $http = clientCredentialFlowHttp(static fn (RequestInterface $request, int $n): ResponseInterface => 1 === $n
        ? throw new class('connection reset', $request) extends RuntimeException implements NetworkExceptionInterface {
            public function __construct(string $message, private readonly RequestInterface $request)
            {
                parent::__construct($message);
            }

            public function getRequest(): RequestInterface
            {
                return $this->request;
            }
        }
        : RecordingHttpClient::json(200, '{"access_token":"tok-1","expires_in":3600,"token_type":"Bearer"}'));
    $http->client(clientCredentialFlowStrategy(), ['httpMaxRetries' => 2])->listStores()->unwrap();

    expect($http->requests)->toHaveCount(3);
    expect($http->requests[2]->getHeaderLine('Authorization'))->toBe('Bearer tok-1');
});

test('asks the issuer again after a failed token request', function (): void {
    $tokenRequests = 0;
    $http = clientCredentialFlowHttp(static function () use (&$tokenRequests): ResponseInterface {
        ++$tokenRequests;

        return 1 === $tokenRequests
            ? RecordingHttpClient::json(503, '{"error":"temporarily_unavailable"}')
            : RecordingHttpClient::json(200, '{"access_token":"tok-2","expires_in":3600,"token_type":"Bearer"}');
    });
    $client = $http->client(clientCredentialFlowStrategy());

    $first = $client->listStores();

    expect($first)->toBeInstanceOf(FailureInterface::class);
    expect($first->err())->toBeInstanceOf(AuthenticationException::class);
    expect($first->err()->kind())->toBe(AuthenticationError::TokenRequestFailed);

    $client->listStores()->unwrap();

    expect($http->requests)->toHaveCount(3);
    expect((string) $http->requests[1]->getUri())->toBe('https://issuer.example.test/oauth/token');
    expect((string) $http->requests[2]->getUri())->toBe('https://fga.example.test/stores');
    expect($http->requests[2]->getHeaderLine('Authorization'))->toBe('Bearer tok-2');
});

test('a write stops when authentication fails', function (): void {
    $http = clientCredentialFlowHttp(
        static fn (): ResponseInterface => RecordingHttpClient::json(500, '{"error":"server_error"}'),
    );
    $result = $http->client(clientCredentialFlowStrategy())->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(
            tuple('user:a', 'viewer', 'document:1'),
            tuple('user:b', 'viewer', 'document:1'),
            tuple('user:c', 'viewer', 'document:1'),
        ),
        transactional: false,
        maxTuplesPerChunk: 1,
    );

    expect($result)->toBeInstanceOf(FailureInterface::class);
    expect($result->err())->toBeInstanceOf(AuthenticationException::class);
    expect($http->requests)->toHaveCount(1);
    expect((string) $http->requests[0]->getUri())->toBe('https://issuer.example.test/oauth/token');
});
