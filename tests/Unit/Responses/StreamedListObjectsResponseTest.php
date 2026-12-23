<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Responses;

use Closure;
use Error;
use Generator;
use Nyholm\Psr7\{Request, Response};
use OpenFGA\Exceptions\{NetworkError, NetworkException, SerializationError, SerializationException};
use OpenFGA\Messages;
use OpenFGA\Responses\StreamedListObjectsResponse;
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Http\ScriptedStream;
use OpenFGA\Tests\Support\Responses\SimpleStream;
use OpenFGA\Translation\Translator;
use Psr\Http\Message\{RequestInterface, ResponseInterface, StreamInterface};
use ReflectionFunction;
use RuntimeException;
use SplObjectStorage;

use function is_array;
use function is_object;
use function is_string;
use function strlen;

function streamedResultLine(int $bytes): string
{
    $prefix = '{"result":{"object":"document:';
    $suffix = '"}}';

    return $prefix . str_repeat('a', $bytes - strlen($prefix) - strlen($suffix)) . $suffix;
}

/**
 * Report whether any string reachable from a value contains a needle, without building a string of the value.
 *
 * Reaches what print_r() prints: array keys and values, every property of an object whatever its visibility,
 * what __debugInfo() returns, and the bound object and static variables of a closure. Each object is walked once.
 *
 * @param mixed  $value  The value to search, for example an exception's trace
 * @param string $needle The text to find, for example 'held-marker-7a3f'
 */
function streamedValueHolds(mixed $value, string $needle): bool
{
    $pending = [$value];
    $seen = new SplObjectStorage;

    while ([] !== $pending) {
        $current = array_pop($pending);

        if (is_string($current) && str_contains($current, $needle)) {
            return true;
        }

        if (is_array($current)) {
            foreach ($current as $key => $item) {
                $pending[] = $key;
                $pending[] = $item;
            }
        }

        if (! is_object($current) || isset($seen[$current])) {
            continue;
        }

        $seen[$current] = true;
        $pending[] = (array) $current;

        if (method_exists($current, '__debugInfo')) {
            $pending[] = $current->__debugInfo();
        }

        if ($current instanceof Closure) {
            $function = new ReflectionFunction($current);
            $pending[] = $function->getClosureThis();
            $pending[] = $function->getStaticVariables();
        }
    }

    return false;
}

/**
 * @param list<string>      $seen
 * @param ResponseInterface $response
 * @param RequestInterface  $request
 */
function readStreamedObjects(ResponseInterface $response, RequestInterface $request, array &$seen): void
{
    foreach (StreamedListObjectsResponse::fromResponse($response, $request, new SchemaValidator) as $item) {
        $seen[] = $item->getObject();
    }
}

