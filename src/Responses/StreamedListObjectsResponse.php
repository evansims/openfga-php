<?php

declare(strict_types=1);

namespace OpenFGA\Responses;

use const JSON_THROW_ON_ERROR;

use Generator;
use InvalidArgumentException;
use JsonException;
use OpenFGA\Exceptions\{
    ClientThrowable,
    ErrorText,
    NetworkError,
    NetworkException,
    SerializationError,
    SerializationException,
};
use OpenFGA\Messages;
use OpenFGA\Network\{RequestManager, RequestRedactor};
use OpenFGA\Schemas\SchemaValidatorInterface;
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\{
    RequestInterface as HttpRequestInterface,
    ResponseInterface as HttpResponseInterface,
    StreamInterface,
};
use ReflectionException;
use SensitiveParameter;
use Throwable;

use function array_key_exists;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function strlen;
use function strpos;
use function substr;
use function trim;

/**
 * Response containing streaming objects that a user has a specific relationship with.
 *
 * This response processes a streaming HTTP response and yields object identifiers
 * as they are received from the server. This allows for memory-efficient processing
 * of large result sets without loading the entire dataset into memory.
 *
 * @see StreamedListObjectsResponseInterface For the complete API specification
 * @see https://openfga.dev/api/service#/Relationship%20Queries/StreamedListObjects
 */
