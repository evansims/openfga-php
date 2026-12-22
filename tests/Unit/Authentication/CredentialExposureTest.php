<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use const JSON_THROW_ON_ERROR;

use Closure;
use InvalidArgumentException;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Authentication\{
    AccessToken,
    AccessTokenInterface,
    AuthenticationInterface,
    ClientCredentialAuthentication,
    TokenAuthentication,
};
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent, OperationCompletedEvent};
use OpenFGA\Exceptions\{
    AuthenticationError,
    AuthenticationException,
    ClientThrowable,
    ConfigurationException,
    NetworkException,
};
use OpenFGA\Network\{
    HttpClientInterface,
    HttpUrl,
    PsrHttpClient,
    RequestContext,
    RequestManager,
    RequestManagerFactory,
    RequestManagerInterface,
    RequestMethod,
    RequestRedactor,
};
use OpenFGA\Requests\{ListStoresRequest, RequestInterface as ClientRequestInterface};
use OpenFGA\Responses\StreamedListObjectsResponse;
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Services\{AuthenticationService, EventAwareTelemetryService, HttpService, HttpServiceInterface};
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};
use ReflectionParameter;
use RuntimeException;
use SensitiveParameter;
use SensitiveParameterValue;
use Throwable;
use TypeError;

use function array_filter;
use function array_key_last;
use function array_values;
use function count;
use function preg_match;
use function spl_object_id;
use function str_contains;
use function substr_count;

/**
 * Build an HTTP client that answers every call, and the test issuer's token request, with success.
 *
 * @return RecordingHttpClient A recorder whose issuer at issuer.example.test hands out 'FETCHED-TOKEN'
 */
function credentialHttp(): RecordingHttpClient
{
    return new RecordingHttpClient(static function (RequestInterface $request): ResponseInterface {
        if ('issuer.example.test' === $request->getUri()->getHost()) {
            return RecordingHttpClient::json(200, '{"access_token":"FETCHED-TOKEN","expires_in":3600}');
        }

        return RecordingHttpClient::json(200, '{"stores":[]}');
    });
}

/**
 * Build an HTTP client that fails every request with a message quoting the full request URL, as Symfony's does.
 *
 * @return RecordingHttpClient A recorder that throws a TransportException for every request
 */
function unresolvableHttp(): RecordingHttpClient
{
    return new RecordingHttpClient(static function (RequestInterface $request): never {
        $message = 'Could not resolve host for "' . $request->getUri() . '".';

        throw new TransportException($request, $message);
    });
}

/**
 * Build a client on a recording HTTP client and make one successful call with it.
 *
 * @param  AuthenticationInterface $authentication The strategy the client authenticates with
 * @param  RecordingHttpClient     $http           The HTTP client that answers the call
 * @return Client                  The client, after listStores() succeeded
 */
function calledClient(AuthenticationInterface $authentication, RecordingHttpClient $http): Client
{
    $client = $http->client($authentication);

    expect($client->listStores()->succeeded())->toBeTrue();

    return $client;
}

/**
 * Name the credentials a dump shows.
 *
 * @param  string       $dump What a dumper printed
 * @return list<string> Each of the test secret and the fetched token, alone or after 'Bearer ', that the dump shows
 */
function shownCredentials(string $dump): array
{
    return array_values(array_filter(
        ['SECRET-VALUE', 'FETCHED-TOKEN', 'Bearer SECRET-VALUE', 'Bearer FETCHED-TOKEN'],
        static fn (string $credential): bool => str_contains($dump, $credential),
    ));
}

/**
 * Count the places a dump shows the recording HTTP client as an object rather than by name.
 *
 * Client::__debugInfo() names the HTTP client as a string, which var_dump() and dump() print in
 * quotes and print_r() prints after "=>". Any other appearance of the class name is the object.
 *
 * @param  string $dumper The dumper's name, as dumpsOf() keys it (for example 'print_r')
 * @param  string $dump   What the dumper printed
 * @return int    How many times the class name appears other than as that string
 */
function httpClientObjectsShown(string $dumper, string $dump): int
{
    $named = 'print_r' === $dumper ? '=> ' . RecordingHttpClient::class . "\n" : '"' . RecordingHttpClient::class . '"';

    return substr_count($dump, RecordingHttpClient::class) - substr_count($dump, $named);
}

/**
 * Reach the request manager a client built, through its private HTTP service.
 *
 * @param  Client         $client The client, after a call
 * @return RequestManager The request manager its HTTP service sends through
 */
function requestManagerOf(Client $client): RequestManager
{
    $httpService = Closure::bind(fn (): HttpServiceInterface => $this->getHttpService(), $client, Client::class)();
    $manager = Closure::bind(
        fn (): RequestManagerInterface => $this->requestManager,
        $httpService,
        HttpService::class,
    )();

    expect($manager)->toBeInstanceOf(RequestManager::class);

    return $manager;
}

/**
 * Reach the HTTP client wrapper a request manager sends through.
 *
 * @param  RequestManager      $manager The request manager
 * @return HttpClientInterface The wrapper around its PSR-18 client, built on first use
 */
function httpClientWrapperOf(RequestManager $manager): HttpClientInterface
{
    return Closure::bind(
        fn (): HttpClientInterface => $this->getHttpClientWrapper(),
        $manager,
        RequestManager::class,
    )();
}

