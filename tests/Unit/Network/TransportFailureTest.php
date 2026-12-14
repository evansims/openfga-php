<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use OpenFGA\Authentication\TokenAuthentication;
use OpenFGA\Events\{EventDispatcher, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Network\ExponentialBackoffRetryStrategy;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

test('a transport failure carries nothing from the HTTP client', function (int $retries): void {
    $http = new RecordingHttpClient(fn (RequestInterface $request) => throw new TransportException($request, 'connection refused'));
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), [
        'httpMaxRetries' => $retries,
        'retryStrategy' => 0 === $retries ? null : new ExponentialBackoffRetryStrategy(maxRetries: $retries, initialDelayMs: 0),
    ]);

    $error = $client->listStores()->err();

    expect($http->requests)->toHaveCount($retries + 1);
    $http->requests = [];

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Request);
    expect($error->getPrevious())->toBeNull();
    expect($error->previous())->toBeNull();
    expect($error->context()['exception'])->toBe(TransportException::class);
    expect($error->context()['message'])->toContain('connection refused');
    expect($error->request()->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect(print_r($error, true))->not->toContain('SECRET-VALUE');
    expect(json_encode($error->getTrace(), JSON_PARTIAL_OUTPUT_ON_ERROR))->not->toContain('SECRET-VALUE');
})->with([0, 2]);

test('a failure that is not a PSR-18 transport exception is still not retried', function (): void {
    $http = new RecordingHttpClient(fn () => throw new RuntimeException('broken client'));
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), [
        'httpMaxRetries' => 2,
        'retryStrategy' => new ExponentialBackoffRetryStrategy(maxRetries: 2, initialDelayMs: 0),
    ]);

    $error = $client->listStores()->err();

    expect($http->requests)->toHaveCount(1);
    expect($error->kind())->toBe(NetworkError::Request);
    expect($error->getPrevious())->toBeNull();
    expect($error->context()['exception'])->toBe(RuntimeException::class);
    expect($error->context()['message'])->toContain('broken client');
});

test('the retry strategy and telemetry receive the SDK exception for a transport failure', function (int $retries): void {
    $strategy = new RecordingRetryStrategy;
    $telemetry = new MockTelemetry;
    $http = new RecordingHttpClient(fn (RequestInterface $request) => throw new TransportException($request, 'connection refused'));
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), [
        'httpMaxRetries' => $retries,
        'retryStrategy' => $strategy,
        'telemetry' => $telemetry,
    ]);

    $error = $client->listStores()->err();

    expect($http->requests)->toHaveCount(1);
    $http->requests = [];

    $received = [...$strategy->exceptions, ...$telemetry->httpExceptions];

    expect($strategy->exceptions)->toHaveCount($retries);
    expect($telemetry->httpExceptions)->toHaveCount(1);

    foreach ($received as $exception) {
        expect($exception)->toBeInstanceOf(NetworkException::class);
        expect($exception->kind())->toBe(NetworkError::Request);
        expect($exception->getPrevious())->toBeNull();
        expect($exception->context()['exception'])->toBe(TransportException::class);
        expect(print_r($exception, true))->not->toContain('SECRET-VALUE');
    }

    expect($error)->toBe($telemetry->httpExceptions[0]);
})->with([0, 1]);

test('the failed response event carries no HTTP client exception', function (): void {
    $events = [];
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(HttpResponseReceivedEvent::class, function (HttpResponseReceivedEvent $event) use (&$events): void {
        $events[] = $event;
    });
    $http = new RecordingHttpClient(fn (RequestInterface $request) => throw new TransportException($request, 'connection refused'));
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), ['eventDispatcher' => $dispatcher]);

    expect($client->listStores()->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
    $http->requests = [];

    expect($events)->toHaveCount(1);

    $exception = $events[0]->getException();

    expect($exception)->toBeInstanceOf(NetworkException::class);
    expect($exception->getPrevious())->toBeNull();
    expect(print_r($exception, true))->not->toContain('SECRET-VALUE');
});