final readonly class StreamedListObjectsResponse implements StreamedListObjectsResponseInterface
{
    /**
     * The number of empty reads in a row after which a stream that has not ended counts as stalled.
     */
    private const int MAX_EMPTY_READS = 100;

    /**
     * The longest line the stream may send, in bytes, not counting its newline.
     */
    private const int MAX_LINE_BYTES = 1_048_576;

    /**
     * The number of complete lines in a row without a result after which the stream fails.
     */
    private const int MAX_LINES_WITHOUT_RESULT = 100;

    /**
     * Create a new streamed list objects response instance.
     *
     * @param string $object The object identifier from the streamed response
     */
    public function __construct(
        private string $object,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws ClientThrowable          If the response handling fails
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the API returns an error response, or, while iterating, the stream carries
     *                                  an error frame, stalls, sends 100 lines in a row without a result, or fails
     *                                  while it is read
     * @throws ReflectionException      If exception location capture fails
     * @throws SerializationException   While iterating, if JSON parsing fails or a line is longer than 1 MiB
     */
    #[Override]
    public static function fromResponse(
        HttpResponseInterface $response,
        HttpRequestInterface $request,
        SchemaValidatorInterface $validator,
    ): Generator {
        if (200 !== $response->getStatusCode()) {
            RequestManager::handleResponseException(
                response: $response,
                request: $request,
            );
        }

        return self::closeWhenAbandoned($response, $request);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getObject(): string
    {
        return $this->object;
    }

    /**
     * Yield the streamed objects, and close the response body when the consumer stops early.
     *
     * The HTTP service keeps the last response, so dropping the generator alone would leave the body, and the
     * connection behind it, open until the next request. A stream that was read to its end or that failed is
     * left as it is, because the exception carries the response. An exception from close() is dropped: the
     * objects already delivered are valid, and there is nothing left to read.
     *
     * @param HttpResponseInterface $response The streaming response, answered with 200
     * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the stream carries an error frame, stalls, sends 100 lines in a row
     *                                  without a result, or fails while it is read
     * @throws ReflectionException      If exception location capture fails
     * @throws SerializationException   If JSON parsing fails or a line is longer than 1 MiB
     *
     * @return Generator<int, StreamedListObjectsResponseInterface> The streamed objects, in the order received
     */
    private static function closeWhenAbandoned(
        HttpResponseInterface $response,
        HttpRequestInterface $request,
    ): Generator {
        $objects = self::stream($response, $request);

        try {
            yield from $objects;
        } finally {
            if ($objects->valid()) {
                try {
                    $response->getBody()->close();
                } catch (Throwable) {
                }
            }
        }
    }

    /**
     * Decode one line of the stream into a streamed object.
     *
     * The server sends one JSON document per line: a result carrying an object
     * identifier, or an error frame when it stops part-way through the stream.
     * An error frame becomes an exception so a failed stream is never mistaken
     * for the end of the results. The frame's message and string code, or the line
     * itself when it is not JSON, have their control characters escaped and are cut to 8 KiB before
     * they go into the exception.
     *
     * @param string                $line     The raw line from the stream, with or without surrounding whitespace
     * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
     * @param HttpResponseInterface $response The streaming response, attached to any exception
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the line is an error frame sent by the server
     * @throws ReflectionException      If exception location capture fails
     * @throws SerializationException   If the line is not valid JSON
     *
     * @return ?self The streamed object, or null for a line that is neither a result nor an error
     */
    private static function decodeLine(string $line, HttpRequestInterface $request, HttpResponseInterface $response): ?self
    {
        $line = trim($line);

        if ('' === $line) {
            return null;
        }

        try {
            $data = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            $failure = SerializationError::Response->exception(
                request: $request,
                response: $response,
                context: ['line' => ErrorText::cut($line), 'error' => $jsonException->getMessage()],
                prev: $jsonException,
            );

            throw $failure;
        }

        if (! is_array($data)) {
            return null;
        }

        if (array_key_exists('error', $data)) {
            $error = is_array($data['error']) ? $data['error'] : [];
            $message = '';
            $code = null;

            if (isset($error['message']) && is_string($error['message'])) {
                $message = ErrorText::cut($error['message']);
            }

            if (isset($error['code']) && (is_string($error['code']) || is_int($error['code']))) {
                $code = is_string($error['code']) ? ErrorText::cut($error['code']) : $error['code'];
            }

            $context = ['message' => $message, 'code' => $code];

            throw NetworkError::Unexpected->exception(request: $request, response: $response, context: $context);
        }

        if (isset($data['result']) && is_array($data['result']) && isset($data['result']['object']) && is_string($data['result']['object'])) {
            return new self($data['result']['object']);
        }

        return null;
    }

    /**
     * Build the failure for a line longer than the limit.
     *
     * @param HttpRequestInterface  $request  The request that produced the stream
     * @param HttpResponseInterface $response The streaming response
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return SerializationException A Response failure whose context message names the line limit
     */
    private static function lineTooLong(
        HttpRequestInterface $request,
        HttpResponseInterface $response,
    ): SerializationException {
        return SerializationError::Response->exception(request: $request, response: $response, context: [
            'message' => Translator::trans(Messages::NETWORK_STREAM_LINE_TOO_LARGE, ['limit' => self::MAX_LINE_BYTES]),
        ]);
    }

    /**
     * Read the next chunk of the stream, or null once the stream has ended.
     *
     * An empty chunk means the stream has not ended but had nothing to give. When the
     * stream also reports that its read timed out, the stream counts as stalled at once.
     * Whatever the stream throws becomes a Request failure that carries the thrown class
     * name and its message cut to 8 KiB, and not the thrown exception itself.
     *
     * @param StreamInterface       $body     The body of the streaming response
     * @param HttpRequestInterface  $request  The request that produced the stream
     * @param HttpResponseInterface $response The streaming response
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the stream throws, or reports a timeout on an empty read
     * @throws ReflectionException      If exception location capture fails
     *
     * @return ?string The bytes read, possibly none, or null at the end of the stream
     */
    private static function nextChunk(
        StreamInterface $body,
        HttpRequestInterface $request,
        HttpResponseInterface $response,
    ): ?string {
        try {
            if ($body->eof()) {
                return null;
            }

            $chunk = $body->read(1024);
            $timedOut = '' === $chunk && true === $body->getMetadata('timed_out');
        } catch (Throwable $throwable) {
            throw self::unreadable($request, $response, $throwable::class, $throwable->getMessage());
        }

        if ($timedOut) {
            throw self::stalled($request, $response);
        }

        return $chunk;
    }

    /**
     * Build the failure for a stream that stopped sending before it ended.
     *
     * @param HttpRequestInterface  $request  The request that produced the stream
     * @param HttpResponseInterface $response The streaming response
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException A Request failure whose message says the stream stopped
     */
    private static function stalled(HttpRequestInterface $request, HttpResponseInterface $response): NetworkException
    {
        return NetworkError::Request->exception(request: $request, response: $response, context: [
            'message' => Translator::trans(Messages::NETWORK_STREAM_STALLED),
        ]);
    }

    /**
     * Read the stream line by line and yield each result as it arrives.
     *
     * Results already yielded stay delivered when the stream fails later. A stream that
     * returns nothing 100 times in a row without ending counts as stalled, and one that sends 100 complete
     * lines in a row without a result fails.
     *
     * @param HttpResponseInterface $response The streaming response, answered with 200
     * @param HttpRequestInterface  $request  The request that produced the stream, attached to any exception
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the stream carries an error frame, stalls, sends 100 lines in a row
     *                                  without a result, or fails while it is read
     * @throws ReflectionException      If exception location capture fails
     * @throws SerializationException   If JSON parsing fails or a line is longer than 1 MiB
     *
     * @return Generator<int, StreamedListObjectsResponseInterface> The streamed objects, in the order received
     */
    private static function stream(HttpResponseInterface $response, HttpRequestInterface $request): Generator
    {
        $body = $response->getBody();
        $buffer = '';
        $searched = 0;
        $emptyReads = 0;
        $linesWithoutResult = 0;

        while (null !== ($chunk = self::nextChunk($body, $request, $response))) {
            if ('' === $chunk) {
                ++$emptyReads;

                if (self::MAX_EMPTY_READS <= $emptyReads) {
                    throw self::stalled($request, $response);
                }

                continue;
            }

            $emptyReads = 0;
            $buffer .= $chunk;

            while (false !== ($pos = strpos($buffer, "\n", $searched))) {
                if (self::MAX_LINE_BYTES < $pos) {
                    throw self::lineTooLong($request, $response);
                }

                $item = self::decodeLine(substr($buffer, 0, $pos), $request, $response);
                $buffer = substr($buffer, $pos + 1);
                $searched = 0;

                if ($item instanceof self) {
                    $linesWithoutResult = 0;

                    yield $item;

                    continue;
                }

                ++$linesWithoutResult;

                if (self::MAX_LINES_WITHOUT_RESULT <= $linesWithoutResult) {
                    throw self::withoutResults($request, $response);
                }
            }

            $searched = strlen($buffer);

            if (self::MAX_LINE_BYTES < $searched) {
                throw self::lineTooLong($request, $response);
            }
        }

        $item = self::decodeLine($buffer, $request, $response);

        if ($item instanceof self) {
            yield $item;
        }
    }

    /**
     * Build the failure for a stream that threw while it was read.
     *
     * @param HttpRequestInterface  $request  The request that produced the stream
     * @param HttpResponseInterface $response The streaming response
     * @param string                $class    The class name of what the stream threw (for example RuntimeException)
     * @param string                $message  The message of what the stream threw, cut to 8 KiB here
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException A Request failure whose context holds `message` and `exception`
     */
    private static function unreadable(
        HttpRequestInterface $request,
        HttpResponseInterface $response,
        string $class,
        #[SensitiveParameter]
        string $message,
    ): NetworkException {
        return NetworkError::Request->exception(request: $request, response: $response, context: [
            'message' => RequestRedactor::failureText($message, (string) $request->getUri()),
            'exception' => $class,
        ]);
    }

    /**
     * Build the failure for a stream that sent too many lines in a row without a result.
     *
     * @param HttpRequestInterface  $request  The request that produced the stream
     * @param HttpResponseInterface $response The streaming response
     *
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return NetworkException An Unexpected failure whose context message names the line limit
     */
    private static function withoutResults(
        HttpRequestInterface $request,
        HttpResponseInterface $response,
    ): NetworkException {
        return NetworkError::Unexpected->exception(request: $request, response: $response, context: [
            'message' => Translator::trans(
                Messages::NETWORK_STREAM_NO_RESULTS,
                ['count' => self::MAX_LINES_WITHOUT_RESULT],
            ),
        ]);
    }
}
