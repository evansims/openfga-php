<?php

declare(strict_types=1);

namespace OpenFGA\Responses;

use const JSON_THROW_ON_ERROR;

use Generator;
use InvalidArgumentException;
use JsonException;
use OpenFGA\Exceptions\{ClientThrowable, NetworkError, NetworkException, SerializationError, SerializationException};
use OpenFGA\Messages;
use OpenFGA\Network\{ErrorText, RequestManager};
use OpenFGA\Schemas\SchemaValidatorInterface;
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;
use RuntimeException;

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
     * The longest line the stream may send, in bytes, not counting its newline.
     */
    private const int MAX_LINE_BYTES = 1_048_576;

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
     * @throws NetworkException         If the API returns an error response or the stream carries an error frame
     * @throws ReflectionException      If exception location capture fails
     * @throws RuntimeException         If reading from the response stream fails
     * @throws SerializationException   If JSON parsing or streaming fails, or a line is longer than 1 MiB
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

        $body = $response->getBody();
        $buffer = '';
        $searched = 0;

        while (! $body->eof()) {
            $buffer .= $body->read(1024);

            while (false !== ($pos = strpos($buffer, "\n", $searched))) {
                if (self::MAX_LINE_BYTES < $pos) {
                    throw self::lineTooLong($request, $response);
                }

                $item = self::decodeLine(substr($buffer, 0, $pos), $request, $response);
                $buffer = substr($buffer, $pos + 1);
                $searched = 0;

                if ($item instanceof self) {
                    yield $item;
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
     * @inheritDoc
     */
    #[Override]
    public function getObject(): string
    {
        return $this->object;
    }

    /**
     * Decode one line of the stream into a streamed object.
     *
     * The server sends one JSON document per line: a result carrying an object
     * identifier, or an error frame when it stops part-way through the stream.
     * An error frame becomes an exception so a failed stream is never mistaken
     * for the end of the results. The frame's message and string code, or the line
     * itself when it is not JSON, are cut to 8 KiB before they go into the exception's context.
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
     * @return SerializationException A Response failure whose context message names the limit
     */
    private static function lineTooLong(
        HttpRequestInterface $request,
        HttpResponseInterface $response,
    ): SerializationException {
        return SerializationError::Response->exception(request: $request, response: $response, context: [
            'message' => Translator::trans(Messages::NETWORK_RESPONSE_TOO_LARGE, ['limit' => self::MAX_LINE_BYTES]),
        ]);
    }
}
