<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\{ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Network\RequestRedactor;
use OpenFGA\Tests\Support\Http\{AsyncHttpClient, MutableRequest, MutableRequestFactory, MutableResponse, MutableUri, RecordingHttpClient, ScriptedStream};
use OpenFGA\Tests\Support\Observability\{MockTelemetry, SpanRecordingTelemetry};
use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, ResponseInterface};
use PsrMock\Psr17\RequestFactory as SharedHeadersRequestFactory;

use function OpenFGA\{tuple, tuples};

dataset('request factories', [
    'immutable requests' => [static fn (): RequestFactoryInterface => new Psr17Factory],
    'requests that change in place' => [static fn (): RequestFactoryInterface => new MutableRequestFactory],
    'requests whose clones share their headers' => [static fn (): RequestFactoryInterface => new SharedHeadersRequestFactory],
]);

test('sends the credentials and shows the application a redacted request', function (Closure $factory): void {
    $sent = [];
    $http = new RecordingHttpClient(static function (RequestInterface $request) use (&$sent): ResponseInterface {
        $sent[] = [$request->getHeaderLine('Authorization'), (string) $request->getUri(), (string) $request->getBody()];

        return RecordingHttpClient::json(200, '{"tuples":[],"continuation_token":""}');
    });
    $telemetry = new SpanRecordingTelemetry;
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), [
        'httpRequestFactory' => $factory(),
        'telemetry' => $telemetry,
    ]);

    $client->readTuples(store: 'store-1', pageSize: 5)->unwrap();

    expect($sent)->toBe([
        ['Bearer SECRET-VALUE', 'https://fga.example.test/stores/store-1/read', '{"page_size":5}'],
    ]);
    expect($client->getLastRequest()?->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect((string) $client->getLastRequest()?->getBody())->toBe('{"page_size":5}');
})->with('request factories');

test('keeps the query string of a request whose URI changes in place', function (): void {
    $sent = [];
    $http = new RecordingHttpClient(static function (RequestInterface $request) use (&$sent): ResponseInterface {
        $sent[] = (string) $request->getUri();

        return RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}');
    });
    $client = $http->client(options: [
        'httpRequestFactory' => new MutableRequestFactory,
        'telemetry' => new MockTelemetry,
    ]);

    $client->listStores(continuationToken: 'next', pageSize: 5)->unwrap();

    expect($sent)->toBe(['https://fga.example.test/stores?continuation_token=next&page_size=5']);
    expect((string) $client->getLastRequest()?->getUri())->toBe($sent[0]);
});

test('sends a token request with its body and shows telemetry none of it', function (Closure $factory): void {
    $sent = [];
    $http = new RecordingHttpClient(static function (RequestInterface $request) use (&$sent): ResponseInterface {
        $sent[] = (string) $request->getBody();

        return str_contains((string) $request->getUri(), 'issuer')
            ? RecordingHttpClient::json(200, '{"access_token":"TOKEN","expires_in":3600}')
            : RecordingHttpClient::json(200, '{"stores":[],"continuation_token":""}');
    });
    $telemetry = new SpanRecordingTelemetry;
    $client = $http->client(
        new ClientCredentialAuthentication('client-id', 'SECRET-VALUE', 'audience', 'https://issuer.example.test'),
        ['httpRequestFactory' => $factory(), 'telemetry' => $telemetry],
    );

    $client->listStores()->unwrap();

    expect($sent[0])->toContain('SECRET-VALUE');
    expect($http->requests[1]->getHeaderLine('Authorization'))->toBe('Bearer TOKEN');
    expect((string) $telemetry->started[0]->getBody())->toBe('');
    expect($telemetry->started[1]->getHeaderLine('Authorization'))->toBe('[redacted]');
})->with('request factories');

test('sends concurrent chunks with their credentials', function (Closure $factory): void {
    $async = new AsyncHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, '{}'));
    $client = (new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, '{}')))
        ->client(new TokenAuthentication('SECRET-VALUE'), [
            'httpClient' => $async,
            'httpRequestFactory' => $factory(),
        ]);

    $client->writeTuples(
        store: 'store-1',
        model: 'model-1',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1'), tuple('user:bob', 'viewer', 'document:1')),
        transactional: false,
        maxParallelRequests: 2,
        maxTuplesPerChunk: 1,
    )->unwrap();

    expect($async->requests)->toHaveCount(2);

    foreach ($async->requests as $request) {
        expect($request->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');
    }
})->with('request factories');

