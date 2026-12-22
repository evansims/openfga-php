<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Authentication\TokenAuthentication;
use OpenFGA\{Client, Language};
use OpenFGA\Network\RetryStrategyInterface;
use OpenFGA\Tests\Support\Http\{RecordingHttpClient, TransportException};
use OpenFGA\Tests\Support\Network\RecordingRetryStrategy;
use OpenFGA\Tests\Support\Observability\MockTelemetry;
use Psr\Http\Message\RequestInterface;
use Throwable;

use function array_slice;
use function implode;

test('a dumped client shows settings and class names only', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"stores":[]}'));
    $client = $http->client(new TokenAuthentication('s3cr3t-key'));
    $client->listStores();

    expect($client->__debugInfo())->toBe([
        'url' => 'https://fga.example.test',
        'language' => Language::English->value,
        'httpMaxRetries' => 0,
        'httpMaxRetryAfterWait' => 90.0,
        'httpMaxResponseBytes' => 16_777_216,
        'authentication' => TokenAuthentication::class,
        'httpClient' => RecordingHttpClient::class,
        'retryStrategy' => null,
        'telemetry' => null,
    ]);
    expect(print_r($client, true))->not->toContain('s3cr3t-key')->not->toContain('requests');
});

test('a dumped client shows the same print_r() as before it held a wrapped HTTP client', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"stores":[]}'));
    $client = $http->client(new TokenAuthentication('s3cr3t-key'));
    $client->listStores();

    expect(print_r($client, true))->toBe(implode("\n", [
        'OpenFGA\Client Object',
        '(',
        '    [url] => https://fga.example.test',
        '    [language] => en',
        '    [httpMaxRetries] => 0',
        '    [httpMaxRetryAfterWait] => 90',
        '    [httpMaxResponseBytes] => 16777216',
        '    [authentication] => OpenFGA\Authentication\TokenAuthentication',
        '    [httpClient] => OpenFGA\Tests\Support\Http\RecordingHttpClient',
        '    [retryStrategy] => ',
        '    [telemetry] => ',
        ')',
        '',
    ]));
});

test('a dumped client names every collaborator it was given', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"stores":[]}'));
    $client = $http->client(new TokenAuthentication('s3cr3t-key'), [
        'retryStrategy' => new RecordingRetryStrategy,
        'telemetry' => new MockTelemetry,
    ]);

    expect(array_slice($client->__debugInfo(), 5))->toBe([
        'authentication' => TokenAuthentication::class,
        'httpClient' => RecordingHttpClient::class,
        'retryStrategy' => RecordingRetryStrategy::class,
        'telemetry' => MockTelemetry::class,
    ]);
});

test('a dumped client built with only a URL shows its defaults', function (): void {
    expect((new Client(url: 'https://fga.example.test'))->__debugInfo())->toBe([
        'url' => 'https://fga.example.test',
        'language' => Language::English->value,
        'httpMaxRetries' => 3,
        'httpMaxRetryAfterWait' => 90.0,
        'httpMaxResponseBytes' => 16_777_216,
        'authentication' => null,
        'httpClient' => null,
        'retryStrategy' => null,
        'telemetry' => null,
    ]);
});

test('a dumped client shows httpMaxRetryAfterWait as given, not as clamped', function (float $limit): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"stores":[]}'));

    expect($http->client(options: ['httpMaxRetryAfterWait' => $limit])->__debugInfo()['httpMaxRetryAfterWait'])
        ->toBe($limit);
})->with([2.0, 0.0, -1.0, INF]);

test('a dumped client names an anonymous collaborator without its file path', function (): void {
    $strategy = new class implements RetryStrategyInterface {
        public function execute(callable $operation, array $config = []): mixed
        {
            return $operation();
        }

        public function getRetryDelay(int $attempt, array $config = []): int
        {
            return 0;
        }

        public function isRetryable(Throwable $exception): bool
        {
            return false;
        }
    };
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"stores":[]}'));
    $shown = $http->client(options: ['retryStrategy' => $strategy])->__debugInfo()['retryStrategy'];

    expect($shown)->toBe(RetryStrategyInterface::class . '@anonymous')
        ->toContain('@anonymous')
        ->not->toContain("\0")
        ->not->toContain('/')
        ->not->toContain('.php');
});

test('a dumped SDK exception does not show the HTTP client', function (): void {
    $http = new RecordingHttpClient(
        fn (RequestInterface $request) => throw new TransportException($request, 'connection reset'),
    );
    $result = $http->client(new TokenAuthentication('s3cr3t-key'))->listStores();

    expect($result->err()->context()['exception'])->toBe(TransportException::class);

    $trace = print_r($result->err()->getTrace(), true);
    ob_start();
    var_dump($result->err());
    $dump = (string) ob_get_clean();

    expect($trace)->toContain('OpenFGA\\Client Object')
        ->toContain('[httpClient] => ' . RecordingHttpClient::class . "\n");

    foreach ([$trace, $dump] as $output) {
        expect($output)->not->toContain('s3cr3t-key')->not->toContain('[requests]')->not->toContain('["requests"]');
    }
});
