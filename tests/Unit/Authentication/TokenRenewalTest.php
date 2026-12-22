<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use Closure;
use OpenFGA\Authentication\{AuthenticationInterface, ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, NetworkError, NetworkException};
use OpenFGA\Network\RequestContext;
use OpenFGA\Observability\TelemetryInterface;
use OpenFGA\Services\AuthenticationService;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamFactoryInterface};

use function array_filter;
use function array_map;
use function array_shift;
use function array_values;
use function count;
use function OpenFGA\{tuple, tuples};

/**
 * Build an HTTP client whose issuer hands out token-1, token-2 and so on, and whose API gives scripted answers.
 *
 * @param  list<Closure|ResponseInterface> $answers The API's answers in order; a closure is called with the request
 * @param  ?Closure                        $issuer  Answers a token request, given its 1-based number, or null for the default
 * @return RecordingHttpClient             The recorder
 */
function renewalHttp(array $answers, ?Closure $issuer = null): RecordingHttpClient
{
    $tokens = 0;
    $issuer ??= static fn (int $number): ResponseInterface => RecordingHttpClient::json(
        200,
        '{"access_token":"token-' . $number . '","expires_in":3600}',
    );

    return new RecordingHttpClient(
        static function (RequestInterface $request) use (&$answers, &$tokens, $issuer): ResponseInterface {
            if ('issuer.example.test' === $request->getUri()->getHost()) {
                return $issuer(++$tokens);
            }

            $answer = array_shift($answers) ?? RecordingHttpClient::json(500, '{"message":"no answer left"}');

            return $answer instanceof Closure ? $answer($request) : $answer;
        },
    );
}

/**
 * Build the client credentials strategy the renewal tests use.
 *
 * @return ClientCredentialAuthentication A strategy whose issuer is issuer.example.test
 */
function renewalStrategy(): ClientCredentialAuthentication
{
    return new ClientCredentialAuthentication('client-id', 'SECRET-VALUE', 'audience', 'issuer.example.test');
}

/**
 * Build an API answer.
 *
 * @param  int               $status The HTTP status (for example 401)
 * @return ResponseInterface An empty list of stores for a 200, or else an error
 */
function apiAnswer(int $status): ResponseInterface
{
    return RecordingHttpClient::json(
        $status,
        200 === $status ? '{"stores":[],"continuation_token":""}' : '{"code":"refused","message":"no"}',
    );
}

/**
 * List the requests a recorder sent to one host.
 *
 * @param  RecordingHttpClient    $http The recorder
 * @param  string                 $host The host (for example 'fga.example.test')
 * @return list<RequestInterface> The requests, in order
 */
function requestsTo(RecordingHttpClient $http, string $host = 'fga.example.test'): array
{
    return array_values(array_filter(
        $http->requests,
        static fn (RequestInterface $request): bool => $host === $request->getUri()->getHost(),
    ));
}

/**
 * List the Authorization headers of the API requests a recorder sent.
 *
 * @param  RecordingHttpClient $http The recorder
 * @return list<string>        The headers, in order
 */
function apiHeaders(RecordingHttpClient $http): array
{
    return array_map(
        static fn (RequestInterface $request): string => $request->getHeaderLine('Authorization'),
        requestsTo($http),
    );
}

test('a 401 is answered with a new token and one resend', function (int $maxRetries): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200), apiAnswer(200)]);
    $client = $http->client(renewalStrategy(), ['httpMaxRetries' => $maxRetries]);

    expect($client->listStores()->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2']);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(2);

    expect($client->listStores()->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2', 'Bearer token-2']);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(2);
})->with([0, 3]);

test('a second 401 surfaces as a 401 does', function (int $maxRetries): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(401), apiAnswer(200)]);
    $error = $http->client(renewalStrategy(), ['httpMaxRetries' => $maxRetries])->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unauthenticated);
    expect($error->response()->getStatusCode())->toBe(401);
    expect($error->context()['error'])->toBe('no');
    expect(requestsTo($http))->toHaveCount(2);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(2);
})->with([0, 3]);

