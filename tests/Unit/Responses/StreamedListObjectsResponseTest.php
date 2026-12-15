<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Responses;

use Generator;
use OpenFGA\Exceptions\{NetworkException, SerializationError, SerializationException};
use OpenFGA\Responses\StreamedListObjectsResponse;
use OpenFGA\Schemas\SchemaValidator;
use OpenFGA\Tests\Support\Responses\SimpleStream;
use Psr\Http\Message\{RequestInterface, ResponseInterface};

use function strlen;

function streamedResultLine(int $bytes): string
{
    $prefix = '{"result":{"object":"document:';
    $suffix = '"}}';

    return $prefix . str_repeat('a', $bytes - strlen($prefix) - strlen($suffix)) . $suffix;
}

describe('StreamedListObjectsResponse', function (): void {
    test('creates response with object identifier', function (): void {
        $response = new StreamedListObjectsResponse('document:budget-2024');

        expect($response->getObject())->toBe('document:budget-2024');
    });

    test('processes streaming response successfully', function (): void {
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        // Create streaming data with multiple objects
        $streamData = implode("\n", [
            '{"result":{"object":"document:budget-2024"}}',
            '{"result":{"object":"document:proposal-2024"}}',
            '{"result":{"object":"document:report-2024"}}',
            '',
        ]);

        $stream = new SimpleStream($streamData);
        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $streamData = implode("\n", [
            '{"result":{"object":"document:budget-2024"}}',
            '',
            '  ',
            '{"result":{"object":"document:proposal-2024"}}',
            '',
        ]);

        $stream = new SimpleStream($streamData);
        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $streamData = implode("\n", [
            '{"result":{"object":"document:budget-2024"}}',
            '{invalid json}',
            '',
        ]);

        $stream = new SimpleStream($streamData);
        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $streamData = implode("\n", [
            '{"result":{"object":"document:budget-2024"}}',
            '{"other":"data"}',
            '{"result":{"something":"else"}}',
            '{"result":{"object":"document:proposal-2024"}}',
            '',
        ]);

        $stream = new SimpleStream($streamData);
        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $stream = new SimpleStream($body);
        $response = test()->createMock(ResponseInterface::class);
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
        'integer code' => ['{"result":{"object":"document:1"}}' . "\n" . '{"error":{"code":4,"message":"deadline exceeded"}}' . "\n"],
        'no trailing newline' => ['{"result":{"object":"document:1"}}' . "\n" . '{"error":{"code":4,"message":"deadline exceeded"}}'],
    ]);

    test('throws for an error frame without a message', function (): void {
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $stream = new SimpleStream('{"error":{"code":4}}' . "\n");
        $response = test()->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);

        expect(function () use ($response, $request, $validator): void {
            foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $item) {
                $item->getObject();
            }
        })->toThrow(NetworkException::class);
    });

    test('handles network errors (404)', function (): void {
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $response = test()->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(404);

        $generator = StreamedListObjectsResponse::fromResponse($response, $request, $validator);

        expect(function () use ($generator): void {
            foreach ($generator as $streamedResponse) {
                // Exception should be thrown during iteration
            }
        })->toThrow(NetworkException::class);
    });

    test('handles server errors (500)', function (): void {
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $response = test()->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(500);

        $generator = StreamedListObjectsResponse::fromResponse($response, $request, $validator);

        expect(function () use ($generator): void {
            foreach ($generator as $streamedResponse) {
                // Exception should be thrown during iteration
            }
        })->toThrow(NetworkException::class);
    });

    test('processes single object correctly', function (): void {
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $streamData = '{"result":{"object":"document:single"}}' . "\n";

        $stream = new SimpleStream($streamData);
        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $stream = new SimpleStream('');
        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $stream = new SimpleStream(str_repeat('a', 2_097_152));
        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $expected = [];
        $streamData = '';

        for ($i = 0; 20_000 > $i; ++$i) {
            $expected[] = 'document:' . $i;
            $streamData .= '{"result":{"object":"document:' . $i . '"}}' . "\n";
        }

        $response = test()->createMock(ResponseInterface::class);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn(new SimpleStream($streamData));

        $results = [];

        foreach (StreamedListObjectsResponse::fromResponse($response, $request, $validator) as $streamedResponse) {
            $results[] = $streamedResponse->getObject();
        }

        expect($results)->toBe($expected);
    });

    test('accepts a line of exactly 1 MiB', function (): void {
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $prefix = '{"result":{"object":"';
        $suffix = '"}}';
        $object = 'document:' . str_repeat('a', 1_048_576 - strlen($prefix) - strlen($suffix) - 9);
        $line = $prefix . $object . $suffix;

        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $frame = '{"error":{"code":"internal_error","message":"' . str_repeat('é', 9_000) . '"}}' . "\n";

        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $frame = '{"error":{"code":' . $code . ',"message":"deadline exceeded"}}' . "\n";

        $response = test()->createMock(ResponseInterface::class);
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
        $request = test()->createMock(RequestInterface::class);
        $validator = new SchemaValidator;

        $response = test()->createMock(ResponseInterface::class);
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
