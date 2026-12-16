<?php

declare(strict_types=1);

namespace OpenFGA\Responses;

use Generator;
use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientThrowable, NetworkException, SerializationException};
use OpenFGA\Schemas\SchemaValidatorInterface;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};
use ReflectionException;

/**
 * Response interface for streaming objects that a user has a specific relationship with.
 *
 * This response provides a Generator that yields object identifiers as they are
 * streamed from the server. This allows for memory-efficient processing of large
 * result sets without loading the entire dataset into memory at once.
 *
 * @see https://openfga.dev/api/service#/Relationship%20Queries/StreamedListObjects
 */
interface StreamedListObjectsResponseInterface
{
    /**
     * Create a streaming response from an HTTP response.
     *
     * Processes the streaming HTTP response and returns a Generator that yields
     * individual object identifiers as they are received from the server. A response
     * with any status other than 200 throws a NetworkException from this method itself,
     * before a Generator exists. The body is read only as you iterate the Generator, so
     * a failure while reading it is thrown from the iteration, after the objects already
     * read have been yielded: a NetworkException when the server sends an error frame
     * part-way through the stream, when the stream stops sending without ending (at once
     * when it reports a timeout, otherwise after 100 empty reads in a row), when it sends
     * 100 complete lines in a row without a result (`NetworkError::Unexpected`), or when
     * the body throws while it is read, and a SerializationException when a line is not
     * JSON or is longer than 1 MiB. A stream that fails is never mistaken for a complete list.
     *
     * @param HttpResponseInterface    $response  The HTTP response from the API
     * @param HttpRequestInterface     $request   The original HTTP request
     * @param SchemaValidatorInterface $validator Schema validator for response validation
     *
     * @throws ClientThrowable          If the response handling fails
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws NetworkException         If the API returns an error response, or, while iterating, the stream carries
     *                                  an error frame, stalls, sends 100 lines in a row without a result, or fails
     *                                  while it is read
     * @throws ReflectionException      If exception location capture fails
     * @throws SerializationException   While iterating, if JSON parsing fails or a line is longer than 1 MiB
     *
     * @return Generator<int, StreamedListObjectsResponseInterface> Generator yielding response objects
     */
    public static function fromResponse(
        HttpResponseInterface $response,
        HttpRequestInterface $request,
        SchemaValidatorInterface $validator,
    ): Generator;

    /**
     * Get a single object identifier from a streamed response chunk.
     *
     * @return string The object identifier
     */
    public function getObject(): string;
}