describe('StreamedListObjectsResponse', function (): void {
    test('creates response with object identifier', function (): void {
        $response = new StreamedListObjectsResponse('document:budget-2024');

        expect($response->getObject())->toBe('document:budget-2024');
    });

    test('processes streaming response successfully', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        // Create streaming data with multiple objects
        $streamData = implode("\n", [
            '{"result":{"object":"document:budget-2024"}}',
            '{"result":{"object":"document:proposal-2024"}}',
            '{"result":{"object":"document:report-2024"}}',
            '',
        ]);

        $stream = new SimpleStream($streamData);
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        $generator = StreamedListObjectsResponse::fromResponse($response, $request, $validator);

        expect($generator)->toBeInstanceOf(Generator::class);

        $results = [];

        foreach ($generator as $streamedResponse) {
            expect($streamedResponse)->toBeInstanceOf(StreamedListObjectsResponse::class);
            $results[] = $streamedResponse->getObject();
        }

        expect($results)->toBe([
            'document:budget-2024',
            'document:proposal-2024',
            'document:report-2024',
        ]);
    });

    test('handles empty lines in stream', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $streamData = implode("\n", [
            '{"result":{"object":"document:budget-2024"}}',
            '',
            '  ',
            '{"result":{"object":"document:proposal-2024"}}',
            '',
        ]);

        $stream = new SimpleStream($streamData);
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        $generator = StreamedListObjectsResponse::fromResponse($response, $request, $validator);

        $results = [];

        foreach ($generator as $streamedResponse) {
            $results[] = $streamedResponse->getObject();
        }

        // Should skip empty/whitespace lines
        expect($results)->toBe([
            'document:budget-2024',
            'document:proposal-2024',
        ]);
    });

    test('throws SerializationException for invalid JSON', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $streamData = implode("\n", [
            '{"result":{"object":"document:budget-2024"}}',
            '{invalid json}',
            '',
        ]);

        $stream = new SimpleStream($streamData);
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        $generator = StreamedListObjectsResponse::fromResponse($response, $request, $validator);

        expect(function () use ($generator): void {
            foreach ($generator as $streamedResponse) {
                // Should throw on invalid JSON during iteration
            }
        })->toThrow(SerializationException::class);
    });

    test('skips lines without result.object structure', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $streamData = implode("\n", [
            '{"result":{"object":"document:budget-2024"}}',
            '{"other":"data"}',
            '{"result":{"something":"else"}}',
            '{"result":{"object":"document:proposal-2024"}}',
            '',
        ]);

        $stream = new SimpleStream($streamData);
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        $generator = StreamedListObjectsResponse::fromResponse($response, $request, $validator);

        $results = [];

        foreach ($generator as $streamedResponse) {
            $results[] = $streamedResponse->getObject();
        }

        // Should only yield lines with result.object structure
        expect($results)->toBe([
            'document:budget-2024',
            'document:proposal-2024',
        ]);
    });

    test('throws when the stream carries an error frame', function (string $body): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $stream = new SimpleStream($body);
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        $seen = [];

        expect(function () use ($response, $request, $validator, &$seen): void {
            foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $item) {
                $seen[] = $item->getObject();
            }
        })->toThrow(NetworkException::class, 'deadline exceeded');

        expect($seen)->toBe(['document:1']);
    })->with([
        'string code' => ['{"result":{"object":"document:1"}}' . "\n" . '{"error":{"code":"internal_error","message":"deadline exceeded"}}' . "\n"],
        'integer code' => [
            '{"result":{"object":"document:1"}}' . "\n" . '{"error":{"code":4,"message":"deadline exceeded"}}' . "\n",
        ],
        'no trailing newline' => [
            '{"result":{"object":"document:1"}}' . "\n" . '{"error":{"code":4,"message":"deadline exceeded"}}',
        ],
    ]);

    test('throws for an error frame without a message', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $stream = new SimpleStream('{"error":{"code":4}}' . "\n");
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        expect(function () use ($response, $request, $validator): void {
            foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $item) {
                $item->getObject();
            }
        })->toThrow(NetworkException::class);
    });

    test('handles network errors (404)', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(404);

        expect(fn () => StreamedListObjectsResponse::fromResponse($response, $request, $validator))
            ->toThrow(function (NetworkException $exception): void {
                expect($exception->kind())->toBe(NetworkError::UndefinedEndpoint);
            });
    });

    test('handles server errors (500)', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(500);

        expect(fn () => StreamedListObjectsResponse::fromResponse($response, $request, $validator))
            ->toThrow(function (NetworkException $exception): void {
                expect($exception->kind())->toBe(NetworkError::Server);
            });
    });

    test('fromResponse() throws for an error status before anything is iterated', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $response = new Response(401, ['Content-Type' => 'application/json'], '{"code":"x","message":"no"}');

        expect(fn () => StreamedListObjectsResponse::fromResponse($response, $request, new SchemaValidator))
            ->toThrow(function (NetworkException $exception) use ($request, $response): void {
                expect($exception->kind())->toBe(NetworkError::Unauthenticated);
                expect($exception->request())->toBe($request);
                expect($exception->response())->toBe($response);
            });
    });

    test('fails after 100 lines in a row without a result', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = str_repeat("{}\n", 100) . '{"result":{"object":"document:1"}}' . "\n";
        $response = new Response(200, [], $body);
        $seen = [];

        expect(function () use ($response, $request, &$seen): void {
            readStreamedObjects($response, $request, $seen);
        })->toThrow(function (NetworkException $exception) use ($request, $response): void {
            expect($exception->kind())->toBe(NetworkError::Unexpected);
            expect($exception->getMessage())->toContain('100');
            expect($exception->request())->toBe($request);
            expect($exception->response())->toBe($response);
        });

        expect($seen)->toBe([]);
    });

    test('blank lines count towards the limit', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $response = new Response(200, [], str_repeat("\n", 100));
        $seen = [];

        expect(function () use ($response, $request, &$seen): void {
            readStreamedObjects($response, $request, $seen);
        })->toThrow(function (NetworkException $exception): void {
            expect($exception->kind())->toBe(NetworkError::Unexpected);
            expect($exception->getMessage())->toContain('100');
        });
    });

    test('a result resets the count', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $result = static fn (int $n): string => '{"result":{"object":"document:' . $n . '"}}' . "\n";
        $body = str_repeat("{}\n", 99) . $result(1) . str_repeat("\n", 99) . $result(2);
        $seen = [];

        readStreamedObjects(new Response(200, [], $body), $request, $seen);

        expect($seen)->toBe(['document:1', 'document:2']);
    });

    test('a stream that stalls delivers what it read, then fails', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = new ScriptedStream(['{"result":{"object":"document:1"}}' . "\n"], stalls: true);
        $response = new Response(200, [], $body);
        $seen = [];

        expect(function () use ($response, $request, &$seen): void {
            readStreamedObjects($response, $request, $seen);
        })->toThrow(function (NetworkException $exception) use ($request, $response): void {
            expect($exception->kind())->toBe(NetworkError::Request);
            expect($exception->getMessage())->toBe('The streamed response stopped before it ended');
            expect($exception->request())->toBe($request);
            expect($exception->response())->toBe($response);
        });

        expect($seen)->toBe(['document:1']);
        expect($body->emptyReads)->toBe(100);
    });

    test('a stream that reports a timeout fails on the first empty read', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = new ScriptedStream(['{"result":{"object":"document:1"}}' . "\n"], stalls: true, timedOut: true);
        $seen = [];

        expect(function () use ($body, $request, &$seen): void {
            readStreamedObjects(new Response(200, [], $body), $request, $seen);
        })->toThrow(function (NetworkException $exception): void {
            expect($exception->kind())->toBe(NetworkError::Request);
            expect($exception->getMessage())->toBe('The streamed response stopped before it ended');
        });

        expect($seen)->toBe(['document:1']);
        expect($body->emptyReads)->toBe(1);
    });

    test('an empty read just before the end is not a failure', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = new ScriptedStream(['{"result":{"object":"document:1"}}' . "\n", '']);
        $seen = [];

        readStreamedObjects(new Response(200, [], $body), $request, $seen);

        expect($seen)->toBe(['document:1']);
        expect($body->emptyReads)->toBe(1);
    });

    test('99 empty reads between two lines are tolerated', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = new ScriptedStream([
            '{"result":{"object":"document:1"}}' . "\n",
            ...array_fill(0, 99, ''),
            '{"result":{"object":"document:2"}}' . "\n",
            ...array_fill(0, 99, ''),
            '{"result":{"object":"document:3"}}' . "\n",
        ]);
        $seen = [];

        readStreamedObjects(new Response(200, [], $body), $request, $seen);

        expect($seen)->toBe(['document:1', 'document:2', 'document:3']);
        expect($body->emptyReads)->toBe(198);
    });

    test('a body that throws while streaming fails with an SDK error', function (ScriptedStream $body): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $response = new Response(200, [], $body);
        $seen = [];

        expect(function () use ($response, $request, &$seen): void {
            readStreamedObjects($response, $request, $seen);
        })->toThrow(function (NetworkException $exception) use ($request, $response): void {
            expect($exception->kind())->toBe(NetworkError::Request);
            expect($exception->context()['exception'])->toBe(RuntimeException::class);
            expect($exception->context()['message'])->toBe('connection reset marker-5c1e');
            expect($exception->getPrevious())->toBeNull();
            expect($exception->request())->toBe($request);
            expect($exception->response())->toBe($response);
        });

        expect($seen)->toBe(['document:1']);
    })->with([
        'from read()' => fn () => new ScriptedStream([
            '{"result":{"object":"document:1"}}' . "\n",
            new RuntimeException('connection reset marker-5c1e'),
        ]),
        'from eof()' => fn () => new ScriptedStream(
            ['{"result":{"object":"document:1"}}' . "\n"],
            eofFails: new RuntimeException('connection reset marker-5c1e'),
        ),
    ]);

    test('what a body throws while streaming stays out of the trace of the SDK error', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $thrown = new class('connection reset') extends RuntimeException {
            public string $held = 'Authorization: Bearer held-marker-7a3f';
        };
        $body = new ScriptedStream(['{"result":{"object":"document:1"}}' . "\n", $thrown]);
        $seen = [];

        expect(function () use ($body, $request, &$seen): void {
            readStreamedObjects(new Response(200, [], $body), $request, $seen);
        })->toThrow(function (NetworkException $exception): void {
            expect($exception->kind())->toBe(NetworkError::Request);
            expect(streamedValueHolds($exception->getTrace(), 'held-marker-7a3f'))->toBeFalse();
        });

        expect($seen)->toBe(['document:1']);
    });

    test('the trace search finds a marker three levels down inside a private property', function (): void {
        $inner = new class {
            private array $headers = ['Authorization' => 'Bearer held-marker-7a3f'];
        };
        $outer = new class($inner) {
            public function __construct(private object $inner)
            {
            }
        };

        expect(streamedValueHolds([['args' => [$outer]]], 'held-marker-7a3f'))->toBeTrue();
        expect(streamedValueHolds([['args' => [$outer]]], 'absent-marker-0000'))->toBeFalse();
    });

    test('a body whose metadata throws while streaming fails with an SDK error', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $reads = ['{"result":{"object":"document:1"}}' . "\n"];
        $body = $this->createStub(StreamInterface::class);
        $body->method('eof')->willReturn(false);
        $body->method('read')->willReturnCallback(static function () use (&$reads): string {
            return array_shift($reads) ?? '';
        });
        $body->method('getMetadata')->willThrowException(new RuntimeException('metadata lost marker-9d2b'));
        $response = new Response(200, [], $body);
        $seen = [];

        expect(function () use ($response, $request, &$seen): void {
            readStreamedObjects($response, $request, $seen);
        })->toThrow(function (NetworkException $exception) use ($request, $response): void {
            expect($exception->kind())->toBe(NetworkError::Request);
            expect($exception->context()['exception'])->toBe(RuntimeException::class);
            expect($exception->context()['message'])->toBe('metadata lost marker-9d2b');
            expect($exception->getPrevious())->toBeNull();
            expect($exception->request())->toBe($request);
            expect($exception->response())->toBe($response);
        });

        expect($seen)->toBe(['document:1']);
    });

    test('a body that throws an Error while streaming fails with an SDK error', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = new ScriptedStream([
            '{"result":{"object":"document:1"}}' . "\n",
            new Error('stream handle closed marker-3e8a'),
        ]);
        $seen = [];

        expect(function () use ($body, $request, &$seen): void {
            readStreamedObjects(new Response(200, [], $body), $request, $seen);
        })->toThrow(function (NetworkException $exception): void {
            expect($exception->kind())->toBe(NetworkError::Request);
            expect($exception->context()['exception'])->toBe(Error::class);
            expect($exception->context()['message'])->toBe('stream handle closed marker-3e8a');
            expect($exception->getPrevious())->toBeNull();
        });

        expect($seen)->toBe(['document:1']);
    });

    test('a timed_out of 1 is not a timeout and the stream stalls after 100 empty reads', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $reads = ['{"result":{"object":"document:1"}}' . "\n"];
        $emptyReads = 0;
        $body = $this->createStub(StreamInterface::class);
        $body->method('eof')->willReturn(false);
        $body->method('read')->willReturnCallback(static function () use (&$reads, &$emptyReads): string {
            $chunk = array_shift($reads) ?? '';

            if ('' === $chunk) {
                ++$emptyReads;
            }

            return $chunk;
        });
        $body->method('getMetadata')->willReturnCallback(
            static fn (?string $key = null): ?int => 'timed_out' === $key ? 1 : null,
        );
        $seen = [];

        expect(function () use ($body, $request, &$seen): void {
            readStreamedObjects(new Response(200, [], $body), $request, $seen);
        })->toThrow(function (NetworkException $exception): void {
            expect($exception->kind())->toBe(NetworkError::Request);
            expect($exception->getMessage())->toBe('The streamed response stopped before it ended');
        });

        expect($seen)->toBe(['document:1']);
        expect($emptyReads)->toBe(100);
    });

    test('a line over the limit names the line limit', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $response = new Response(200, [], new SimpleStream(str_repeat('a', 2_097_152)));
        $seen = [];

        expect(function () use ($response, $request, &$seen): void {
            readStreamedObjects($response, $request, $seen);
        })->toThrow(function (SerializationException $exception): void {
            $message = $exception->context()['message'];
            $responseLimit = Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => 1_048_576]);

            expect($exception->kind())->toBe(SerializationError::Response);
            expect($message)->toContain('1048576');
            expect($message)->toContain('line');
            expect($message)->not->toBe($responseLimit);
        });
    });

    test('closes the response body when the consumer stops early', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = new ScriptedStream([streamedResultLine(60) . "\n", streamedResultLine(60) . "\n"]);
        $stream = StreamedListObjectsResponse::fromResponse(new Response(200, [], $body), $request, new SchemaValidator);

        foreach ($stream as $item) {
            expect($item)->toBeInstanceOf(StreamedListObjectsResponse::class);

            break;
        }

        expect($body->closed)->toBeFalse();

        unset($stream);

        expect($body->closed)->toBeTrue();
        expect($body->reads)->toBe(1);
    });

    test('leaves the response body open when the stream was read to its end', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = new ScriptedStream([streamedResultLine(60) . "\n"]);
        $seen = [];

        readStreamedObjects(new Response(200, [], $body), $request, $seen);

        expect($seen)->toHaveCount(1);
        expect($body->closed)->toBeFalse();
    });

    test('leaves the response body open when the stream fails, since the exception carries it', function (): void {
        $request = new Request('POST', 'https://fga.example.test/stores/store-1/streamed-list-objects');
        $body = new ScriptedStream([streamedResultLine(60) . "\n", new RuntimeException('connection reset')]);
        $response = new Response(200, [], $body);
        $seen = [];

        expect(function () use ($response, $request, &$seen): void {
            readStreamedObjects($response, $request, $seen);
        })->toThrow(NetworkException::class);

        expect($seen)->toHaveCount(1);
        expect($body->closed)->toBeFalse();
    });

    test('processes single object correctly', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $streamData = '{"result":{"object":"document:single"}}' . "\n";

        $stream = new SimpleStream($streamData);
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        $generator = StreamedListObjectsResponse::fromResponse($response, $request, $validator);

        $results = [];

        foreach ($generator as $streamedResponse) {
            $results[] = $streamedResponse->getObject();
        }

        expect($results)->toBe(['document:single']);
    });

    test('handles empty stream', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $stream = new SimpleStream('');
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        $generator = StreamedListObjectsResponse::fromResponse($response, $request, $validator);

        $results = [];

        foreach ($generator as $streamedResponse) {
            $results[] = $streamedResponse->getObject();
        }

        expect($results)->toBe([]);
    });

    test('throws when a line passes 1 MiB without a newline', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $stream = new SimpleStream(str_repeat('a', 2_097_152));
        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        expect(function () use ($response, $request, $validator): void {
            foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $item) {
                $item->getObject();
            }
        })->toThrow(function (SerializationException $exception): void {
            expect($exception->kind())->toBe(SerializationError::Response);
            expect($exception->context()['message'])->toContain('1048576');
        });

        expect($stream->tell())->toBeLessThanOrEqual(1_048_576 + 8_192);
    });

    test('yields every object of a long stream in order', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $expected = [];
        $streamData = '';

        for ($i = 0; 20_000 > $i; ++$i) {
            $expected[] = 'document:' . $i;
            $streamData .= '{"result":{"object":"document:' . $i . '"}}' . "\n";
        }

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn(new SimpleStream($streamData));

        $results = [];

        foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $streamedResponse) {
            $results[] = $streamedResponse->getObject();
        }

        expect($results)->toBe($expected);
    });

    test('accepts a line of exactly 1 MiB', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $prefix = '{"result":{"object":"';
        $suffix = '"}}';
        $object = 'document:' . str_repeat('a', 1_048_576 - strlen($prefix) - strlen($suffix) - 9);
        $line = $prefix . $object . $suffix;

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn(new SimpleStream($line . "\n"));

        $results = [];

        foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $streamedResponse) {
            $results[] = $streamedResponse->getObject();
        }

        expect(strlen($line))->toBe(1_048_576);
        expect($results)->toBe([$object]);
    });

    test('rejects a line longer than 1 MiB that is followed by a newline', function (string $before, int $yielded): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn(new SimpleStream($before . streamedResultLine(1_048_577) . "\n"));

        $seen = [];

        expect(function () use ($response, $request, $validator, &$seen): void {
            foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $item) {
                $seen[] = $item->getObject();
            }
        })->toThrow(function (SerializationException $exception): void {
            expect($exception->kind())->toBe(SerializationError::Response);
            expect($exception->context()['message'])->toContain('1048576');
        });

        expect($seen)->toHaveCount($yielded);
    })->with([
        'as the first line' => ['', 0],
        'after a 1,023-byte line' => [streamedResultLine(1_023) . "\n", 1],
    ]);

    test('cuts the message of an error frame to 8 KiB', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $frame = '{"error":{"code":"internal_error","message":"' . str_repeat('é', 9_000) . '"}}' . "\n";

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn(new SimpleStream($frame));

        expect(function () use ($response, $request, $validator): void {
            foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $item) {
                $item->getObject();
            }
        })->toThrow(function (NetworkException $exception): void {
            $message = $exception->context()['message'];

            expect(strlen($message))->toBeLessThanOrEqual(8_192);
            expect(mb_check_encoding($message, 'UTF-8'))->toBeTrue();
        });
    });

    test('cuts a string error code of an error frame to 8 KiB and keeps an integer code', function (string $code, callable $check): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $frame = '{"error":{"code":' . $code . ',"message":"deadline exceeded"}}' . "\n";

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn(new SimpleStream($frame));

        expect(function () use ($response, $request, $validator): void {
            foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $item) {
                $item->getObject();
            }
        })->toThrow(function (NetworkException $exception) use ($check): void {
            $check($exception->context()['code']);
        });
    })->with([
        'a 20,000-byte string' => ['"' . str_repeat('x', 20_000) . '"', function (mixed $code): void {
            expect($code)->toBeString();
            expect(strlen($code))->toBeLessThanOrEqual(8_192);
        }],
        'an integer' => ['4', function (mixed $code): void {
            expect($code)->toBe(4);
        }],
    ]);

    test('cuts an undecodable line to 8 KiB in the exception context', function (): void {
        $request = $this->createStub(RequestInterface::class);
        $validator = new SchemaValidator;

        $response = $this->createStub(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn(new SimpleStream(str_repeat('x', 20_000) . "\n"));

        expect(function () use ($response, $request, $validator): void {
            foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $item) {
                $item->getObject();
            }
        })->toThrow(function (SerializationException $exception): void {
            expect(strlen($exception->context()['line']))->toBeLessThanOrEqual(8_192);
        });
    });
});
