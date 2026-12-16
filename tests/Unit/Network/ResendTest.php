<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Closure;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use OpenFGA\Authentication\{AuthenticationInterface, ClientCredentialAuthentication};
use OpenFGA\Client;
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Models\{Assertion, AssertionTupleKey, BatchCheckItem, TupleKey, TypeDefinition};
use OpenFGA\Models\Collections\{Assertions, BatchCheckItems, TypeDefinitions, UserTypeFilters};
use OpenFGA\Network\{ExponentialBackoffRetryStrategy, RequestContext, RequestManager, RequestMethod};
use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
use OpenFGA\Services\{AuthenticationServiceInterface, HttpService};
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamFactoryInterface, StreamInterface};

use function array_column;
use function count;
use function min;
use function OpenFGA\{tuple, tuples};

dataset('calls that must not be resent', [
    'createStore' => [fn (Client $client) => $client->createStore(name: 'documents')],
    'createAuthorizationModel' => [fn (Client $client) => $client->createAuthorizationModel(
        store: 'store-id',
        typeDefinitions: new TypeDefinitions([new TypeDefinition(type: 'user')]),
    )],
    'writeTuples (transactional)' => [fn (Client $client) => $client->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
    )],
    'writeTuples (non-transactional)' => [fn (Client $client) => $client->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
        transactional: false,
    )],
]);

dataset('calls that may be resent', [
    'batchCheck' => [fn (Client $client) => $client->batchCheck(
        store: 'store-id',
        model: 'model-id',
        checks: new BatchCheckItems([
            new BatchCheckItem(
                tupleKey: new TupleKey('user:anne', 'viewer', 'document:1'),
                correlationId: 'check-1',
            ),
        ]),
    )],
    'check' => [fn (Client $client) => $client->check(
        store: 'store-id',
        model: 'model-id',
        tuple: new TupleKey('user:anne', 'viewer', 'document:1'),
    )],
    'deleteStore' => [fn (Client $client) => $client->deleteStore(store: 'store-id')],
    'expand' => [fn (Client $client) => $client->expand(
        store: 'store-id',
        tuple: new TupleKey('', 'viewer', 'document:1'),
    )],
    'getAuthorizationModel' => [fn (Client $client) => $client->getAuthorizationModel(
        store: 'store-id',
        model: 'model-id',
    )],
    'getStore' => [fn (Client $client) => $client->getStore(store: 'store-id')],
    'listAuthorizationModels' => [fn (Client $client) => $client->listAuthorizationModels(store: 'store-id')],
    'listObjects' => [fn (Client $client) => $client->listObjects(
        store: 'store-id',
        model: 'model-id',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    )],
    'listStores' => [fn (Client $client) => $client->listStores()],
    'listTupleChanges' => [fn (Client $client) => $client->listTupleChanges(store: 'store-id')],
    'listUsers' => [fn (Client $client) => $client->listUsers(
        store: 'store-id',
        model: 'model-id',
        object: 'document:1',
        relation: 'viewer',
        userFilters: new UserTypeFilters([]),
    )],
    'readAssertions' => [fn (Client $client) => $client->readAssertions(store: 'store-id', model: 'model-id')],
    'readTuples' => [fn (Client $client) => $client->readTuples(store: 'store-id')],
    'streamedListObjects' => [fn (Client $client) => $client->streamedListObjects(
        store: 'store-id',
        model: 'model-id',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    )],
    'writeAssertions' => [fn (Client $client) => $client->writeAssertions(
        store: 'store-id',
        model: 'model-id',
        assertions: new Assertions([
            new Assertion(new AssertionTupleKey('user:anne', 'viewer', 'document:1'), true),
        ]),
    )],
]);

function resendHttp(): RecordingHttpClient
{
    return new RecordingHttpClient(
        fn (RequestInterface $request) => throw new TransportException($request, 'connection reset'),
    );
}

function resendFlakyHttp(): RecordingHttpClient
{
    return new RecordingHttpClient(
        function (RequestInterface $request, int $n): ResponseInterface {
            if (1 === $n) {
                throw new TransportException($request, 'connection reset');
            }

            return RecordingHttpClient::json(200, '{"stores":[]}');
        },
    );
}

function resendDefaultStrategy(): ExponentialBackoffRetryStrategy
{
    return new ExponentialBackoffRetryStrategy(maxRetries: 1, initialDelayMs: 0, maxDelayMs: 0);
}