test('each call may renew the token once', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(401), apiAnswer(401), apiAnswer(200)]);
    $client = $http->client(renewalStrategy());

    expect($client->listStores()->failed())->toBeTrue();
    expect($client->listStores()->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2', 'Bearer token-2', 'Bearer token-3']);
});

test('a refresh whose token request fails surfaces as a token failure', function (): void {
    $http = renewalHttp(
        [apiAnswer(401), apiAnswer(200)],
        static fn (int $number): ResponseInterface => 2 === $number
            ? RecordingHttpClient::json(401, '{"error":"invalid_client"}')
            : RecordingHttpClient::json(200, '{"access_token":"token-' . $number . '","expires_in":3600}'),
    );
    $client = $http->client(renewalStrategy());
    $error = $client->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($error->getMessage())->toContain('401');
    expect(requestsTo($http))->toHaveCount(1);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(2);

    expect($client->listStores()->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-3']);
});

test('a refused write is resent with the same body', function (bool $transactional): void {
    $bodies = [];
    $answer = static function (int $status) use (&$bodies): Closure {
        return static function (RequestInterface $request) use (&$bodies, $status): ResponseInterface {
            $bodies[] = [$request->getMethod(), (string) $request->getUri(), (string) $request->getBody()];

            return RecordingHttpClient::json($status, '{}');
        };
    };
    $http = renewalHttp([$answer(401), $answer(200)]);

    $result = $http->client(renewalStrategy())->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
        transactional: $transactional,
    );

    expect($result->succeeded())->toBeTrue();
    expect($bodies)->toHaveCount(2);
    expect($bodies[0][0])->toBe('POST');
    expect($bodies[0][2])->toContain('user:anne');
    expect($bodies[1])->toBe($bodies[0]);
})->with([true, false]);

test('a write in several chunks renews the token once', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(401), apiAnswer(401), apiAnswer(401)]);

    $result = $http->client(renewalStrategy())->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(
            tuple('user:anne', 'viewer', 'document:1'),
            tuple('user:anne', 'viewer', 'document:2'),
            tuple('user:anne', 'viewer', 'document:3'),
        ),
        transactional: false,
        maxTuplesPerChunk: 1,
    );

    expect($result->err()->kind())->toBe(NetworkError::Unauthenticated);
    expect(requestsTo($http))->toHaveCount(4);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(2);
});

test('a streamed listing refused with 401 is resent', function (): void {
    $http = renewalHttp([
        apiAnswer(401),
        RecordingHttpClient::json(200, '{"result":{"object":"document:1"}}' . "\n"),
    ]);
    $objects = [];

    $stream = $http->client(renewalStrategy())->streamedListObjects(
        store: 'store-id',
        model: 'model-id',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    )->unwrap();

    foreach ($stream as $streamed) {
        $objects[] = $streamed->getObject();
    }

    expect($objects)->toBe(['document:1']);
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2']);
});

test('a 401 is not resent for an authentication the SDK cannot renew', function (
    ?AuthenticationInterface $authentication,
): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);
    $error = $http->client($authentication, ['httpMaxRetries' => 3])->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unauthenticated);
    expect($http->requests)->toHaveCount(1);
})->with([
    'none' => [null],
    'a pre-shared key' => [fn () => new TokenAuthentication('SECRET-VALUE')],
    'a strategy of your own' => [fn () => new class implements AuthenticationInterface {
        public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
        {
            return null;
        }

        public function getAuthorizationHeader(): ?string
        {
            return 'Bearer custom';
        }

        public function handleAuthenticationResponse(ResponseInterface $response): void
        {
        }

        public function requiresAuthentication(): bool
        {
            return true;
        }
    }],
]);

test('a 401 is not resent when you supply the authentication service', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);
    $strategy = renewalStrategy();
    $client = $http->client($strategy, ['authenticationService' => new AuthenticationService($strategy)]);

    expect($client->listStores()->err()->kind())->toBe(NetworkError::Unauthenticated);
    expect(requestsTo($http))->toHaveCount(1);
});

