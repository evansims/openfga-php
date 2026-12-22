<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Authentication\ClientCredentialAuthentication;
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, NetworkError, NetworkException};
use OpenFGA\Network\{RequestManager, RequestManagerFactory};
use OpenFGA\Requests\GetStoreRequest;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use OpenFGA\Tests\Support\Network\SleepRecorder;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

use function array_filter;
use function array_shift;
use function count;

require_once __DIR__ . '/../../Support/Network/usleep.php';

/**
 * Build a 429 that asks for a wait of 30 seconds.
 *
 * @return ResponseInterface The refused response
 */
function refusedForThirtySeconds(): ResponseInterface
{
    return RecordingHttpClient::json(429, '{}')->withHeader('Retry-After', '30');
}

/**
 * Build a token response.
 *
 * @param  string            $token The access token
 * @return ResponseInterface The issuer's answer
 */
function issuedToken(string $token): ResponseInterface
{
    return RecordingHttpClient::json(200, '{"access_token":"' . $token . '","expires_in":3600}');
}

/**
 * Build an HTTP client whose issuer and API each give scripted answers, then refuse every request.
 *
 * @param  list<ResponseInterface> $issuer The issuer's first answers, in order
 * @param  list<ResponseInterface> $api    The API's first answers, in order
 * @return RecordingHttpClient     The recorder
 */
function refusingHttp(array $issuer = [], array $api = []): RecordingHttpClient
{
    return new RecordingHttpClient(
        static function (RequestInterface $request) use (&$issuer, &$api): ResponseInterface {
            $answer = 'issuer.example.test' === $request->getUri()->getHost()
                ? array_shift($issuer)
                : array_shift($api);

            return $answer ?? refusedForThirtySeconds();
        },
    );
}

/**
 * Count the requests an HTTP client sent to one host.
 *
 * @param RecordingHttpClient $http The recorder
 * @param string              $host The host (for example 'fga.example.test')
 */
function requestsTo(RecordingHttpClient $http, string $host): int
{
    return count(array_filter(
        $http->requests,
        static fn (RequestInterface $request): bool => $host === $request->getUri()->getHost(),
    ));
}

