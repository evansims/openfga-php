<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Network\ExponentialBackoffRetryStrategy;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

use function array_column;

describe('retry telemetry', function (): void {
    beforeEach(function (): void {
        $this->refused = static fn (): ResponseInterface => RecordingHttpClient::json(429, '{}')
            ->withHeader('Retry-After', '0');
        $this->answered = static fn (): ResponseInterface => RecordingHttpClient::json(
            200,
            '{"stores":[],"continuation_token":""}',
        );
        $this->clientOptions = static fn (MockTelemetry $telemetry, int $retries = 3): array => [
            'telemetry' => $telemetry,
            'httpMaxRetries' => $retries,
            'retryStrategy' => new ExponentialBackoffRetryStrategy(maxRetries: 3, initialDelayMs: 0),
        ];
    });

    test('records a retry after a refused response with its wait', function (): void {
        $http = new RecordingHttpClient(fn (RequestInterface $r, int $n): ResponseInterface => 1 === $n
            ? ($this->refused)()
            : ($this->answered)());

        $http->client(null, ($this->clientOptions)($telemetry = new MockTelemetry))->listStores();

        expect($telemetry->retries)->toBe([
            ['endpoint' => '/stores', 'attempt' => 2, 'delayMs' => 0, 'outcome' => 'retry', 'exception' => null],
        ]);
    });

    test('records a retry after a transport failure with the failure', function (): void {
        $http = new RecordingHttpClient(fn (RequestInterface $r, int $n): ResponseInterface => match ($n) {
            1 => throw new TransportException($r, 'connection refused'),
            default => ($this->answered)(),
        });

        $http->client(null, ($this->clientOptions)($telemetry = new MockTelemetry))->listStores();

        expect($telemetry->retries)->toHaveCount(1);
        expect($telemetry->retries[0]['endpoint'])->toBe('/stores');
        expect($telemetry->retries[0]['attempt'])->toBe(2);
        expect($telemetry->retries[0]['outcome'])->toBe('retry');
        expect($telemetry->retries[0]['exception'])->toBeInstanceOf(NetworkException::class);
        expect($telemetry->retries[0]['delayMs'])->toBeInt()->toBeGreaterThanOrEqual(0)->toBeLessThanOrEqual(1000);
    });

    test('records a transport retry and a refused-response retry once each', function (): void {
        $http = new RecordingHttpClient(fn (RequestInterface $r, int $n): ResponseInterface => match ($n) {
            1 => throw new TransportException($r, 'connection refused'),
            2 => ($this->refused)(),
            default => ($this->answered)(),
        });

        $http->client(null, ($this->clientOptions)($telemetry = new MockTelemetry))->listStores();

        expect(array_column($telemetry->retries, 'attempt'))->toBe([2, 3]);
        expect($telemetry->retries[0]['exception'])->toBeInstanceOf(NetworkException::class);
        expect($telemetry->retries[1]['exception'])->toBeNull();
    });

    test('records no retry for a request answered at once', function (): void {
        $http = new RecordingHttpClient(fn (): ResponseInterface => ($this->answered)());

        $http->client(null, ($this->clientOptions)($telemetry = new MockTelemetry))->listStores();

        expect($telemetry->retries)->toBe([]);
    });

    test('records no retry beyond the budget', function (): void {
        $http = new RecordingHttpClient(fn (): ResponseInterface => ($this->refused)());

        $http->client(null, ($this->clientOptions)($telemetry = new MockTelemetry, 1))->listStores();

        expect($http->requests)->toHaveCount(2);
        expect($telemetry->retries)->toHaveCount(1);
        expect($telemetry->retries[0]['attempt'])->toBe(2);
    });

    test('a provider that throws while recording a retry does not change the outcome', function (bool $fail): void {
        $http = new RecordingHttpClient(fn (RequestInterface $r, int $n): ResponseInterface => match (true) {
            1 === $n && $fail => throw new TransportException($r, 'connection refused'),
            1 === $n => ($this->refused)(),
            default => ($this->answered)(),
        });
        $telemetry = new MockTelemetry(['recordRetryAttempt']);

        $result = $http->client(null, ($this->clientOptions)($telemetry))->listStores();

        expect($result->succeeded())->toBeTrue();
        expect($http->requests)->toHaveCount(2);
    })->with(['after a refused response' => [false], 'after a transport failure' => [true]]);
});