dataset('strategies holding a credential', [
    'a string token' => [fn () => new TokenAuthentication('SECRET-VALUE'), 'Bearer SECRET-VALUE'],
    'a token object' => [
        fn () => new TokenAuthentication(new AccessToken('SECRET-VALUE', time() + 3600)),
        'Bearer SECRET-VALUE',
    ],
    'client credentials that have fetched a token' => [
        fn () => new ClientCredentialAuthentication('id', 'SECRET-VALUE', 'aud', 'https://issuer.example.test'),
        'Bearer FETCHED-TOKEN',
    ],
]);

/**
 * Build an access token of the caller's own that keeps its value in a plain property.
 *
 * @return AccessTokenInterface A token whose value is 'SECRET-VALUE' and that expires in a minute
 */
function ownAccessToken(): AccessTokenInterface
{
    return new class(time() + 60) implements AccessTokenInterface {
        private string $token = 'SECRET-VALUE';

        public function __construct(private readonly int $expires)
        {
        }

        public function __toString(): string
        {
            return $this->token;
        }

        public static function fromResponse(
            ResponseInterface $response,
            ?string $expectedIssuer = null,
            ?string $expectedAudience = null,
        ): AccessTokenInterface {
            throw new LogicException('Not used by these tests.');
        }

        public function getExpires(): int
        {
            return $this->expires;
        }

        public function getScope(): ?string
        {
            return null;
        }

        public function getToken(): string
        {
            return $this->token;
        }

        public function isExpired(): bool
        {
            return $this->expires <= time();
        }
    };
}

/**
 * Build an HTTP client wrapper of the caller's own that keeps the test secret in a public property.
 *
 * @return HttpClientInterface A wrapper whose public $secret is 'SECRET-VALUE' and that answers with an empty
 *                             store list
 */
function ownHttpClientWrapper(): HttpClientInterface
{
    return new class implements HttpClientInterface {
        public string $secret = 'SECRET-VALUE';

        public function send(RequestInterface $request): ResponseInterface
        {
            return RecordingHttpClient::json(200, '{"stores":[]}');
        }
    };
}

/**
 * Build an HTTP service of the caller's own that reports each request it sends with its real Authorization header.
 *
 * Each send() builds a new request carrying 'Authorization: Bearer SECRET-VALUE' and keeps it in a
 * SensitiveParameterValue, so the service itself shows the header to no dumper. getLastRequest()
 * returns null until the first send().
 *
 * @return HttpServiceInterface A service that answers every request with an empty store list
 */
function ownHttpService(): HttpServiceInterface
{
    return new class implements HttpServiceInterface {
        private ?SensitiveParameterValue $lastRequest = null;

        public function getLastRequest(): ?RequestInterface
        {
            $request = $this->lastRequest?->getValue();

            return $request instanceof RequestInterface ? $request : null;
        }

        public function getLastResponse(): ?ResponseInterface
        {
            return null;
        }

        public function send(ClientRequestInterface $request): ResponseInterface
        {
            $this->lastRequest = new SensitiveParameterValue(
                (new Psr17Factory)
                    ->createRequest('GET', 'https://fga.example.test/stores')
                    ->withHeader('Authorization', 'Bearer SECRET-VALUE'),
            );

            return RecordingHttpClient::json(200, '{"stores":[]}');
        }
    };
}

/**
 * Build an authentication strategy of the caller's own that hands out a fixed Authorization header.
 *
 * @param  string                  $header The header value to hand out (for example "Bearer SECRET-VALUE\n")
 * @return AuthenticationInterface A strategy that never requests a token
 */
function ownAuthentication(string $header): AuthenticationInterface
{
    return new class($header) implements AuthenticationInterface {
        public function __construct(private readonly string $header)
        {
        }

        public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): ?RequestContext
        {
            return null;
        }

        public function getAuthorizationHeader(): ?string
        {
            return $this->header;
        }

        public function handleAuthenticationResponse(ResponseInterface $response): void
        {
        }

        public function requiresAuthentication(): bool
        {
            return true;
        }
    };
}

/**
 * Collect what an exception carries, without the frames of the test runner.
 *
 * Dumping the exception itself reaches the runner's state through its frames, so a test dumps
 * these parts instead. The stack trace is cut after the first frame called from this file.
 *
 * @param  Throwable   $error The exception a test caught, or the error of a Failure
 * @return list<mixed> The message, then the context, request and response of an SDK exception, then the previous
 *                     exception and the stack trace up to and including the first frame called from this file
 */
function exceptionParts(Throwable $error): array
{
    $frames = [];

    foreach ($error->getTrace() as $frame) {
        $frames[] = $frame;

        if (__FILE__ === ($frame['file'] ?? null)) {
            break;
        }
    }

    expect(__FILE__ === ($frames[array_key_last($frames)]['file'] ?? null))->toBeTrue();

    $sdkParts = $error instanceof ClientThrowable
        ? [$error->context(), $error->request(), $error->response()]
        : [];

    return [$error->getMessage(), ...$sdkParts, $error->getPrevious(), $frames];
}