describe('the time one API request may wait', function (): void {
    beforeEach(function (): void {
        SleepRecorder::start();
        $this->strategy = new ClientCredentialAuthentication('client-id', 'SECRET-VALUE', 'audience', 'issuer.example.test');
        $this->manager = static function (RecordingHttpClient $http, mixed ...$options): RequestManager {
            $factory = new Psr17Factory;

            return new RequestManager(...[
                'url' => 'https://fga.example.test',
                'maxRetries' => 10,
                'httpClient' => $http,
                'httpResponseFactory' => $factory,
                'httpStreamFactory' => $factory,
                'httpRequestFactory' => $factory,
                ...$options,
            ]);
        };
    });

    afterEach(function (): void {
        SleepRecorder::stop();
    });

    test('stops at 90 seconds by default however many retries are allowed', function (): void {
        $http = refusingHttp();

        $error = $http->client(options: ['httpMaxRetries' => 15])->listStores()->err();

        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->kind())->toBe(NetworkError::Unexpected);
        expect($error->response()->getStatusCode())->toBe(429);
        expect(SleepRecorder::total())->toBe(90_000);
        expect($http->requests)->toHaveCount(4);
    });

    test('is not cut short by the default with the default number of retries', function (): void {
        $http = refusingHttp(api: [
            refusedForThirtySeconds(),
            refusedForThirtySeconds(),
            refusedForThirtySeconds(),
            RecordingHttpClient::json(200, '{"stores":[]}'),
        ]);

        expect($http->client(options: ['httpMaxRetries' => 3])->listStores()->succeeded())->toBeTrue();
        expect(SleepRecorder::total())->toBe(90_000);
    });

    test('has no limit when null is given', function (): void {
        $http = refusingHttp();

        $result = $http->client(options: ['httpMaxRetries' => 15, 'httpMaxRetryAfterWait' => null])->listStores();

        expect($result->failed())->toBeTrue();
        expect(SleepRecorder::total())->toBe(450_000);
        expect($http->requests)->toHaveCount(16);
    });

    test('is shared with the token request made before it', function (): void {
        $http = refusingHttp(issuer: [refusedForThirtySeconds(), refusedForThirtySeconds(), issuedToken('token-1')]);

        $error = $http->client($this->strategy, ['httpMaxRetries' => 3])->listStores()->err();

        expect($error)->toBeInstanceOf(NetworkException::class);
        expect($error->response()->getStatusCode())->toBe(429);
        expect(SleepRecorder::total())->toBe(90_000);
        expect(requestsTo($http, 'issuer.example.test'))->toBe(3);
        expect(requestsTo($http, 'fga.example.test'))->toBe(2);
    });

    test('is shared with the token request that replaces a refused token', function (): void {
        $http = refusingHttp(
            issuer: [issuedToken('token-1'), refusedForThirtySeconds(), issuedToken('token-2')],
            api: [refusedForThirtySeconds(), RecordingHttpClient::json(401, '{}')],
        );

        $error = $http->client($this->strategy, ['httpMaxRetries' => 3])->listStores()->err();

        expect($error->response()->getStatusCode())->toBe(429);
        expect(SleepRecorder::total())->toBe(90_000);
        expect(requestsTo($http, 'issuer.example.test'))->toBe(3);
        expect(requestsTo($http, 'fga.example.test'))->toBe(4);
    });

    test('ends the call when a token request would pass what is left of it', function (): void {
        $http = refusingHttp(
            issuer: [issuedToken('token-1')],
            api: [refusedForThirtySeconds(), refusedForThirtySeconds(), RecordingHttpClient::json(401, '{}')],
        );

        $error = $http->client($this->strategy, ['httpMaxRetries' => 3])->listStores()->err();

        expect($error)->toBeInstanceOf(AuthenticationException::class);
        expect($error->kind())->toBe(AuthenticationError::TokenRequestFailed);
        expect(SleepRecorder::total())->toBe(90_000);
        expect(requestsTo($http, 'issuer.example.test'))->toBe(3);
    });

    test('has no limit for the API request and its token requests when null is given', function (): void {
        $http = refusingHttp(issuer: [
            refusedForThirtySeconds(),
            refusedForThirtySeconds(),
            refusedForThirtySeconds(),
            issuedToken('token-1'),
        ]);

        $result = $http->client($this->strategy, ['httpMaxRetries' => 3, 'httpMaxRetryAfterWait' => null])->listStores();

        expect($result->failed())->toBeTrue();
        expect(SleepRecorder::total())->toBe(180_000);
    });

    test('is new for each API request', function (): void {
        $http = refusingHttp();
        $client = $http->client(options: ['httpMaxRetries' => 15]);

        $client->listStores();
        $client->listStores();

        expect(SleepRecorder::total())->toBe(180_000);
        expect($http->requests)->toHaveCount(8);
    });

    test('has the same default in a request manager built directly', function (): void {
        $manager = ($this->manager)(refusingHttp());

        $response = $manager->send($manager->request(new GetStoreRequest('store-id')));

        expect($response->getStatusCode())->toBe(429);
        expect(SleepRecorder::total())->toBe(90_000);
    });

    test('has no limit in a request manager given null', function (): void {
        $manager = ($this->manager)(refusingHttp(), maxRetryAfterWait: null);

        $manager->send($manager->request(new GetStoreRequest('store-id')));

        expect(SleepRecorder::total())->toBe(300_000);
    });

    test('has the same default in a request manager from the factory', function (): void {
        $factory = new Psr17Factory;
        $manager = (new RequestManagerFactory(
            url: 'https://fga.example.test',
            authorizationHeader: null,
            httpClient: refusingHttp(),
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
            httpResponseFactory: $factory,
            telemetry: null,
        ))->createWithRetries(10);

        $manager->send($manager->request(new GetStoreRequest('store-id')));

        expect(SleepRecorder::total())->toBe(90_000);
    });
});
