<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Network\{ExponentialBackoffRetryStrategy, RequestContext, RequestManager, RequestMethod};
use OpenFGA\Requests\RequestInterface as ClientRequestInterface;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamFactoryInterface};

use function hrtime;

describe('httpMaxRetryAfterWait', function (): void {
    beforeEach(function (): void {
        $this->throttled = static fn (string $retryAfter): RecordingHttpClient => new RecordingHttpClient(
            static fn (RequestInterface $request, int $n): ResponseInterface => 3 >= $n
                ? RecordingHttpClient::json(429, '{}')->withHeader('Retry-After', $retryAfter)
                : RecordingHttpClient::json(200, '{"stores":[]}'),
        );
        $this->backoff = new RecordingHttpClient(
            static fn (RequestInterface $request, int $n): ResponseInterface => 3 >= $n
                ? RecordingHttpClient::json(429, '{}')
                : RecordingHttpClient::json(200, '{"stores":[]}'),
        );
        $this->tenMilliseconds = new ExponentialBackoffRetryStrategy(
            maxRetries: 5,
            initialDelayMs: 10,
            maxDelayMs: 10,
            backoffFactor: 1.0,
            jitterFactor: 0.0,
        );
    });

    test('a refused response whose wait passes the limit fails without a wait', function (): void {
        $http = ($this->throttled)('10');
        $started = hrtime(true);

        $result = $http->client(options: ['httpMaxRetries' => 3, 'httpMaxRetryAfterWait' => 2.0])->listStores();

        expect($result->failed())->toBeTrue();
        expect($http->requests)->toHaveCount(1);
        expect(hrtime(true) - $started)->toBeLessThan(5_000_000_000);
    });

    test('retrying stops before the wait that would pass the limit', function (): void {
        $result = $this->backoff->client(options: [
            'httpMaxRetries' => 5,
            'httpMaxRetryAfterWait' => 0.025,
            'retryStrategy' => $this->tenMilliseconds,
        ])->listStores();

        expect($result->failed())->toBeTrue();
        expect($this->backoff->requests)->toHaveCount(3);
    });

    test('waits that add up to exactly the limit are still made', function (): void {
        $result = $this->backoff->client(options: [
            'httpMaxRetries' => 5,
            'httpMaxRetryAfterWait' => 0.020,
            'retryStrategy' => $this->tenMilliseconds,
        ])->listStores();

        expect($result->failed())->toBeTrue();
        expect($this->backoff->requests)->toHaveCount(3);
    });

    test('a read refused with 503 whose wait passes the limit fails without a resend', function (): void {
        $http = new RecordingHttpClient(
            static fn (RequestInterface $request, int $n): ResponseInterface => 1 === $n
                ? RecordingHttpClient::json(503, '{}')->withHeader('Retry-After', '10')
                : RecordingHttpClient::json(200, '{"stores":[]}'),
        );

        $result = $http->client(options: ['httpMaxRetries' => 3, 'httpMaxRetryAfterWait' => 2.0])->listStores();

        expect($result->failed())->toBeTrue();
        expect($http->requests)->toHaveCount(1);
    });

    test('a read refused with 503 is retried while its waits stay within the limit', function (): void {
        $http = new RecordingHttpClient(
            static fn (RequestInterface $request, int $n): ResponseInterface => 1 === $n
                ? RecordingHttpClient::json(503, '{}')
                : RecordingHttpClient::json(200, '{"stores":[]}'),
        );

        $result = $http->client(options: [
            'httpMaxRetries' => 3,
            'httpMaxRetryAfterWait' => 0.010,
            'retryStrategy' => $this->tenMilliseconds,
        ])->listStores();

        expect($result->succeeded())->toBeTrue();
        expect($http->requests)->toHaveCount(2);
    });

    test('with no limit every refused response is retried', function (?float $limit): void {
        $result = $this->backoff->client(options: [
            'httpMaxRetries' => 5,
            'httpMaxRetryAfterWait' => $limit,
            'retryStrategy' => $this->tenMilliseconds,
        ])->listStores();

        expect($result->succeeded())->toBeTrue();
        expect($this->backoff->requests)->toHaveCount(4);
    })->with(['null' => [null], 'INF' => [INF]]);

    test('a limit of 0, below 0 or NaN turns response retries off', function (float $limit): void {
        $http = ($this->throttled)('10');

        $result = $http->client(options: ['httpMaxRetries' => 3, 'httpMaxRetryAfterWait' => $limit])->listStores();

        expect($result->failed())->toBeTrue();
        expect($http->requests)->toHaveCount(1);
    })->with(['0.0' => [0.0], '-1.0' => [-1.0], 'NAN' => [NAN]]);

    test('a limit of 0 also stops a retry that would not wait', function (): void {
        $http = ($this->throttled)('0');

        $result = $http->client(options: ['httpMaxRetries' => 3, 'httpMaxRetryAfterWait' => 0.0])->listStores();

        expect($result->failed())->toBeTrue();
        expect($http->requests)->toHaveCount(1);
    });

    test('a transport failure is still retried with a limit of 0', function (): void {
        $http = new RecordingHttpClient(
            static fn (RequestInterface $request, int $n): ResponseInterface => 1 === $n
                ? throw new TransportException($request, 'connection reset') : RecordingHttpClient::json(200, '{"stores":[]}'),
        );

        $result = $http->client(options: [
            'httpMaxRetries' => 1,
            'httpMaxRetryAfterWait' => 0.0,
            'retryStrategy' => new ExponentialBackoffRetryStrategy(maxRetries: 1, initialDelayMs: 0, maxDelayMs: 0),
        ])->listStores();

        expect($result->succeeded())->toBeTrue();
        expect($http->requests)->toHaveCount(2);
    });

    test('the request manager returns the refused response itself', function (): void {
        $refused = RecordingHttpClient::json(429, '{}')->withHeader('Retry-After', '10');
        $http = new RecordingHttpClient(static fn (): ResponseInterface => $refused);
        $factory = new Psr17Factory;
        $manager = new RequestManager(
            url: 'https://fga.example.test',
            maxRetries: 3,
            httpClient: $http,
            httpResponseFactory: $factory,
            httpStreamFactory: $factory,
            httpRequestFactory: $factory,
            maxRetryAfterWait: 2.0,
        );
        $request = new class implements ClientRequestInterface {
            public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
            {
                return new RequestContext(RequestMethod::GET, '/stores', resendable: true);
            }
        };

        expect($manager->send($manager->request($request)))->toBe($refused);
        expect($http->requests)->toHaveCount(1);
    });
});