/**
 * Build a request of the caller's own whose context carries an Authorization header.
 *
 * The request keeps the header value in a SensitiveParameterValue, as the SDK keeps its own credentials, so the
 * request object in a stack trace does not show it.
 *
 * @param  string                 $name  The header name the context uses, such as 'Authorization' or 'authorization'
 * @param  string                 $value The header value the context carries, such as 'Bearer CTX-OK'
 * @return ClientRequestInterface A request for GET /stores whose context carries that header
 */
function requestWithOwnAuthorization(string $name, #[SensitiveParameter] string $value): ClientRequestInterface
{
    return new readonly class($name, new SensitiveParameterValue($value)) implements ClientRequestInterface {
        public function __construct(
            private string $name,
            private SensitiveParameterValue $value,
        ) {
        }

        public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
        {
            $headers = [$this->name => $this->value->getValue()];

            return new RequestContext(RequestMethod::GET, '/stores', headers: $headers);
        }
    };
}

/**
 * Build a request manager on the test HTTP client and the PSR-17 factories of nyholm/psr7.
 *
 * @param  string|null    $authorizationHeader The static Authorization header, or null for none
 * @return RequestManager A manager for https://fga.example.test that does not retry and has no authentication service
 */
function staticHeaderManager(#[SensitiveParameter] ?string $authorizationHeader): RequestManager
{
    $factory = new Psr17Factory;

    return new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 0,
        authorizationHeader: $authorizationHeader,
        httpClient: credentialHttp(),
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
    );
}

test('the request-sent payload redacts credential headers', function (string $name): void {
    $request = (new Psr17Factory)->createRequest(
        'POST',
        'https://fga.example.test/stores/s/check',
    )->withHeader($name, 'SECRET-VALUE')->withHeader('Content-Type', 'application/json');
    $event = new HttpRequestSentEvent($request, 'check');

    expect(json_encode($event->getPayload()))->not->toContain('SECRET-VALUE');
    expect($event->getPayload()['headers']['Content-Type'])->toBe(['application/json']);
    expect($event->getRequest()->getHeaderLine($name))->toBe('[redacted]');
})->with(['Authorization', 'authorization', 'Proxy-Authorization', 'Cookie']);

test('event payloads show the URI without its query string', function (string $event): void {
    $request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores?continuation_token=TOKEN');
    $event = HttpRequestSentEvent::class === $event
        ? new HttpRequestSentEvent($request, 'listStores')
        : new HttpResponseReceivedEvent($request, operation: 'listStores');

    expect($event->getPayload()['uri'])->toBe('https://fga.example.test/stores');
    expect($event->getRequest()->getUri()->getQuery())->toBe('continuation_token=TOKEN');
})->with([HttpRequestSentEvent::class, HttpResponseReceivedEvent::class]);

test('requests the SDK hands back carry no credential', function (int $status): void {
    $handedBack = [];
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(HttpRequestSentEvent::class, function (HttpRequestSentEvent $event) use (
        &$handedBack,
    ): void {
        $handedBack[] = $event->getRequest();
    });
    $dispatcher->addListener(HttpResponseReceivedEvent::class, function (HttpResponseReceivedEvent $event) use (
        &$handedBack,
    ): void {
        $handedBack[] = $event->getRequest();
    });
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json($status, '{"stores":[]}'));
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), ['eventDispatcher' => $dispatcher]);

    $result = $client->listStores();
    $handedBack[] = $client->getLastRequest();

    expect($http->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');
    $http->requests = [];

    if (200 !== $status) {
        $handedBack[] = $result->err()->request();
        expect(print_r($result->err(), true))->not->toContain('SECRET-VALUE');
    }

    expect(count($handedBack))->toBe(200 === $status ? 3 : 4);

    foreach ($handedBack as $request) {
        expect($request->getHeaderLine('Authorization'))->toBe('[redacted]');
    }
})->with([200, 500]);

test('a client dumped after a call does not print its credential', function (): void {
    $factory = new Psr17Factory;
    $client = new Client(
        url: 'https://fga.example.test',
        authentication: new TokenAuthentication('SECRET-VALUE'),
        httpClient: new class implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                return RecordingHttpClient::json(200, '{"stores":[]}');
            }
        },
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
    );

    expect($client->listStores()->succeeded())->toBeTrue();
    expect(print_r($client, true))->not->toContain('SECRET-VALUE');
    ob_start();
    var_dump($client);
    expect(ob_get_clean())->not->toContain('SECRET-VALUE');
});

test('a client dumped after a call shows no credential in any dumper', function (
    AuthenticationInterface $authentication,
): void {
    $client = calledClient($authentication, credentialHttp());

    foreach (dumpsOf($client, export: false) as $dumper => $dump) {
        expect(shownCredentials($dump))->toBe([], $dumper);
    }
})->with('strategies holding a credential');