test('no other refusal renews the token', function (int $status): void {
    $http = renewalHttp([apiAnswer($status), apiAnswer(200)]);

    expect($http->client(renewalStrategy())->listStores()->failed())->toBeTrue();
    expect(requestsTo($http))->toHaveCount(1);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(1);
})->with([400, 403, 404, 500, 503]);

test('a transient failure and a 401 each get their own resend', function (Closure | ResponseInterface $transient): void {
    $http = renewalHttp([$transient, apiAnswer(401), apiAnswer(200)]);
    $client = $http->client(renewalStrategy(), ['httpMaxRetries' => 1]);

    expect($client->listStores()->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-1', 'Bearer token-2']);
})->with('transient failures');

test('a 401 leaves the retries for a transient failure after it', function (Closure | ResponseInterface $transient): void {
    $http = renewalHttp([apiAnswer(401), $transient, $transient, apiAnswer(200)]);
    $client = $http->client(renewalStrategy(), ['httpMaxRetries' => 1]);

    expect($client->listStores()->failed())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2', 'Bearer token-2']);
})->with('transient failures');

dataset('transient failures', [
    'a 429' => [fn () => RecordingHttpClient::json(429, '{}')->withHeader('Retry-After', '0')],
    'a transport error' => [fn () => static fn (RequestInterface $request): never => throw new TransportException($request, 'Connection reset', )],
]);

test('the resend stays inside one pair of events and shows as the last request', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);
    $statuses = [];
    $sent = 0;
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(HttpRequestSentEvent::class, static function () use (&$sent): void {
        ++$sent;
    });
    $dispatcher->addListener(
        HttpResponseReceivedEvent::class,
        static function (HttpResponseReceivedEvent $event) use (&$statuses): void {
            $statuses[] = $event->getResponse()?->getStatusCode();
        },
    );
    $client = $http->client(renewalStrategy(), ['eventDispatcher' => $dispatcher]);

    $client->listStores()->unwrap();

    expect($sent)->toBe(1);
    expect($statuses)->toBe([200]);
    expect($client->getLastRequest()->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect($client->getLastResponse()->getStatusCode())->toBe(200);
});

test('the resend is recorded as a retry with its own HTTP span', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);
    $telemetry = $this->createMock(TelemetryInterface::class);
    $telemetry->expects($this->exactly(4))->method('startHttpRequest');
    $telemetry->expects($this->once())->method('recordRetryAttempt')->with('/stores', 2, 0, 'retry', null);

    $client = $http->client(renewalStrategy(), ['telemetry' => $telemetry]);

    expect($client->listStores()->succeeded())->toBeTrue();
});

test('a call made from an event listener does not use up the renewal of the call around it', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200), apiAnswer(401), apiAnswer(200)]);
    $dispatcher = new EventDispatcher;
    $client = null;
    $nested = null;
    $dispatcher->addListener(
        HttpRequestSentEvent::class,
        static function () use (&$client, &$nested): void {
            if (null === $nested) {
                $nested = false;
                $nested = $client->listStores()->succeeded();
            }
        },
    );
    $client = $http->client(renewalStrategy(), ['eventDispatcher' => $dispatcher]);

    expect($client->listStores()->succeeded())->toBeTrue();
    expect($nested)->toBeTrue();
    expect(count(requestsTo($http)))->toBe(4);
});

test('two calls holding the same refused token fetch one new token between them', function (): void {
    $strategy = renewalStrategy();
    $other = renewalHttp([apiAnswer(200)]);
    $http = renewalHttp([
        static function () use ($strategy): ResponseInterface {
            $strategy->clearToken();
            $strategy->handleAuthenticationResponse(
                RecordingHttpClient::json(200, '{"access_token":"renewed-elsewhere","expires_in":3600}'),
            );

            return apiAnswer(401);
        },
        apiAnswer(200),
    ]);

    expect($http->client($strategy)->listStores()->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer renewed-elsewhere']);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(1);
});
