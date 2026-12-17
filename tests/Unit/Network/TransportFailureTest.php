<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use OpenFGA\Authentication\{ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\Events\{EventDispatcher, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, NetworkError, NetworkException};
use OpenFGA\Messages;
use OpenFGA\Network\ExponentialBackoffRetryStrategy;
use OpenFGA\Tests\Support\Http\{ClientFailureException, RecordingHttpClient, RejectedRequestException, TransportException};
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use OpenFGA\Translation\Translator;
use Psr\Http\Message\RequestInterface;
use RuntimeException;
use Throwable;
use TypeError;

test('a transport failure carries nothing from the HTTP client', function (int $retries): void {
    $http = new RecordingHttpClient(
        fn (RequestInterface $request) => throw new TransportException($request, 'connection refused'),
    );
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), [
        'httpMaxRetries' => $retries,
        'retryStrategy' => 0 === $retries ? null : new ExponentialBackoffRetryStrategy(
            maxRetries: $retries,
            initialDelayMs: 0,
        ),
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
    expect(leakingDumpers([
        'print_r' => print_r($error, true),
        'trace' => (string) json_encode($error->getTrace(), JSON_PARTIAL_OUTPUT_ON_ERROR),
    ]))->toBe([]);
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
    $http = new RecordingHttpClient(
        fn (RequestInterface $request) => throw new TransportException($request, 'connection refused'),
    );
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
        expect(leakingDumpers(['print_r' => print_r($exception, true)]))->toBe([]);
    }

    expect($error)->toBe($telemetry->httpExceptions[0]);
})->with([0, 1]);

test('the failed response event carries no HTTP client exception', function (): void {
    $events = [];
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(HttpResponseReceivedEvent::class, function (HttpResponseReceivedEvent $event) use (
        &$events,
    ): void {
        $events[] = $event;
    });
    $http = new RecordingHttpClient(
        fn (RequestInterface $request) => throw new TransportException($request, 'connection refused'),
    );
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), ['eventDispatcher' => $dispatcher]);

    expect($client->listStores()->failed())->toBeTrue();
    expect($http->requests)->toHaveCount(1);
    $http->requests = [];

    expect($events)->toHaveCount(1);

    $exception = $events[0]->getException();

    expect($exception)->toBeInstanceOf(NetworkException::class);
    expect($exception->getPrevious())->toBeNull();
    expect(leakingDumpers(['print_r' => print_r($exception, true)]))->toBe([]);
});

dataset('client throwables', [
    'a PSR-18 network exception' => [TransportException::class],
    'a PSR-18 request exception' => [RejectedRequestException::class],
    'a bare PSR-18 client exception' => [ClientFailureException::class],
    'a RuntimeException' => [RuntimeException::class],
    'a TypeError' => [TypeError::class],
]);

function transportFailureFor(
    string $class,
    RequestInterface $request,
    string $message = 'connection refused',
): Throwable {
    return match ($class) {
        TransportException::class => new TransportException($request, $message),
        RejectedRequestException::class => new RejectedRequestException($request, $message),
        ClientFailureException::class => new ClientFailureException($request, $message),
        RuntimeException::class => new RuntimeException($message),
        TypeError::class => new TypeError($message),
    };
}

function transportFailureRequest(Throwable $thrown): RequestInterface
{
    $request = $thrown->getTrace()[0]['args'][1] ?? null;

    if (! $request instanceof RequestInterface) {
        throw new RuntimeException('the exception does not hold the request in its trace');
    }

    return $request;
}

test('whatever the HTTP client throws reaches the retry strategy and telemetry as a redacted request failure', function (string $class, int $retries): void {
    $strategy = new RecordingRetryStrategy;
    $telemetry = new MockTelemetry;
    $thrown = [];
    $http = new RecordingHttpClient(function (RequestInterface $request) use ($class, &$thrown): never {
        throw $thrown[] = transportFailureFor($class, $request);
    });
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), [
        'httpMaxRetries' => $retries,
        'retryStrategy' => $strategy,
        'telemetry' => $telemetry,
    ]);

    $error = $client->listStores()->err();

    expect($thrown)->toHaveCount(1);
    expect(transportFailureRequest($thrown[0])->getHeaderLine('Authorization'))->toBe('Bearer SECRET-VALUE');
    $thrown = [];
    $http->requests = [];

    expect($strategy->exceptions)->toHaveCount($retries);
    expect($telemetry->httpExceptions)->toHaveCount(1);

    foreach ([...$strategy->exceptions, ...$telemetry->httpExceptions] as $received) {
        expect($received)->toBeInstanceOf(NetworkException::class);
        expect($received->kind())->toBe(NetworkError::Request);
        expect($received->getPrevious())->toBeNull();
        expect($received->request()->getHeaderLine('Authorization'))->toBe('[redacted]');
        expect($received->context()['exception'])->toBe($class);
        expect(str_contains(print_r($received, true), 'SECRET-VALUE'))->toBeFalse();
    }

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Request);
    expect($error->getPrevious())->toBeNull();
    expect($error->context()['exception'])->toBe($class);
    expect(str_contains(print_r($error, true), 'SECRET-VALUE'))->toBeFalse();
})->with('client throwables')->with(['retry branch' => [1], 'zero-retry branch' => [0]]);