test('a client dumped after a call does not show its HTTP client', function (): void {
    $http = credentialHttp();
    $client = calledClient(new TokenAuthentication('SECRET-VALUE'), $http);
    $dumps = dumpsOf($client, export: false);

    expect($http->requests)->toHaveCount(1);
    expect($http->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');

    foreach ($dumps as $dumper => $dump) {
        expect(httpClientObjectsShown($dumper, $dump))->toBe(0, $dumper);
        expect(str_contains($dump, 'Bearer '))->toBeFalse($dumper);

        foreach ($http->requests as $request) {
            $id = spl_object_id($request);

            expect(preg_match('/#' . $id . ' \(|\{#' . $id . '\b/', $dump))->toBe(0, $dumper);
        }
    }

    foreach (['var_dump', 'print_r', 'dump'] as $dumper) {
        expect(substr_count($dumps[$dumper], RecordingHttpClient::class))->toBeGreaterThan(0, $dumper);
    }

    expect(substr_count($dumps['array cast'], RecordingHttpClient::class))->toBe(0);
});

test('the objects the client builds show no credential either', function (object $subject): void {
    foreach (dumpsOf($subject, export: false) as $dumper => $dump) {
        expect(shownCredentials($dump))->toBe([], $dumper);
        expect(substr_count($dump, RecordingHttpClient::class))->toBe(0, $dumper);
    }
})->with([
    'the request manager reached from the client' => fn () => requestManagerOf(
        calledClient(new TokenAuthentication('SECRET-VALUE'), credentialHttp()),
    ),
    'the PsrHttpClient reached from the client' => fn () => httpClientWrapperOf(requestManagerOf(
        calledClient(new TokenAuthentication('SECRET-VALUE'), credentialHttp()),
    )),
    'a request manager factory given the client\'s HTTP client and wrapper' => function (): RequestManagerFactory {
        $http = credentialHttp();
        $factory = new Psr17Factory;
        $wrapper = httpClientWrapperOf(requestManagerOf(calledClient(new TokenAuthentication('SECRET-VALUE'), $http)));

        return new RequestManagerFactory(
            url: 'https://fga.example.test',
            authorizationHeader: null,
            httpClient: $http,
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
            httpResponseFactory: $factory,
            telemetry: null,
            httpClientWrapper: $wrapper,
        );
    },
    'a request manager built with a static header, after a call' => function (): RequestManager {
        $factory = new Psr17Factory;
        $manager = new RequestManager(
            url: 'https://fga.example.test',
            maxRetries: 0,
            authorizationHeader: 'Bearer SECRET-VALUE',
            httpClient: credentialHttp(),
            httpResponseFactory: $factory,
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
        );

        expect($manager->send($manager->request(new ListStoresRequest))->getStatusCode())->toBe(200);

        return $manager;
    },
    'a request manager factory built with a static header' => function (): RequestManagerFactory {
        $factory = new Psr17Factory;

        return new RequestManagerFactory(
            url: 'https://fga.example.test',
            authorizationHeader: 'Bearer SECRET-VALUE',
            httpClient: credentialHttp(),
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
            httpResponseFactory: $factory,
            telemetry: null,
        );
    },
]);

test('an exception from a failed call shows no credential and no HTTP client', function (string $failure): void {
    $http = new RecordingHttpClient(static function (RequestInterface $request) use ($failure): ResponseInterface {
        if ('transport' === $failure) {
            throw new TransportException($request, 'connection reset');
        }

        return RecordingHttpClient::json(500, '{"code":"internal_error","message":"boom"}');
    });
    $error = $http->client(new TokenAuthentication('SECRET-VALUE'))->listStores()->err();

    expect($http->requests)->toHaveCount(1);
    expect($http->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');

    foreach (dumpsOf(exceptionParts($error), export: false) as $dumper => $dump) {
        expect(shownCredentials($dump))->toBe([], $dumper);
        expect(str_contains($dump, 'Bearer '))->toBeFalse($dumper);
        expect(httpClientObjectsShown($dumper, $dump))->toBe(0, $dumper);
    }
})->with([
    'after a 500' => 'status',
    'after a transport error' => 'transport',
]);

test('a client still sends its credential after being dumped', function (
    AuthenticationInterface $authentication,
    string $header,
): void {
    $http = credentialHttp();
    $client = calledClient($authentication, $http);

    dumpsOf($client, export: false);

    expect($client->listStores()->succeeded())->toBeTrue();

    $sent = $http->requests[array_key_last($http->requests)];

    expect($sent->getUri()->getHost())->toBe('fga.example.test');
    expect($sent->getHeaderLine('Authorization'))->toBe($header);
})->with('strategies holding a credential');

test('the retry strategy and telemetry receive a redacted request', function (): void {
    $strategy = new RecordingRetryStrategy;
    $telemetry = new MockTelemetry;
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"stores":[]}'));
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), [
        'httpMaxRetries' => 1,
        'retryStrategy' => $strategy,
        'telemetry' => $telemetry,
    ]);

    expect($client->listStores()->succeeded())->toBeTrue();
    expect($strategy->configs)->toHaveCount(1);
    expect($telemetry->httpRequests)->toHaveCount(1);

    $config = $strategy->configs[0];

    expect($config)->not->toHaveKey('endpoint');
    expect($config['request']->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect($telemetry->httpRequests[0]->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect(print_r($config, true))->not->toContain('SECRET-VALUE');
});

test('a token request reaches the retry strategy and telemetry without its body', function (): void {
    $strategy = new RecordingRetryStrategy;
    $telemetry = new MockTelemetry;
    $http = new RecordingHttpClient(fn (RequestInterface $request) => 'issuer.example.test' === $request->getUri()->getHost()
        ? RecordingHttpClient::json(200, '{"access_token":"t","expires_in":3600}')
        : RecordingHttpClient::json(200, '{"stores":[]}'));
    $client = $http->client(new ClientCredentialAuthentication(
        'id',
        'SECRET-VALUE',
        'aud',
        'https://issuer.example.test',
    ), [
        'httpMaxRetries' => 1,
        'retryStrategy' => $strategy,
        'telemetry' => $telemetry,
    ]);

    expect($client->listStores()->succeeded())->toBeTrue();
    expect($http->requests)->toHaveCount(2);
    expect($http->requests[0]->getUri()->getHost())->toBe('issuer.example.test');
    expect((string) $http->requests[0]->getBody())->toContain('SECRET-VALUE');

    $received = [...array_column($strategy->configs, 'request'), ...$telemetry->httpRequests];

    expect($received)->toHaveCount(4);

    foreach ($received as $request) {
        expect((string) $request->getBody())->not->toContain('SECRET-VALUE');
    }
});

test('every dumper but var_dump and print_r shows a plain private property', function (): void {
    $dumps = dumpsOf(new class {
        private string $token = 'SECRET-VALUE';

        public function __debugInfo(): array
        {
            return ['token' => '[redacted]'];
        }
    });

    expect(leakingDumpers($dumps))->toBe(['dump', 'array cast', 'var_export']);
});

test('no dumper shows a value held in a SensitiveParameterValue', function (): void {
    $dumps = dumpsOf(new class {
        private SensitiveParameterValue $token;

        public function __construct()
        {
            $this->token = new SensitiveParameterValue('SECRET-VALUE');
        }
    });

    expect($dumps)->toHaveKeys(['var_dump', 'print_r', 'dump', 'array cast', 'var_export']);
    expect(leakingDumpers($dumps))->toBe([]);
});

test('dumping an authentication object does not print its secret', function (object $subject): void {
    expect(leakingDumpers(dumpsOf($subject)))->toBe([]);
})->with([
    fn () => new TokenAuthentication('SECRET-VALUE'),
    fn () => new TokenAuthentication(new AccessToken('SECRET-VALUE', time() + 60)),
    fn () => new TokenAuthentication(ownAccessToken()),
    fn () => new AccessToken('SECRET-VALUE', time() + 60),
    fn () => new ClientCredentialAuthentication('id', 'SECRET-VALUE', 'aud', 'iss'),
    fn () => new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'https://user:SECRET-VALUE@auth.example'),
    function (): ClientCredentialAuthentication {
        $authentication = new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'iss');
        $authentication->handleAuthenticationResponse(
            RecordingHttpClient::json(200, '{"access_token":"SECRET-VALUE","expires_in":3600}'),
        );

        return $authentication;
    },
    fn () => (new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}')))->client(
        new TokenAuthentication('SECRET-VALUE'),
    ),
]);

