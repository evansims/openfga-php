<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Authentication;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\{AccessToken, ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpRequestSentEvent, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\AuthenticationException;
use OpenFGA\Network\{RequestManager, RequestManagerFactory, RequestRedactor};
use OpenFGA\Services\AuthenticationService;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use ReflectionParameter;
use SensitiveParameter;

use function count;

test('the request-sent payload redacts credential headers', function (string $name): void {
    $request = (new Psr17Factory)->createRequest('POST', 'https://fga.example.test/stores/s/check')->withHeader($name, 'SECRET-VALUE')->withHeader('Content-Type', 'application/json');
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
    $dispatcher->addListener(HttpRequestSentEvent::class, function (HttpRequestSentEvent $event) use (&$handedBack): void {
        $handedBack[] = $event->getRequest();
    });
    $dispatcher->addListener(HttpResponseReceivedEvent::class, function (HttpResponseReceivedEvent $event) use (&$handedBack): void {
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
    $client = $http->client(new ClientCredentialAuthentication('id', 'SECRET-VALUE', 'aud', 'https://issuer.example.test'), [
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

test('dumping an authentication object does not print its secret', function (object $subject): void {
    expect(print_r($subject, true))->not->toContain('SECRET-VALUE');
    ob_start();
    var_dump($subject);
    expect(ob_get_clean())->not->toContain('SECRET-VALUE');
})->with([
    fn () => new TokenAuthentication('SECRET-VALUE'),
    fn () => new TokenAuthentication(new AccessToken('SECRET-VALUE', time() + 60)),
    fn () => new AccessToken('SECRET-VALUE', time() + 60),
    fn () => new ClientCredentialAuthentication('id', 'SECRET-VALUE', 'aud', 'iss'),
    function (): ClientCredentialAuthentication {
        $authentication = new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'iss');
        $authentication->handleAuthenticationResponse(RecordingHttpClient::json(200, '{"access_token":"SECRET-VALUE","expires_in":3600}'));

        return $authentication;
    },
    fn () => (new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}')))->client(new TokenAuthentication('SECRET-VALUE')),
]);

test('secret parameters are marked sensitive', function (string $class, string $method, string $parameter): void {
    expect((new ReflectionParameter([$class, $method], $parameter))->getAttributes(SensitiveParameter::class))->not->toBeEmpty();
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
]);

test('dumping a client credentials strategy does not print the issuer credentials', function (string $issuer, string $shown): void {
    $dump = print_r(new ClientCredentialAuthentication('id', 'client-secret', 'aud', $issuer), true);

    expect($dump)->not->toContain('pw')->not->toContain('p/w')->toContain('[issuer] => ' . $shown . "\n");
})->with([
    'whitespace before the scheme' => [' https://user:pw@issuer.example.test/x', 'https://[redacted]@issuer.example.test/x'],
    'slash in the password' => ['https://user:p/w@host', 'https://[redacted]@host'],
    'no scheme before the authority' => ['//user:pw@host', '[redacted]@host'],
    'no credentials' => [" https://issuer.example.test/x\f", 'https://issuer.example.test/x'],
]);

test('an issuer rejected for its credentials keeps them out of the stack trace', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{}'));
    $error = $http->client(new ClientCredentialAuthentication('id', 'client-secret', 'aud', 'https://user:pw@issuer.example.test'))->listStores()->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->getTraceAsString())->not->toContain('user:pw');
    expect(json_encode($error->getTrace(), JSON_PARTIAL_OUTPUT_ON_ERROR))->not->toContain('pw@');
    expect($http->requests)->toBe([]);
});