function resendTokenStrategy(bool $resendable): AuthenticationInterface
{
    return new readonly class($resendable) implements AuthenticationInterface {
        public function __construct(private bool $resendable)
        {
        }

        public function getAuthenticationRequest(StreamFactoryInterface $streamFactory): RequestContext
        {
            return new RequestContext(
                method: RequestMethod::POST,
                url: 'https://issuer.example.test/oauth/token',
                useApiUrl: false,
                resendable: $this->resendable,
            );
        }

        public function getAuthorizationHeader(): ?string
        {
            return null;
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

function resendableListing(): ClientRequestInterface
{
    return new class implements ClientRequestInterface {
        public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
        {
            return new RequestContext(RequestMethod::GET, '/stores', resendable: true);
        }
    };
}

function resendManager(RecordingHttpClient $http, RecordingRetryStrategy $strategy): RequestManager
{
    $factory = new Psr17Factory;

    return new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 3,
        httpClient: $http,
        httpResponseFactory: $factory,
        httpStreamFactory: $factory,
        httpRequestFactory: $factory,
        retryStrategy: $strategy,
    );
}

test('a transport error on a write is reported after one attempt', function (Closure $call): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;

    $result = $call($http->client(options: ['httpMaxRetries' => 3, 'retryStrategy' => $strategy]));

    expect($result->failed())->toBeTrue();
    expect($result->err())->toBeInstanceOf(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toBe([]);
})->with('calls that must not be resent');

test('a transport error on a read goes to the retry strategy', function (Closure $call): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;

    $call($http->client(options: ['httpMaxRetries' => 3, 'retryStrategy' => $strategy]));

    expect($strategy->configs)->toHaveCount(1);
})->with('calls that may be resent');

test('the default strategy resends a read', function (): void {
    $http = resendFlakyHttp();

    $result = $http->client(options: ['httpMaxRetries' => 1, 'retryStrategy' => resendDefaultStrategy()])
        ->listStores();

    expect($result->succeeded())->toBeTrue();
    expect($http->requests)->toHaveCount(2);
});

test('the default strategy does not resend a write', function (): void {
    $http = resendFlakyHttp();

    $result = $http->client(options: ['httpMaxRetries' => 1, 'retryStrategy' => resendDefaultStrategy()])
        ->createStore(name: 'documents');

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
});

test('a request class that declares nothing is sent once', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $service = new HttpService(resendManager($http, $strategy));
    $request = new class implements ClientRequestInterface {
        public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
        {
            return new RequestContext(RequestMethod::GET, '/stores');
        }
    };

    expect(fn () => $service->send($request))->toThrow(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toBe([]);
});

test('a request handed straight to RequestManager::send() is sent once', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $manager = resendManager($http, $strategy);
    $request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores');

    expect(fn () => $manager->send($request))->toThrow(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toBe([]);
});

test('a token request from a custom strategy is sent once unless it says it is resendable', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $client = $http->client(resendTokenStrategy(false), ['httpMaxRetries' => 3, 'retryStrategy' => $strategy]);

    $result = $client->listStores();

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
    expect((string) $http->requests[0]->getUri())->toBe('https://issuer.example.test/oauth/token');
    expect($strategy->configs)->toBe([]);
});

test('a token request from a custom strategy that says it is resendable goes to the retry strategy', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $client = $http->client(resendTokenStrategy(true), ['httpMaxRetries' => 3, 'retryStrategy' => $strategy]);

    $result = $client->listStores();

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
    expect((string) $http->requests[0]->getUri())->toBe('https://issuer.example.test/oauth/token');
    expect($strategy->configs)->toHaveCount(1);
});

test('a resendable request altered after request() built it is sent once', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $manager = resendManager($http, $strategy);
    $request = $manager->request(resendableListing())->withHeader('X-Trace-Id', 'trace-1');

    expect(fn () => $manager->send($request))->toThrow(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toBe([]);
});

test('a resendable request sent straight from request() goes to the retry strategy', function (): void {
    $http = resendHttp();
    $strategy = new RecordingRetryStrategy;
    $manager = resendManager($http, $strategy);
    $request = $manager->request(resendableListing());

    expect(fn () => $manager->send($request))->toThrow(NetworkException::class);
    expect($http->requests)->toHaveCount(1);
    expect($strategy->configs)->toHaveCount(1);
});

test('RequestContext is not resendable unless it says so', function (): void {
    expect((new RequestContext(RequestMethod::GET, '/x'))->isResendable())->toBeFalse();
    expect((new RequestContext(RequestMethod::GET, '/x', resendable: true))->isResendable())->toBeTrue();
});

test('a 503 on a write is not sent again', function (Closure $call): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(503, '{"code":"unavailable","message":"no"}'));

    $result = $call($http->client(options: ['httpMaxRetries' => 3, 'retryStrategy' => new RecordingRetryStrategy]));

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
})->with('calls that must not be resent');