test('var_dump() and print_r() name a token object of your own by its class only', function (): void {
    $own = ownAccessToken();
    $strategy = new TokenAuthentication($own);
    $dumps = dumpsOf($strategy);

    foreach (['var_dump', 'print_r'] as $dumper) {
        expect($dumps[$dumper])->toContain(get_debug_type($own))->toContain(AccessTokenInterface::class . '@anonymous');
        expect($dumps[$dumper])->not->toContain("\0")->not->toContain('.php');
        expect($dumps[$dumper])->not->toContain('SECRET-VALUE');
        expect($dumps[$dumper])->not->toContain('expires');
    }

    expect($strategy->getAuthorizationHeader())->toBe('Bearer SECRET-VALUE');
    expect($strategy->getToken())->toBe($own);
});

test('an authentication object still works after being dumped', function (): void {
    $accessToken = new AccessToken('SECRET-VALUE', time() + 60);
    $stringStrategy = new TokenAuthentication('SECRET-VALUE');
    $objectStrategy = new TokenAuthentication($accessToken);
    $fetching = new ClientCredentialAuthentication('id', 'SECRET-VALUE', 'aud', 'https://auth.example');
    $fetched = new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'https://auth.example');
    $fetched->handleAuthenticationResponse(
        RecordingHttpClient::json(200, '{"access_token":"SECRET-VALUE","expires_in":3600}'),
    );

    foreach ([$accessToken, $stringStrategy, $objectStrategy, $fetching, $fetched] as $subject) {
        dumpsOf($subject);
    }

    $request = $fetching->getAuthenticationRequest(new Psr17Factory);

    expect($accessToken->getToken())->toBe('SECRET-VALUE');
    expect($stringStrategy->getToken())->toBe('SECRET-VALUE');
    expect($stringStrategy->getAuthorizationHeader())->toBe('Bearer SECRET-VALUE');
    expect($objectStrategy->getToken())->toBe($accessToken);
    expect($objectStrategy->getAuthorizationHeader())->toBe('Bearer SECRET-VALUE');
    expect($request?->getUrl())->toBe('https://auth.example/oauth/token');
    expect((string) $request?->getBody())->toContain('client_secret=SECRET-VALUE');
    expect($fetched->getToken()?->getToken())->toBe('SECRET-VALUE');
    expect($fetched->getAuthorizationHeader())->toBe('Bearer SECRET-VALUE');
});

