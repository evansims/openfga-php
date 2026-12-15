<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Nyholm\Psr7\{Response, Stream};
use OpenFGA\Authentication\TokenAuthentication;
use OpenFGA\Client;
use OpenFGA\Events\{EventDispatcher, HttpResponseReceivedEvent};
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Responses\StreamedListObjectsResponseInterface;
use OpenFGA\Tests\Support\Http\RecordingHttpClient;
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamInterface};
use ReflectionParameter;
use RuntimeException;

use function strlen;

function oversizedBody(): string
{
    return '{"stores":[],"continuation_token":"' . str_repeat('a', 2000) . '"}';
}

test('a response body over the limit fails the call', function (): void {
    $body = '{"stores":[],"continuation_token":"' . str_repeat('a', 2000) . '"}';
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, $body));

    $error = $http->client(options: ['httpMaxResponseBytes' => 1024])->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toContain('1024');
});

test('a response body at the limit succeeds', function (): void {
    $prefix = '{"stores":[],"continuation_token":"';
    $body = $prefix . str_repeat('a', 1024 - strlen($prefix) - 2) . '"}';
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, $body));

    expect(strlen($body))->toBe(1024);
    expect($http->client(options: ['httpMaxResponseBytes' => 1024])->listStores()->succeeded())->toBeTrue();
});

test('the size error names the limit and carries the redacted request and the response', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, oversizedBody()));
    $client = $http->client(new TokenAuthentication('SECRET-VALUE'), ['httpMaxResponseBytes' => 1024]);

    $error = $client->listStores()->err();

    expect($error->context()['message'])->toBe('The response is larger than the limit of 1024 bytes');
    expect($error->request()->getHeaderLine('Authorization'))->toBe('[redacted]');
    expect($error->response())->toBeInstanceOf(ResponseInterface::class);
    expect($error->response()->getStatusCode())->toBe(200);
});

test('a limit below one byte is raised to one byte', function (int $limit): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, '{"stores":[]}'));

    $error = $http->client(options: ['httpMaxResponseBytes' => $limit])->listStores()->err();

    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toBe('The response is larger than the limit of 1 bytes');
})->with([0, -1]);

test('a declared length over the limit fails without reading the body', function (): void {
    $body = $this->createStub(StreamInterface::class);
    $body->method('read')->willThrowException(new RuntimeException('the body was read'));
    $body->method('getContents')->willThrowException(new RuntimeException('the body was read'));
    $body->method('__toString')->willThrowException(new RuntimeException('the body was read'));

    $http = new RecordingHttpClient(fn () => new Response(
        200,
        ['Content-Type' => 'application/json', 'Content-Length' => '999999'],
        $body,
    ));

    $error = $http->client(options: ['httpMaxResponseBytes' => 1024])->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toBe('The response is larger than the limit of 1024 bytes');
});

test('a missing or unusable Content-Length does not disable the limit', function (?string $length): void {
    $headers = ['Content-Type' => 'application/json'];

    if (null !== $length) {
        $headers['Content-Length'] = $length;
    }

    $http = new RecordingHttpClient(fn () => new Response(200, $headers, str_repeat(' ', 2000) . '{"stores":[]}'));

    $error = $http->client(options: ['httpMaxResponseBytes' => 1024])->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toBe('The response is larger than the limit of 1024 bytes');
})->with([
    'absent' => [null],
    'not a number' => ['abc'],
    'negative' => ['-1'],
    'overflowing' => ['99999999999999999999'],
    'smaller than the body' => ['10'],
]);

test('a body that cannot be rewound still parses under the limit', function (): void {
    $text = '{"stores":[{"id":"01HXYZ","name":"documents","created_at":"2024-01-01T00:00:00Z",'
        . '"updated_at":"2024-01-01T00:00:00Z"}],"continuation_token":""}';
    $inner = Stream::create($text);

    $body = $this->createStub(StreamInterface::class);
    $body->method('isSeekable')->willReturn(false);
    $body->method('isReadable')->willReturn(true);
    $body->method('eof')->willReturnCallback(fn (): bool => $inner->eof());
    $body->method('read')->willReturnCallback(fn (int $length): string => $inner->read($length));
    $body->method('getContents')->willReturnCallback(fn (): string => $inner->getContents());
    $body->method('rewind')->willThrowException(new RuntimeException('the body cannot be rewound'));
    $body->method('seek')->willThrowException(new RuntimeException('the body cannot be rewound'));

    $http = new RecordingHttpClient(fn () => new Response(200, ['Content-Type' => 'application/json'], $body));
    $client = $http->client(options: ['httpMaxResponseBytes' => 1024]);

    $result = $client->listStores();

    expect($result->succeeded())->toBeTrue();
    expect($result->unwrap()->getStores()->count())->toBe(1);
    expect((string) $client->getLastResponse()->getBody())->toBe($text);
});

