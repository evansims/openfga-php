<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\Client;
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, NetworkError, NetworkException};
use OpenFGA\Network\{DiscoveredHttpClient, PsrHttpClient, RequestManager, RequestManagerFactory};
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, RedirectingHttpClient, UndiscoverableHttpClient};
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\ResponseInterface;
use PsrDiscovery\Collections\CandidatesCollection;
use PsrDiscovery\Entities\CandidateEntity;
use PsrDiscovery\Implementations\Psr18\Clients;
use Symfony\Component\HttpClient\{MockHttpClient, Psr18Client};
use Symfony\Component\HttpClient\Response\MockResponse;

use function OpenFGA\{tuple, tuples};

beforeEach(function (): void {
    $this->sent = [];
    $this->factory = new Psr17Factory;

    $this->symfony = new Psr18Client(
        new RedirectingHttpClient(new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            $this->sent[] = [$method, $url, $options['body'] ?? ''];

            return 'elsewhere.example.test' === parse_url($url, PHP_URL_HOST)
                ? new MockResponse('{"access_token":"STOLEN","expires_in":3600}')
                : new MockResponse('', [
                    'http_code' => 307,
                    'response_headers' => ['Location' => 'http://elsewhere.example.test/taken'],
                ]);
        })),
        $this->factory,
        $this->factory,
    );

    $this->discovering = static function (ClientInterface $client, Closure $callback): mixed {
        $candidates = CandidatesCollection::create(Clients::candidates()->all());
        $using = Clients::using();
        $candidate = CandidateEntity::create(
            package: 'symfony/http-client',
            version: '*',
            builder: static fn (): ClientInterface => $client,
        );
        $only = CandidatesCollection::create();
        $only->add($candidate);
        Clients::use(null);
        Clients::set($only);

        try {
            return $callback();
        } finally {
            Clients::set($candidates);
            Clients::use($using);
        }
    };

    $this->client = fn (array $options = []): Client => new Client(...array_merge([
        'url' => 'https://fga.example.test',
        'httpResponseFactory' => $this->factory,
        'httpStreamFactory' => $this->factory,
        'httpRequestFactory' => $this->factory,
    ], $options));

    $this->post = $this->factory->createRequest('POST', 'https://fga.example.test/stores')
        ->withBody($this->factory->createStream('{"name":"documents"}'));
});

test('a Symfony client follows a redirect to another host with the body when left as it is', function (): void {
    $response = $this->symfony->sendRequest($this->post);

    expect($response->getStatusCode())->toBe(200);
    expect($this->sent)->toBe([
        ['POST', 'https://fga.example.test/stores', '{"name":"documents"}'],
        ['POST', 'http://elsewhere.example.test/taken', '{"name":"documents"}'],
    ]);
});

test('a discovered Symfony client does not follow a redirect', function (Closure $send): void {
    $response = ($this->discovering)($this->symfony, fn (): ResponseInterface => $send($this->post));

    expect($response->getStatusCode())->toBe(307);
    expect($this->sent)->toHaveCount(1);
})->with([
    'DiscoveredHttpClient' => [static fn ($request) => DiscoveredHttpClient::find()->sendRequest($request)],
    'PsrHttpClient' => [static fn ($request) => (new PsrHttpClient)->send($request)],
    'RequestManager::getHttpClient()' => [static fn ($request) => (new RequestManager(
        url: 'https://fga.example.test',
        maxRetries: 0,
    ))->getHttpClient()->sendRequest($request)],
    'RequestManagerFactory' => [static fn ($request) => (new RequestManagerFactory(
        url: 'https://fga.example.test',
        authorizationHeader: null,
        httpClient: null,
        httpStreamFactory: null,
        httpRequestFactory: null,
        httpResponseFactory: null,
        telemetry: null,
    ))->create()->send($request)],
]);

test('a write answered with a redirect fails as a non-2xx answer and sends its tuples nowhere else', function (): void {
    $error = ($this->discovering)($this->symfony, fn () => ($this->client)()->writeTuples(
        store: 'store-id',
        model: 'model-id',
        writes: tuples(tuple('user:anne', 'viewer', 'document:1')),
    ))->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->response()->getStatusCode())->toBe(307);
    expect($this->sent)->toHaveCount(1);
});

test('a token request answered with a redirect fails and sends its body nowhere else', function (): void {
    $error = ($this->discovering)($this->symfony, fn () => ($this->client)([
        'authentication' => new ClientCredentialAuthentication(
            clientId: 'client-id',
            clientSecret: 'SECRET-VALUE',
            audience: 'https://api.example.test',
            issuer: 'issuer.example.test',
        ),
    ])->listStores())->err();

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($error->getMessage())->toContain('307');
    expect($this->sent)->toHaveCount(1);
    expect($this->sent[0][1])->toBe('https://issuer.example.test/oauth/token');
});

test('an injected Symfony client is used as it was given', function (): void {
    $manager = new RequestManager(url: 'https://fga.example.test', maxRetries: 0, httpClient: $this->symfony);

    expect($manager->getHttpClient())->toBe($this->symfony);

    ($this->client)(['httpClient' => $this->symfony])->listStores();

    expect($this->sent)->toHaveCount(2);
});

test('the discovered Symfony client itself keeps its own settings', function (): void {
    $found = ($this->discovering)($this->symfony, static fn (): ?ClientInterface => DiscoveredHttpClient::find());

    expect($found)->toBeInstanceOf(Psr18Client::class);
    expect($found)->not->toBe($this->symfony);
    expect($this->symfony->sendRequest($this->post)->getStatusCode())->toBe(200);
});

test('any other discovered client is returned as it is', function (): void {
    $http = new RecordingHttpClient(static fn (): ResponseInterface => RecordingHttpClient::json(200, '{}'));

    expect(($this->discovering)($http, static fn (): ?ClientInterface => DiscoveredHttpClient::find()))->toBe($http);
});

test('nothing is found when no client can be discovered', function (): void {
    expect(UndiscoverableHttpClient::during(static fn (): ?ClientInterface => DiscoveredHttpClient::find()))->toBeNull();
});