test('getToken() and __toString() still return the token', function (): void {
    $accessToken = new AccessToken('SECRET-VALUE', time() + 60, 'read');
    $own = ownAccessToken();

    expect($accessToken->getToken())->toBe('SECRET-VALUE');
    expect((string) $accessToken)->toBe('SECRET-VALUE');
    expect((new TokenAuthentication('SECRET-VALUE'))->getToken())->toBe('SECRET-VALUE');
    expect((new TokenAuthentication($accessToken))->getToken())->toBe($accessToken);
    expect((new TokenAuthentication($own))->getToken())->toBe($own);
});

test('secret parameters are marked sensitive', function (string $class, string $method, string $parameter): void {
    expect(
        (new ReflectionParameter([$class, $method], $parameter))->getAttributes(SensitiveParameter::class),
    )->not->toBeEmpty();
})->with([
    [ClientCredentialAuthentication::class, '__construct', 'clientSecret'],
    [ClientCredentialAuthentication::class, 'tokenUrl', 'issuer'],
    [TokenAuthentication::class, '__construct', 'token'],
    [AccessToken::class, '__construct', 'token'],
    [RequestManager::class, '__construct', 'authorizationHeader'],
    [RequestManagerFactory::class, '__construct', 'authorizationHeader'],
    [RequestManager::class, 'sendAuthenticationRequest', 'context'],
    [AuthenticationService::class, 'sendAuthenticationRequest', 'context'],
    [AuthenticationService::class, 'requestAuthorizationHeader', 'authRequest'],
    [RequestRedactor::class, 'headers', 'headers'],
    [RequestRedactor::class, 'request', 'request'],
    [RequestRedactor::class, 'withoutBody', 'request'],
    [RequestRedactor::class, 'failureText', 'message'],
    [RequestRedactor::class, 'failureText', 'url'],
    [RequestRedactor::class, 'urlString', 'url'],
    [RequestManager::class, 'requestFailure', 'message'],
    [HttpService::class, 'unreadableBody', 'message'],
    [StreamedListObjectsResponse::class, 'unreadable', 'message'],
    [HttpUrl::class, 'shown', 'url'],
    [Client::class, '__construct', 'httpClient'],
    [RequestManager::class, '__construct', 'httpClient'],
    [RequestManager::class, '__construct', 'httpClientWrapper'],
    [RequestManagerFactory::class, '__construct', 'httpClient'],
    [RequestManagerFactory::class, '__construct', 'httpClientWrapper'],
    [ClientCredentialAuthentication::class, '__construct', 'issuer'],
    [PsrHttpClient::class, '__construct', 'httpClient'],
]);

test('dumping a client credentials strategy does not print the issuer credentials', function (string $issuer, string $shown): void {
    $dump = print_r(new ClientCredentialAuthentication('id', 'client-secret', 'aud', $issuer), true);

    expect($dump)->not->toContain('pw')->not->toContain('p/w')->toContain('[issuer] => ' . $shown . "\n");
})->with([
    'whitespace before the scheme' => [
        ' https://user:pw@issuer.example.test/x',
        'https://[redacted]@issuer.example.test/x',
    ],
    'slash in the password' => ['https://user:p/w@host', 'https://[redacted]@host'],
    'no scheme before the authority' => ['//user:pw@host', '[redacted]@host'],
    'no credentials' => [" https://issuer.example.test/x\f", 'https://issuer.example.test/x'],
    'a query' => ['https://issuer.example.test/x?key=pw#pw', 'https://issuer.example.test/x'],
    'user info and a query' => ['user:pw@issuer.example.test/x?key=pw', '[redacted]@issuer.example.test/x'],
    'an @ after the first question mark' => ['https://user:pw?x@host', 'https://[redacted]'],
    'an empty issuer' => ['', ''],
]);

test('a query secret in the issuer stays out of a failed token request', function (int $retries): void {
    $payloads = [];
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(OperationCompletedEvent::class, function (OperationCompletedEvent $event) use (
        &$payloads,
    ): void {
        $payloads[] = $event->getPayload();
    });
    $telemetry = new MockTelemetry;
    $retryStrategy = new RecordingRetryStrategy;
    $http = unresolvableHttp();
    $strategy = new ClientCredentialAuthentication(
        'id',
        'client-secret',
        'aud',
        'https://issuer.example.test/token?key=SECRET-VALUE',
    );
    $error = $http->client($strategy, [
        'eventDispatcher' => $dispatcher,
        'httpMaxRetries' => $retries,
        'retryStrategy' => $retryStrategy,
        'telemetry' => $telemetry,
    ])->listStores()->err();

    expect((string) $http->requests[0]->getUri())->toBe('https://issuer.example.test/token?key=SECRET-VALUE');
    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($error->getMessage())->toContain('Could not resolve host for "https://issuer.example.test/token".');
    expect(json_encode($error->context(), JSON_THROW_ON_ERROR))->not->toContain('SECRET-VALUE');

    expect($payloads)->toHaveCount(1);
    expect($payloads[0]['error_message'])->toBe($error->getMessage());
    expect($telemetry->operationAttributes)->toHaveCount(1);
    expect($telemetry->operationAttributes[0]['error_message'])->toBe($error->getMessage());
    expect($telemetry->authenticationEvents)->not->toBe([]);
    expect($retryStrategy->exceptions)->toHaveCount($retries);

    foreach ([$payloads, $telemetry->operationAttributes, $telemetry->authenticationEvents] as $recorded) {
        expect(json_encode($recorded, JSON_THROW_ON_ERROR))->not->toContain('SECRET-VALUE');
    }

    foreach ([...$telemetry->httpExceptions, ...$retryStrategy->exceptions] as $received) {
        expect($received->getMessage())->toContain('issuer.example.test/token')->not->toContain('SECRET-VALUE');
        expect(json_encode($received->context(), JSON_THROW_ON_ERROR))->not->toContain('SECRET-VALUE');
    }

    expect(leakingDumpers(dumpsOf($strategy)))->toBe([]);
})->with(['without a retry' => 0, 'with a retry strategy' => 1]);

