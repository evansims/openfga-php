<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use Closure;
use Fiber;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\{
    AuthenticationInterface,
    ClientCredentialAuthentication,
    RenewableAuthenticationInterface,
    TokenAuthentication,
};
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, NetworkError, NetworkException};
use OpenFGA\Network\{RequestContext, RequestManager, RequestMethod};
use OpenFGA\Observability\TelemetryInterface;
use OpenFGA\Requests\ListStoresRequest;
use OpenFGA\Services\{
    AuthenticationService,
    AuthenticationServiceInterface,
    RenewingAuthenticationServiceInterface,
};
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamFactoryInterface};

use function array_fill;
use function array_filter;
use function array_map;
use function array_shift;
use function array_values;
use function count;
use function json_decode;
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

/**
 * Build a strategy of your own that fetches its token from issuer.example.test and can discard it.
 *
 * @return RenewableAuthenticationInterface The strategy, which sends its token with the scheme it was issued for
 */
function renewableStrategy(): RenewableAuthenticationInterface
{
    return new class implements RenewableAuthenticationInterface {
        private ?string $token = null;

        public function clearToken(): void
        {
            $this->token = null;
        }

        public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
        {
            return new RequestContext(RequestMethod::POST, 'https://issuer.example.test/token', useApiUrl: false);
        }

        public function getAuthorizationHeader(): ?string
        {
            return null === $this->token ? null : 'Custom ' . $this->token;
        }

        public function handleAuthenticationResponse(ResponseInterface $response): void
        {
            $this->token = json_decode((string) $response->getBody(), true)['access_token'];
        }

        public function requiresAuthentication(): bool
        {
            return true;
        }
    };
}

/**
 * Build an authentication service of your own that cannot renew its header.
 *
 * @return AuthenticationServiceInterface A service that always gives 'Bearer service'
 */
function plainService(): AuthenticationServiceInterface
{
    return new class implements AuthenticationServiceInterface {
        public function getAuthorizationHeader(
            StreamFactoryInterface $streamFactory,
            ?callable $requestSender = null,
        ): ?string {
            return 'Bearer service';
        }

        public function sendAuthenticationRequest(RequestContext $context, callable $requestSender): ResponseInterface
        {
            return $requestSender($context);
        }
    };
}

/**
 * Build an authentication service of your own that renews its header, or says it cannot.
 *
 * @param  bool                                   $renews Whether renew() replaces the header
 * @return RenewingAuthenticationServiceInterface A service that gives 'Bearer service-1', then 'Bearer service-2' and
 *                                                so on, and lists the headers renew() was given in $refused
 */
function renewingService(bool $renews): RenewingAuthenticationServiceInterface
{
    return new class($renews) implements RenewingAuthenticationServiceInterface {
        /**
         * @var list<string>
         */
        public array $refused = [];

        private int $number = 1;

        public function __construct(private readonly bool $renews)
        {
        }

        public function getAuthorizationHeader(
            StreamFactoryInterface $streamFactory,
            ?callable $requestSender = null,
        ): ?string {
            return 'Bearer service-' . $this->number;
        }

        public function renew(string $refused): bool
        {
            $this->refused[] = $refused;

            if ($this->renews) {
                ++$this->number;
            }

            return $this->renews;
        }

        public function sendAuthenticationRequest(RequestContext $context, callable $requestSender): ResponseInterface
        {
            return $requestSender($context);
        }
    };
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

test('each chunk of a write may renew the token once', function (): void {
    $http = renewalHttp(array_fill(0, 7, apiAnswer(401)));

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
    expect(apiHeaders($http))->toBe([
        'Bearer token-1', 'Bearer token-2',
        'Bearer token-2', 'Bearer token-3',
        'Bearer token-3', 'Bearer token-4',
    ]);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(4);
});

test('the chunks after a renewed token are sent once with it', function (): void {
    $written = RecordingHttpClient::json(200, '{}');
    $http = renewalHttp([apiAnswer(401), $written, $written]);

    $result = $http->client(renewalStrategy())->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1'), tuple('user:anne', 'viewer', 'document:2')),
        transactional: false,
        maxTuplesPerChunk: 1,
    );

    expect($result->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2', 'Bearer token-2']);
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
    'a strategy of your own that is not renewable' => [fn () => new class implements AuthenticationInterface {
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

test('an authentication service passed to the client renews the token', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);
    $client = $http->client(options: ['authenticationService' => new AuthenticationService(renewalStrategy())]);

    expect($client->listStores()->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2']);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(2);
});

test('a request manager built directly renews the token', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);
    $factory = new Psr17Factory;
    $manager = new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 0,
        httpClient: $http,
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
        authenticationService: new AuthenticationService(renewalStrategy()),
    );

    expect($manager->send($manager->request(new ListStoresRequest))->getStatusCode())->toBe(200);
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2']);
});

test('a renewable strategy of your own gets a new token after a 401', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);

    expect($http->client(renewableStrategy())->listStores()->succeeded())->toBeTrue();
    expect(apiHeaders($http))->toBe(['Custom token-1', 'Custom token-2']);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(2);
});

test('a renewing service of your own is given the refused header and asked for the next', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(401), apiAnswer(200)]);
    $service = renewingService(true);

    $error = $http->client(options: ['authenticationService' => $service])->listStores()->err();

    expect($error->kind())->toBe(NetworkError::Unauthenticated);
    expect(apiHeaders($http))->toBe(['Bearer service-1', 'Bearer service-2']);
    expect($service->refused)->toBe(['Bearer service-1']);
});

test('a 401 is not resent when the service says it cannot renew', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);
    $service = renewingService(false);

    $error = $http->client(options: ['authenticationService' => $service])->listStores()->err();

    expect($error->kind())->toBe(NetworkError::Unauthenticated);
    expect(requestsTo($http))->toHaveCount(1);
    expect($service->refused)->toBe(['Bearer service-1']);
});

test('a 401 is not resent for a service of your own without renewal', function (): void {
    $http = renewalHttp([apiAnswer(401), apiAnswer(200)]);

    $error = $http->client(options: ['authenticationService' => plainService()])->listStores()->err();

    expect($error->kind())->toBe(NetworkError::Unauthenticated);
    expect(apiHeaders($http))->toBe(['Bearer service']);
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

test('a second 401 surfaces also after a transient failure between them', function (): void {
    $throttled = RecordingHttpClient::json(429, '{}')->withHeader('Retry-After', '0');
    $http = renewalHttp([apiAnswer(401), $throttled, apiAnswer(401), apiAnswer(200)]);

    $error = $http->client(renewalStrategy(), ['httpMaxRetries' => 3])->listStores()->err();

    expect($error->kind())->toBe(NetworkError::Unauthenticated);
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-2', 'Bearer token-2']);
});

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

test('two Fibers refused with the same token fetch one new token between them', function (): void {
    $refusedLater = static function (): ResponseInterface {
        Fiber::suspend();

        return apiAnswer(401);
    };
    $http = renewalHttp([$refusedLater, $refusedLater, apiAnswer(200), apiAnswer(200)]);
    $client = $http->client(renewalStrategy());
    $call = static fn (): bool => $client->listStores()->succeeded();
    $first = new Fiber($call);
    $second = new Fiber($call);

    $first->start();
    $second->start();
    $first->resume();
    $second->resume();

    expect([$first->getReturn(), $second->getReturn()])->toBe([true, true]);
    expect(apiHeaders($http))->toBe(['Bearer token-1', 'Bearer token-1', 'Bearer token-2', 'Bearer token-2']);
    expect(requestsTo($http, 'issuer.example.test'))->toHaveCount(2);
});