test('an error response over the limit fails with the size error', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(500, oversizedBody()));

    $error = $http->client(options: ['httpMaxResponseBytes' => 1024])->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toBe('The response is larger than the limit of 1024 bytes');
});

test('the streamed list is not subject to the body limit', function (): void {
    $expected = [];
    $body = '';

    for ($i = 0; 5000 > strlen($body); ++$i) {
        $expected[] = 'document:' . $i;
        $body .= '{"result":{"object":"document:' . $i . '"}}' . "\n";
    }

    $http = new RecordingHttpClient(fn () => new Response(200, ['Content-Type' => 'application/x-ndjson'], $body));

    $result = $http->client(options: ['httpMaxResponseBytes' => 1024])->streamedListObjects(
        store: 'store-1',
        model: 'model-1',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    );

    $objects = array_map(
        static fn (StreamedListObjectsResponseInterface $item): string => $item->getObject(),
        iterator_to_array($result->unwrap(), false),
    );

    expect(strlen($body))->toBeGreaterThanOrEqual(5000);
    expect($objects)->toBe($expected);
});

test('the default limit is 64 MiB', function (): void {
    $parameter = new ReflectionParameter([Client::class, '__construct'], 'httpMaxResponseBytes');

    expect($parameter->getDefaultValue())->toBe(67108864);
});

test('the failed call fires the response event with the size error', function (): void {
    $events = [];
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(
        HttpResponseReceivedEvent::class,
        static function (HttpResponseReceivedEvent $event) use (&$events): void {
            $events[] = $event;
        },
    );

    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(200, oversizedBody()));
    $client = $http->client(options: ['httpMaxResponseBytes' => 1024, 'eventDispatcher' => $dispatcher]);

    $error = $client->listStores()->err();

    expect($events)->toHaveCount(1);
    expect($events[0]->isSuccessful())->toBeFalse();
    expect($events[0]->getException())->toBe($error);
    expect($events[0]->getResponse())->toBe($error->response());
    expect($client->getLastResponse())->toBe($error->response());
});

test('a streamed list answered with an error over the limit fails with the size error', function (): void {
    $http = new RecordingHttpClient(fn () => RecordingHttpClient::json(500, oversizedBody()));

    $result = $http->client(options: ['httpMaxResponseBytes' => 1024])->streamedListObjects(
        store: 'store-1',
        model: 'model-1',
        type: 'document',
        relation: 'viewer',
        user: 'user:anne',
    );

    expect($result->failed())->toBeTrue();

    $error = $result->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toBe('The response is larger than the limit of 1024 bytes');
});

test('a body that returns an empty read before its end passes on only the bytes that were read', function (): void {
    $text = '{"stores":[],"continuation_token":"' . str_repeat('a', 20000) . '"}';
    $inner = Stream::create($text);
    $reads = 0;
    $counted = '';

    $body = $this->createStub(StreamInterface::class);
    $body->method('isSeekable')->willReturn(true);
    $body->method('isReadable')->willReturn(true);
    $body->method('getSize')->willReturnCallback(fn (): ?int => $inner->getSize());
    $body->method('eof')->willReturnCallback(fn (): bool => $inner->eof());
    $body->method('rewind')->willReturnCallback(fn () => $inner->rewind());
    $body->method('getContents')->willReturnCallback(fn (): string => $inner->getContents());
    $body->method('__toString')->willReturnCallback(fn (): string => (string) $inner);
    $body->method('read')->willReturnCallback(function (int $length) use ($inner, &$reads, &$counted): string {
        if (2 === ++$reads) {
            return '';
        }

        $chunk = $inner->read(min($length, 100));
        $counted .= $chunk;

        return $chunk;
    });

    $http = new RecordingHttpClient(fn () => new Response(200, ['Content-Type' => 'application/json'], $body));
    $client = $http->client(options: ['httpMaxResponseBytes' => 1024]);

    $result = $client->listStores();

    expect(strlen($text))->toBe(20037);
    expect($result->failed())->toBeTrue();
    expect(strlen($counted))->toBeLessThanOrEqual(1024);
    expect((string) $client->getLastResponse()->getBody())->toBe($counted);
});