test('no dumper shows a query secret in the issuer after a failed token request', function (): void {
    $http = unresolvableHttp();
    $error = $http->client(new ClientCredentialAuthentication(
        'id',
        'client-secret',
        'aud',
        'https://issuer.example.test/token?key=SECRET-VALUE',
    ))->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect(leakingDumpers(dumpsOf(exceptionParts($error), export: false)))->toBe([]);
});

test('a query secret in the issuer stays out of a token response that cannot be read', function (): void {
    $url = 'https://issuer.example.test/token?key=SECRET-VALUE';
    $body = $this->createStub(StreamInterface::class);
    $body->method('eof')->willReturn(false);
    $body->method('read')->willThrowException(new RuntimeException('Transfer closed for "' . $url . '".'));
    $http = new RecordingHttpClient(static fn (): ResponseInterface => new Response(200, [], $body));
    $error = $http->client(new ClientCredentialAuthentication('id', 'client-secret', 'aud', $url))->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenInvalid);
    expect($error->getMessage())->toBe('Transfer closed for "https://issuer.example.test/token".');
});

test('an API request that fails shows its URL without the query', function (string $failure): void {
    $quote = static fn (RequestInterface $request): string => 'Failed for "' . $request->getUri() . '".';
    $http = new RecordingHttpClient(function (RequestInterface $request) use ($failure, $quote): ResponseInterface {
        if ('transport' === $failure) {
            throw new TransportException($request, $quote($request));
        }

        $body = $this->createStub(StreamInterface::class);
        $body->method('eof')->willReturn(false);
        $body->method('read')->willThrowException(new RuntimeException($quote($request)));

        return new Response(200, [], $body);
    });
    $error = $http->client()->listStores(continuationToken: 'SECRET-VALUE')->err();

    expect($http->requests[0]->getUri()->getQuery())->toContain('SECRET-VALUE');
    expect($error->getMessage())->toContain('Failed for "https://fga.example.test/stores".');
    expect(json_encode($error->context(), JSON_THROW_ON_ERROR))->not->toContain('SECRET-VALUE');
})->with(['while it is sent' => 'transport', 'while its body is read' => 'body']);

test('a stream that fails shows its URL without the query', function (): void {
    $url = 'https://fga.example.test/stores/s/streamed-list-objects?key=SECRET-VALUE';
    $body = $this->createStub(StreamInterface::class);
    $body->method('eof')->willReturn(false);
    $body->method('read')->willThrowException(new RuntimeException('Failed for "' . $url . '".'));
    $stream = StreamedListObjectsResponse::fromResponse(
        new Response(200, [], $body),
        (new Psr17Factory)->createRequest('POST', $url),
        new SchemaValidator,
    );

    try {
        $stream->current();
    } catch (NetworkException $error) {
    }

    expect($error ?? null)->toBeInstanceOf(NetworkException::class);
    expect($error->getMessage())->toBe('Failed for "https://fga.example.test/stores/s/streamed-list-objects".');
});

test('an authentication request is recorded without the query of its URL', function (bool $succeeds): void {
    $telemetry = new MockTelemetry;
    $service = new AuthenticationService(null, new EventAwareTelemetryService($telemetry));
    $context = new RequestContext(RequestMethod::POST, 'https://issuer.example.test/token?key=SECRET-VALUE');

    try {
        $service->sendAuthenticationRequest($context, static fn (): ResponseInterface => $succeeds
            ? RecordingHttpClient::json(200, '{}')
            : throw new RuntimeException('refused'));
    } catch (RuntimeException) {
    }

    expect($telemetry->authenticationEvents)->toHaveCount(1);
    expect($telemetry->authenticationEvents[0]['success'])->toBe($succeeds);
    expect($telemetry->authenticationEvents[0]['attributes']['url'])->toBe('https://issuer.example.test/token');
})->with([true, false]);

test('an issuer rejected for its credentials keeps them out of the stack trace', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}'));
    $error = $http->client(
        new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'https://user:pw@issuer.example.test'),
    )->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->getTraceAsString())->not->toContain('user:pw');
    expect(json_encode($error->getTrace(), JSON_PARTIAL_OUTPUT_ON_ERROR))->not->toContain('pw@');
    expect($http->requests)->toBe([]);
});