test('nothing a listener does to the request it is given changes the request that is sent', function (
    Closure $factory,
    ?TokenAuthentication $authentication,
): void {
    $sent = [];
    $http = new RecordingHttpClient(static function (RequestInterface $request) use (&$sent): ResponseInterface {
        $sent[] = [
            $request->getHeaderLine('X-Listener'),
            $request->getUri()->getPath(),
            $request->getBody()->getContents(),
        ];

        return RecordingHttpClient::json(200, '{"tuples":[],"continuation_token":""}');
    });
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(HttpRequestSentEvent::class, static function (HttpRequestSentEvent $event): void {
        $event->getRequest()->withHeader('X-Listener', 'changed');
        $event->getRequest()->getUri()->withPath('/changed');
        $event->getRequest()->getBody()->close();
    });
    $client = $http->client($authentication, [
        'httpRequestFactory' => $factory(),
        'eventDispatcher' => $dispatcher,
    ]);

    $client->readTuples(store: 'store-1', pageSize: 5)->unwrap();

    expect($sent)->toBe([['', '/stores/store-1/read', '{"page_size":5}']]);
})->with('request factories')->with([
    'with credentials' => [new TokenAuthentication('SECRET-VALUE')],
    'without credentials' => [null],
]);

test('an event built with a request that changes in place leaves that request as it was', function (
    string $event,
): void {
    $request = (new MutableRequest('GET', new MutableUri('https://fga.example.test/stores?page_size=5')))
        ->withHeader('Authorization', 'Bearer SECRET-VALUE');

    $built = new $event($request, operation: 'stores');

    expect($built->getRequest()->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect($built->getPayload()['uri'])->toBe('https://fga.example.test/stores');
    expect($request->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');
    expect($request->getUri()->getQuery())->toBe('page_size=5');
})->with([HttpRequestSentEvent::class, HttpResponseReceivedEvent::class]);

test('a copy keeps the method, URI, protocol version, header order and body of the request', function (
    Closure $factory,
): void {
    $streams = new Psr17Factory;
    $request = $factory()->createRequest('POST', 'https://fga.example.test:8443/stores?page_size=5')
        ->withProtocolVersion('2')
        ->withHeader('X-First', ['one', 'two'])
        ->withHeader('Cookie', 'SECRET-VALUE')
        ->withBody($streams->createStream('tuples'));
    $request->getBody()->seek(3);

    $copy = RequestRedactor::copy($request, $factory(), $streams);

    expect($copy->getMethod())->toBe('POST');
    expect((string) $copy->getUri())->toBe('https://fga.example.test:8443/stores?page_size=5');
    expect($copy->getProtocolVersion())->toBe('2');
    expect($copy->getHeaders())->toBe(RequestRedactor::headers($request->getHeaders()));
    expect((string) $copy->getBody())->toBe('tuples');
    expect($copy->getBody())->not->toBe($request->getBody());
    expect($request->getHeaderLine('Cookie'))->toBe('SECRET-VALUE');
    expect($request->getBody()->tell())->toBe(3);
    expect(RequestRedactor::copy($request, $factory(), $streams))->toBe($copy);
})->with('request factories');

test('a copy holds the same body when it can be read only once', function (): void {
    $streams = new Psr17Factory;
    $body = new ScriptedStream(['tuples']);
    $request = $streams->createRequest('POST', 'https://fga.example.test/stores')->withBody($body);

    expect(RequestRedactor::copy($request, $streams, $streams)->getBody())->toBe($body);
    expect($body->reads)->toBe(0);
});

test('a response that changes in place keeps the body the HTTP client gave it', function (): void {
    $body = new ScriptedStream(['{"stores":[],', '"continuation_token":""}']);
    $response = new MutableResponse(200, $body);
    $client = (new RecordingHttpClient(static fn (): ResponseInterface => $response))->client();

    $client->listStores()->unwrap();

    expect($response->getBody())->toBe($body);
    expect((string) $client->getLastResponse()?->getBody())->toBe('{"stores":[],"continuation_token":""}');
});