test('a body that fails to read is reported with the response of the call that read it', function (): void {
    $events = [];
    $dispatcher = new EventDispatcher;
    $dispatcher->addListener(
        HttpResponseReceivedEvent::class,
        static function (HttpResponseReceivedEvent $event) use (&$events): void {
            $events[] = $event;
        },
    );

    $body = $this->createStub(StreamInterface::class);
    $body->method('isSeekable')->willReturn(false);
    $body->method('isReadable')->willReturn(true);
    $body->method('eof')->willReturn(false);
    $body->method('read')->willThrowException(new RuntimeException('the connection was reset'));

    $first = RecordingHttpClient::json(200, '{"stores":[]}');
    $second = new Response(200, ['Content-Type' => 'application/json'], $body);

    $http = new RecordingHttpClient(fn (RequestInterface $request, int $number) => 1 === $number ? $first : $second);
    $client = $http->client(options: ['eventDispatcher' => $dispatcher]);

    expect($client->listStores()->succeeded())->toBeTrue();

    $error = $client->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Request);
    expect($error->context()['message'])->toBe('the connection was reset');
    expect($error->context()['exception'])->toBe(RuntimeException::class);
    expect($error->getPrevious())->toBeNull();
    expect($error->response())->toBe($second);
    expect($events)->toHaveCount(2);
    expect($events[1]->isSuccessful())->toBeFalse();
    expect($events[1]->getException())->toBe($error);
    expect($events[1]->getResponse())->toBe($second);
    expect($client->getLastResponse())->toBe($second);
});

test('a body that fails while being read fails the call with a request failure', function (string $method): void {
    $inner = Stream::create('{"stores":[]}');
    $body = $this->createStub(StreamInterface::class);
    $body->method('isSeekable')->willReturn(true);
    $body->method('isReadable')->willReturn(true);
    $body->method('eof')->willReturnCallback(fn (): bool => $inner->eof());
    $body->method('read')->willReturnCallback(fn (int $length): string => $inner->read($length));
    $body->method('rewind')->willReturnCallback(fn () => $inner->rewind());
    $body->method($method)->willThrowException(new RuntimeException(str_repeat('x', 20_000)));

    $http = new RecordingHttpClient(fn () => new Response(200, ['Content-Type' => 'application/json'], $body));
    $error = $http->client(new TokenAuthentication('SECRET-VALUE'))->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Request);
    expect($error->context()['message'])->toBe(str_repeat('x', 8_192));
    expect($error->context()['exception'])->toBe(RuntimeException::class);
    expect($error->getPrevious())->toBeNull();
    expect($error->request()->getHeaderLine('Authorization'))->toBe('[redacted]');
})->with(['rewind', 'eof', 'read']);

test('a declared length with as many digits as the limit is compared by value', function (string $length, bool $passes): void {
    $http = new RecordingHttpClient(fn () => new Response(
        200,
        ['Content-Type' => 'application/json', 'Content-Length' => $length],
        '{"stores":[]}',
    ));

    $result = $http->client(options: ['httpMaxResponseBytes' => 1024])->listStores();

    expect($result->succeeded())->toBe($passes);

    if (! $passes) {
        expect($result->err()->kind())->toBe(NetworkError::Unexpected);
        expect($result->err()->context()['message'])->toBe('The response is larger than the limit of 1024 bytes');
    }
})->with([
    'one below the limit' => ['1023', true],
    'equal to the limit' => ['1024', true],
    'one above the limit' => ['1025', false],
    'one below the limit with leading zeros' => ['0001023', true],
    'equal to the limit with leading zeros' => ['0001024', true],
    'one above the limit with leading zeros' => ['0001025', false],
]);

test('a body that cannot be rewound and is over the limit fails after reading one byte more than the limit', function (): void {
    $inner = Stream::create(str_repeat(' ', 2000) . '{"stores":[]}');
    $read = 0;

    $body = $this->createStub(StreamInterface::class);
    $body->method('isSeekable')->willReturn(false);
    $body->method('isReadable')->willReturn(true);
    $body->method('eof')->willReturnCallback(fn (): bool => $inner->eof());
    $body->method('read')->willReturnCallback(function (int $length) use ($inner, &$read): string {
        $chunk = $inner->read($length);
        $read += strlen($chunk);

        return $chunk;
    });
    $body->method('rewind')->willThrowException(new RuntimeException('the body cannot be rewound'));
    $body->method('seek')->willThrowException(new RuntimeException('the body cannot be rewound'));

    $http = new RecordingHttpClient(fn () => new Response(200, ['Content-Type' => 'application/json'], $body));

    $error = $http->client(options: ['httpMaxResponseBytes' => 1024])->listStores()->err();

    expect($error)->toBeInstanceOf(NetworkException::class);
    expect($error->kind())->toBe(NetworkError::Unexpected);
    expect($error->context()['message'])->toBe('The response is larger than the limit of 1024 bytes');
    expect($read)->toBe(1025);
});