test('no dumper shows an HTTP client wrapper given to a request manager or factory', function (object $subject): void {
    expect(leakingDumpers(dumpsOf($subject)))->toBe([]);
})->with([
    'a request manager' => fn () => new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 0,
        httpClientWrapper: ownHttpClientWrapper(),
    ),
    'a request manager factory' => fn () => new RequestManagerFactory(
        url: 'https://fga.example.test',
        authorizationHeader: null,
        httpClient: null,
        httpStreamFactory: null,
        httpRequestFactory: null,
        httpResponseFactory: null,
        telemetry: null,
        httpClientWrapper: ownHttpClientWrapper(),
    ),
]);

test('a client keeps the request it saw before a call from every dumper', function (): void {
    $client = new Client(url: 'https://fga.example.test', httpService: ownHttpService());

    expect($client->listStores()->succeeded())->toBeTrue();
    expect($client->listStores()->succeeded())->toBeTrue();
    expect(leakingDumpers(dumpsOf($client, export: false)))->toBe([]);
    expect($client->getLastRequest()?->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');
});

test('a client that fails to build keeps your HTTP client out of its stack trace', function (): void {
    $http = new class implements ClientInterface {
        public string $marker = 'SECRET-VALUE';

        public function sendRequest(RequestInterface $request): ResponseInterface
        {
            return RecordingHttpClient::json(200, '{"stores":[]}');
        }
    };

    try {
        new Client(url: 'not a url', httpClient: $http);
    } catch (Throwable $error) {
    }

    expect($error ?? null)->toBeInstanceOf(ConfigurationException::class);
    expect(leakingDumpers(dumpsOf(exceptionParts($error), export: false)))->toBe([]);
});

test('a client credentials strategy that fails to build keeps the issuer out of its stack trace', function (): void {
    try {
        new ClientCredentialAuthentication(
            clientId: null,
            clientSecret: 'client-secret',
            audience: 'aud',
            issuer: 'https://user:SECRET-VALUE@issuer.example.test',
        );
    } catch (TypeError $error) {
    }

    expect($error ?? null)->toBeInstanceOf(TypeError::class);
    expect(leakingDumpers(dumpsOf(exceptionParts($error), export: false)))->toBe([]);
});

test('an Authorization value the PSR-7 library rejects fails a call without the value', function (Closure $fail): void {
    $error = $fail();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenInvalid);
    expect($error->getPrevious())->toBeNull();
    expect($error->context())->toBe(['exception' => InvalidArgumentException::class]);

    foreach (dumpsOf(exceptionParts($error), export: false) as $dumper => $dump) {
        expect(str_contains($dump, 'SECRET-VALUE'))->toBeFalse($dumper);
        expect(str_contains($dump, 'Bearer '))->toBeFalse($dumper);
    }
})->with([
    'a token from the issuer with a line break in it' => fn (): ?Throwable => (new RecordingHttpClient(
        static fn (RequestInterface $sent): ResponseInterface => 'issuer.example.test' === $sent->getUri()->getHost()
            ? RecordingHttpClient::json(200, '{"access_token":"SECRET-VALUE\\nX","expires_in":3600}')
            : RecordingHttpClient::json(200, '{"stores":[]}'),
    ))->client(new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'https://issuer.example.test'))
        ->listStores()->err(),
    'an authentication of your own whose header ends in a line break' => fn (): ?Throwable => (new RecordingHttpClient(
        static fn (): ResponseInterface => RecordingHttpClient::json(200, '{"stores":[]}'),
    ))->client(ownAuthentication("Bearer SECRET-VALUE\n"))->listStores()->err(),
    'a request manager with a static header that ends in a line break' => static function (): ?Throwable {
        $factory = new Psr17Factory;
        $manager = new RequestManager(
            url: 'https://fga.example.test',
            maxRetries: 0,
            authorizationHeader: "Bearer SECRET-VALUE\n",
            httpClient: credentialHttp(),
            httpResponseFactory: $factory,
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
        );

        try {
            $manager->request(new ListStoresRequest);
        } catch (Throwable $error) {
            return $error;
        }

        return null;
    },
]);

test('a request\'s own Authorization header gives way to the static header', function (string $name): void {
    $built = staticHeaderManager('Bearer OK')->request(requestWithOwnAuthorization($name, "Bearer CTX-SECRET\n"));

    expect($built->getHeader('Authorization'))->toBe(['Bearer OK']);
})->with(['Authorization', 'authorization']);

test('a request\'s own malformed Authorization header fails without the value', function (string $name): void {
    try {
        staticHeaderManager(null)->request(requestWithOwnAuthorization($name, "Bearer CTX-SECRET\n"));
    } catch (Throwable $error) {
    }

    expect($error ?? null)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenInvalid);
    expect($error->getPrevious())->toBeNull();

    foreach (dumpsOf(exceptionParts($error), export: false) as $dumper => $dump) {
        expect(str_contains($dump, 'CTX-SECRET'))->toBeFalse($dumper);
    }
})->with(['Authorization', 'authorization']);

test('a request carries its own Authorization header when the manager has none', function (string $name): void {
    $built = staticHeaderManager(null)->request(requestWithOwnAuthorization($name, 'Bearer CTX-OK'));

    expect($built->getHeader('Authorization'))->toBe(['Bearer CTX-OK']);
})->with(['Authorization', 'authorization']);