test('a 503 on a read is sent again until the retries run out', function (Closure $call): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(503, '{"code":"unavailable","message":"no"}'));

    $result = $call($http->client(options: ['httpMaxRetries' => 3, 'retryStrategy' => new RecordingRetryStrategy]));

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(4);
})->with('calls that may be resent');

test('a 429 on a transactional write is sent again', function (): void {
    $http = new RecordingHttpClient(fn (RequestInterface $request, int $n): ResponseInterface => 1 === $n
        ? RecordingHttpClient::json(429, '{}')->withHeader('Retry-After', '0')
        : RecordingHttpClient::json(200, '{}'));

    $result = $http->client(options: ['httpMaxRetries' => 3, 'retryStrategy' => new RecordingRetryStrategy])
        ->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
        );

    expect($result->succeeded())->toBeTrue();
    expect($http->requests)->toHaveCount(2);
});

test('a 429 on a chunk of a non-transactional write is retried only by the chunk retry', function (): void {
    $http = new RecordingHttpClient(fn (): ResponseInterface => RecordingHttpClient::json(429, '{}')
        ->withHeader('Retry-After', '0'));

    $result = $http->client(options: ['httpMaxRetries' => 3, 'retryStrategy' => new RecordingRetryStrategy])
        ->writeTuples(
            store: 'store-id',
            model: 'model-id',
            writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
            transactional: false,
            maxRetries: 1,
        );

    expect($result->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(2);
});

describe('refused responses', function (): void {
    beforeEach(function (): void {
        $this->strategy = new RecordingRetryStrategy;
        $this->replies = static fn (ResponseInterface ...$responses): RecordingHttpClient => new RecordingHttpClient(
            fn (RequestInterface $request, int $n): ResponseInterface => $responses[min($n, count($responses)) - 1],
        );
        $this->send = function (
            RecordingHttpClient $http,
            RequestContext $context,
            int $maxRetries = 3,
        ): ResponseInterface {
            $factory = new Psr17Factory;
            $manager = new RequestManager(
                url: 'https://fga.example.test',
                maxRetries: $maxRetries,
                httpClient: $http,
                httpResponseFactory: $factory,
                httpStreamFactory: $factory,
                httpRequestFactory: $factory,
                retryStrategy: $this->strategy,
            );
            $request = new readonly class($context) implements ClientRequestInterface {
                public function __construct(private RequestContext $context)
                {
                }

                public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
                {
                    return $this->context;
                }
            };

            return $manager->send($manager->request($request));
        };
        $this->read = new RequestContext(RequestMethod::GET, '/stores', resendable: true);
        $this->write = new RequestContext(RequestMethod::POST, '/stores');
        $this->refused = static fn (int $status): ResponseInterface => RecordingHttpClient::json($status, '{}')
            ->withHeader('Retry-After', '0');
        $this->tokens = new class implements AuthenticationServiceInterface {
            public int $calls = 0;

            public function getAuthorizationHeader(
                StreamFactoryInterface $streamFactory,
                ?callable $requestSender = null,
            ): ?string {
                ++$this->calls;

                return 'Bearer token-' . $this->calls;
            }

            public function sendAuthenticationRequest(
                RequestContext $context,
                callable $requestSender,
            ): ResponseInterface {
                throw new LogicException('No token request is expected.');
            }
        };
        $this->tokenManager = function (RecordingHttpClient $http): RequestManager {
            $factory = new Psr17Factory;

            return new RequestManager(
                url: 'https://fga.example.test',
                maxRetries: 3,
                httpClient: $http,
                httpResponseFactory: $factory,
                httpStreamFactory: $factory,
                httpRequestFactory: $factory,
                retryStrategy: $this->strategy,
                authenticationService: $this->tokens,
            );
        };
    });

    test('a read refused with 429 is sent again and its success returned', function (): void {
        $http = ($this->replies)(($this->refused)(429), RecordingHttpClient::json(200, '{"stores":[]}'));

        $response = ($this->send)($http, $this->read);

        expect($http->requests)->toHaveCount(2);
        expect($response->getStatusCode())->toBe(200);
        expect((string) $response->getBody())->toBe('{"stores":[]}');
    });

    test('a read refused with 503 is sent again', function (): void {
        $http = ($this->replies)(($this->refused)(503), RecordingHttpClient::json(200, '{}'));

        $response = ($this->send)($http, $this->read);

        expect($http->requests)->toHaveCount(2);
        expect($response->getStatusCode())->toBe(200);
    });

    test('408, 422, 502 and 504 are retried for a read', function (int $status): void {
        $http = ($this->replies)(($this->refused)($status), RecordingHttpClient::json(200, '{}'));

        $response = ($this->send)($http, $this->read);

        expect($http->requests)->toHaveCount(2);
        expect($response->getStatusCode())->toBe(200);
    })->with([408, 422, 502, 504]);

    test('a write refused with 429 is sent again', function (): void {
        $http = ($this->replies)(($this->refused)(429), RecordingHttpClient::json(200, '{}'));

        $response = ($this->send)($http, $this->write);

        expect($http->requests)->toHaveCount(2);
        expect($response->getStatusCode())->toBe(200);
    });

    test('a write that gets 408, 422, 502, 503 or 504 is sent once', function (int $status): void {
        $refused = ($this->refused)($status);
        $http = ($this->replies)($refused, RecordingHttpClient::json(200, '{}'));

        $response = ($this->send)($http, $this->write);

        expect($http->requests)->toHaveCount(1);
        expect($response)->toBe($refused);
    })->with([408, 422, 502, 503, 504]);

    test('500 and 400 are never retried', function (int $status): void {
        $refused = ($this->refused)($status);
        $http = ($this->replies)($refused, RecordingHttpClient::json(200, '{}'));

        $response = ($this->send)($http, $this->read);

        expect($http->requests)->toHaveCount(1);
        expect($response)->toBe($refused);
    })->with([400, 401, 403, 404, 409, 500, 501]);

    test('responses stop being retried after maxRetries', function (): void {
        $last = ($this->refused)(429);
        $http = ($this->replies)(($this->refused)(429), ($this->refused)(429), ($this->refused)(429), $last);

        $response = ($this->send)($http, $this->read);

        expect($http->requests)->toHaveCount(4);
        expect($response)->toBe($last);
    });

    test('maxRetries 0 sends a 429 read once', function (): void {
        $refused = ($this->refused)(429);
        $http = ($this->replies)($refused, RecordingHttpClient::json(200, '{}'));

        $response = ($this->send)($http, $this->read, 0);

        expect($http->requests)->toHaveCount(1);
        expect($response)->toBe($refused);
    });

    test('a write chunk is not retried by the request manager', function (): void {
        $refused = ($this->refused)(429);
        $http = ($this->replies)($refused, RecordingHttpClient::json(200, '{}'));
        $chunk = new RequestContext(RequestMethod::POST, '/stores/store-id/write', retryResponses: false);

        $response = ($this->send)($http, $chunk);

        expect($http->requests)->toHaveCount(1);
        expect($response)->toBe($refused);
    });

    test('a retried response body is closed without being read', function (): void {
        $body = $this->createMock(StreamInterface::class);
        $body->expects($this->once())->method('close');
        $body->expects($this->never())->method('read');
        $body->expects($this->never())->method('getContents');
        $body->expects($this->never())->method('__toString');
        $http = ($this->replies)(
            new Response(429, ['Retry-After' => '0'], $body),
            RecordingHttpClient::json(200, '{"stores":[]}'),
        );

        $response = ($this->send)($http, $this->read);

        expect((string) $response->getBody())->toBe('{"stores":[]}');
    });

    test(
        'the wait comes from Retry-After when present and from the strategy otherwise',
        function (array $headers, array $attempts): void {
            $http = ($this->replies)(
                new Response(429, $headers),
                new Response(503, $headers),
                RecordingHttpClient::json(200, '{}'),
            );

            ($this->send)($http, $this->read);

            expect($http->requests)->toHaveCount(3);
            expect($this->strategy->delayAttempts)->toBe($attempts);
        },
    )->with([
        'Retry-After: 0' => [['Retry-After' => '0'], []],
        'Retry-After: a past date' => [['Retry-After' => 'Sun, 06 Nov 1994 08:49:37 GMT'], []],
        'no Retry-After' => [[], [1, 2]],
        'an unreadable Retry-After' => [['Retry-After' => 'soon'], [1, 2]],
    ]);

    test('transport and response retries share one budget and a later success is returned', function (): void {
        $this->strategy = new ExponentialBackoffRetryStrategy(maxRetries: 3, initialDelayMs: 0, maxDelayMs: 0);
        $http = new RecordingHttpClient(fn (RequestInterface $request, int $n): ResponseInterface => match ($n) {
            1, 2 => throw new TransportException($request, 'connection reset'),
            3 => ($this->refused)(429),
            default => RecordingHttpClient::json(200, '{"stores":[]}'),
        });

        $response = ($this->send)($http, $this->read);

        expect($http->requests)->toHaveCount(4);
        expect($response->getStatusCode())->toBe(200);
    });

    test('transport and response retries share one budget and the last refusal is returned', function (): void {
        $this->strategy = new ExponentialBackoffRetryStrategy(maxRetries: 3, initialDelayMs: 0, maxDelayMs: 0);
        $last = ($this->refused)(429);
        $http = new RecordingHttpClient(fn (RequestInterface $request, int $n): ResponseInterface => match ($n) {
            1, 2 => throw new TransportException($request, 'connection reset'),
            3 => ($this->refused)(429),
            4 => $last,
            default => RecordingHttpClient::json(200, '{}'),
        });

        $response = ($this->send)($http, $this->read);

        expect($http->requests)->toHaveCount(4);
        expect($response)->toBe($last);
    });

    test('a request sent again after a refusal carries the current header', function (): void {
        $http = ($this->replies)(($this->refused)(429), RecordingHttpClient::json(200, '{}'));
        $manager = ($this->tokenManager)($http);

        $response = $manager->send($manager->request(resendableListing()));

        expect($response->getStatusCode())->toBe(200);
        expect($http->requests)->toHaveCount(2);
        expect($http->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer token-1');
        expect($http->requests[1]->getHeaderLine('Authorization'))->toBe('Bearer token-2');
    });

    test('a request handed straight to send() is sent again without the SDK token', function (): void {
        $http = ($this->replies)(($this->refused)(429), RecordingHttpClient::json(200, '{}'));
        $manager = ($this->tokenManager)($http);
        $request = (new Psr17Factory)->createRequest('GET', 'https://elsewhere.example.test/report');

        $manager->send($request);

        expect($http->requests)->toHaveCount(2);
        expect($http->requests[1])->toBe($request);
        expect($http->requests[1]->hasHeader('Authorization'))->toBeFalse();
        expect($this->tokens->calls)->toBe(0);
    });

    test('a request handed straight to send() keeps its own Authorization header', function (): void {
        $http = ($this->replies)(($this->refused)(429), RecordingHttpClient::json(200, '{}'));
        $manager = ($this->tokenManager)($http);
        $request = (new Psr17Factory)->createRequest('GET', 'https://fga.example.test/stores')
            ->withHeader('Authorization', 'Bearer mine');

        $manager->send($request);

        expect($http->requests)->toHaveCount(2);
        expect($http->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer mine');
        expect($http->requests[1]->getHeaderLine('Authorization'))->toBe('Bearer mine');
        expect($this->tokens->calls)->toBe(0);
    });

    test('without an authentication service a request sent again keeps its static header', function (): void {
        $factory = new Psr17Factory;
        $http = ($this->replies)(($this->refused)(429), RecordingHttpClient::json(200, '{}'));
        $manager = new RequestManager(
            url: 'https://fga.example.test',
            maxRetries: 3,
            authorizationHeader: 'Bearer static',
            httpClient: $http,
            httpResponseFactory: $factory,
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
            retryStrategy: $this->strategy,
        );

        $manager->send($manager->request(resendableListing()));

        expect($http->requests)->toHaveCount(2);
        expect($http->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer static');
        expect($http->requests[1]->getHeaderLine('Authorization'))->toBe('Bearer static');
    });

    test('a token request refused with 429 is sent again without asking for a token', function (): void {
        $http = new RecordingHttpClient(fn (RequestInterface $request, int $n): ResponseInterface => match ($n) {
            1 => ($this->refused)(429),
            2 => RecordingHttpClient::json(200, '{"access_token":"fresh-token","expires_in":3600}'),
            default => RecordingHttpClient::json(200, '{"stores":[]}'),
        });
        $client = $http->client(
            new ClientCredentialAuthentication('id', 'secret', 'aud', 'https://issuer.example.test'),
            ['httpMaxRetries' => 3, 'retryStrategy' => $this->strategy],
        );

        expect($client->listStores()->succeeded())->toBeTrue();
        expect($http->requests)->toHaveCount(3);
        expect($http->requests[0]->getUri()->getHost())->toBe('issuer.example.test');
        expect($http->requests[1]->getUri()->getHost())->toBe('issuer.example.test');
        expect($http->requests[1]->hasHeader('Authorization'))->toBeFalse();
        expect($http->requests[2]->getHeaderLine('Authorization'))->toBe('Bearer fresh-token');
    });

    test('the retry strategy is given only the retries left', function (): void {
        $http = ($this->replies)(($this->refused)(429), ($this->refused)(503), RecordingHttpClient::json(200, '{}'));

        ($this->send)($http, $this->read);

        expect(array_column($this->strategy->configs, 'max_retries'))->toBe([3, 2, 1]);
    });
});