test('whatever the HTTP client throws for the token request reaches the retry strategy and telemetry without the secret', function (string $class, int $retries): void {
    $strategy = new RecordingRetryStrategy;
    $telemetry = new MockTelemetry;
    $thrown = [];
    $http = new RecordingHttpClient(function (RequestInterface $request) use ($class, &$thrown): never {
        throw $thrown[] = transportFailureFor($class, $request);
    });
    $client = $http->client(new ClientCredentialAuthentication(
        'id',
        'SECRET-VALUE',
        'aud',
        'https://issuer.example.test',
    ), [
        'httpMaxRetries' => $retries,
        'retryStrategy' => $strategy,
        'telemetry' => $telemetry,
    ]);

    $error = $client->listStores()->err();

    expect($thrown)->toHaveCount(1);
    expect($http->requests[0]->getUri()->getHost())->toBe('issuer.example.test');
    expect((string) transportFailureRequest($thrown[0])->getBody())->toContain('SECRET-VALUE');
    $thrown = [];
    $http->requests = [];

    expect($strategy->exceptions)->toHaveCount($retries);
    expect($telemetry->httpExceptions)->toHaveCount(1);

    foreach ([...$strategy->exceptions, ...$telemetry->httpExceptions] as $received) {
        expect($received)->toBeInstanceOf(NetworkException::class);
        expect($received->kind())->toBe(NetworkError::Request);
        expect($received->getPrevious())->toBeNull();
        expect((string) $received->request()->getBody())->toBe('');
        expect($received->context()['exception'])->toBe($class);
        expect(str_contains(print_r($received, true), 'SECRET-VALUE'))->toBeFalse();
        expect(str_contains(print_r($received, true), 'client_secret'))->toBeFalse();
    }

    expect($error)->toBeInstanceOf(AuthenticationException::class);
    expect($error->kind())->toBe(AuthenticationError::TokenRequestFailed);
    expect($error->getPrevious())->toBeNull();
    expect($error->getMessage())->not->toContain('SECRET-VALUE')->not->toContain('client_secret');
    expect(json_encode($error->context()))->not->toContain('SECRET-VALUE')->not->toContain('client_secret');
})->with('client throwables')->with(['retry branch' => [1], 'zero-retry branch' => [0]]);

test('the default retry strategy retries the same client failures as before', function (string $class, bool $retried): void {
    $http = new RecordingHttpClient(fn (RequestInterface $request) => throw transportFailureFor($class, $request));
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), [
        'httpMaxRetries' => 2,
        'retryStrategy' => new ExponentialBackoffRetryStrategy(maxRetries: 2, initialDelayMs: 0, maxDelayMs: 0),
    ]);

    $error = $client->listStores()->err();

    expect($error->kind())->toBe(NetworkError::Request);
    expect($http->requests)->toHaveCount($retried ? 3 : 1);
})->with([
    'a PSR-18 network exception' => [TransportException::class, true],
    'a PSR-18 request exception' => [RejectedRequestException::class, true],
    'a bare PSR-18 client exception' => [ClientFailureException::class, false],
    'a RuntimeException' => [RuntimeException::class, false],
    'a TypeError' => [TypeError::class, false],
]);

test('a long message from the HTTP client is cut to 8 KiB', function (): void {
    $http = new RecordingHttpClient(
        fn (RequestInterface $request) => throw new TransportException($request, str_repeat('x', 20_000)),
    );

    $error = $http->client()->listStores()->err();

    expect($error->context()['message'])
        ->toBe(Translator::trans(Messages::NETWORK_ERROR, ['message' => str_repeat('x', 8_192)]));
});
