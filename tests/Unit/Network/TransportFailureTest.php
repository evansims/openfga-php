<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Network;

use Closure;
use OpenFGA\Authentication\{ClientCredentialAuthentication, TokenAuthentication};
use OpenFGA\{Client, Messages};
use OpenFGA\Events\{EventDispatcher, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{AuthenticationError, AuthenticationException, NetworkError, NetworkException};
use OpenFGA\Network\ExponentialBackoffRetryStrategy;
use OpenFGA\Tests\Support\Http\{ClientFailureException, RecordingHttpClient, RejectedRequestException, TransportException};
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use OpenFGA\Translation\Translator;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\{MessageInterface, RequestInterface};
use ReflectionFunction;
use RuntimeException;
use SplObjectStorage;
use Throwable;
use TypeError;

use function array_slice;
use function is_array;
use function is_object;
use function is_string;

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

/**
 * Collect the texts the SDK put into an exception, without the test framework's state.
 *
 * A dump of an exception also holds the trace arguments of the test framework, which name every test it knows, so a
 * search of it can match a test's name. This reaches what print_r() prints of the exception's own properties and of
 * the arguments of each frame from where it was created out to the Client method the test called. Every other
 * exception it reaches is read the same way, and a test case is skipped. The body of each request and response is
 * added, because print_r() doesn't show what a stream holds.
 *
 * @param  Throwable $exception The exception to read, such as one a retry strategy received
 * @return string    The strings and array keys found, one per line
 */
function transportFailureTexts(Throwable $exception): string
{
    $texts = [];
    $pending = [$exception];
    $seen = new SplObjectStorage;

    while ([] !== $pending) {
        $current = array_pop($pending);

        if (is_string($current)) {
            $texts[] = $current;
        }

        if (is_array($current)) {
            array_push($pending, ...array_keys($current), ...array_values($current));
        }

        if (! is_object($current) || $current instanceof TestCase || isset($seen[$current])) {
            continue;
        }

        $seen[$current] = true;
        $properties = method_exists($current, '__debugInfo') ? $current->__debugInfo() : (array) $current;

        if ($current instanceof Throwable) {
            unset($properties["\0Exception\0trace"], $properties["\0Error\0trace"]);
            $pending[] = transportFailureArguments($current);
        }

        if ($current instanceof MessageInterface) {
            $pending[] = (string) $current->getBody();
        }

        if ($current instanceof Closure) {
            $function = new ReflectionFunction($current);
            $pending[] = $function->getClosureThis();
            $pending[] = $function->getStaticVariables();
        }

        $pending[] = $properties;
    }

    return implode("\n", $texts);
}

/**
 * Get the trace arguments of the SDK and the HTTP client: every frame up to the outermost Client method.
 *
 * @param  Throwable   $exception The exception whose trace to read
 * @return list<mixed> The arguments of each frame, or of the whole trace when no Client method is in it
 */
function transportFailureArguments(Throwable $exception): array
{
    $frames = $exception->getTrace();
    $calls = array_filter($frames, static fn (array $frame): bool => Client::class === ($frame['class'] ?? null));

    return array_column(array_slice($frames, 0, [] === $calls ? null : array_key_last($calls) + 1), 'args');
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

        $texts = transportFailureTexts($received);
        $formParts = ['grant_type', 'client_credentials', 'client_id', 'client_secret', 'SECRET-VALUE'];

        expect($texts)->toContain('issuer.example.test');
        expect(array_filter($formParts, static fn (string $part): bool => str_contains($texts, $part)))->toBe([]);
        expect((string) $received->request()->getBody())->toBe('');
        expect($received->context()['exception'])->toBe($class);
        expect(str_contains(print_r($received, true), 'SECRET-VALUE'))->toBeFalse();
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
