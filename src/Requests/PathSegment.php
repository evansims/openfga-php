<?php

declare(strict_types=1);

namespace OpenFGA\Requests;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Translation\Translator;
use ReflectionException;

use function in_array;
use function rawurlencode;

/**
 * Prepares store and authorization model IDs for use as segments of a request path.
 *
 * Request classes place the IDs they receive from callers in the URL path. Percent-encoding
 * each ID keeps characters such as `/`, `?` and `#` inside its own segment, and rejecting
 * `.` and `..` stops an ID from being resolved as a reference to a different endpoint.
 *
 * @internal
 */
final class PathSegment
{
    private const array DOT_SEGMENTS = ['.', '..'];

    /**
     * Reject an authorization model ID that a URL resolver would treat as a dot segment.
     *
     * @param string $model The authorization model ID, for example '01JABCDEF'
     *
     * @throws ClientThrowable          If the model ID is "." or ".."
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    public static function assertModel(string $model): void
    {
        self::rejectDotSegment($model, Messages::REQUEST_MODEL_ID_INVALID);
    }

    /**
     * Reject a store ID that a URL resolver would treat as a dot segment.
     *
     * @param string $store The store ID, for example '01JABCDEF'
     *
     * @throws ClientThrowable          If the store ID is "." or ".."
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    public static function assertStore(string $store): void
    {
        self::rejectDotSegment($store, Messages::REQUEST_STORE_ID_INVALID);
    }

    /**
     * Percent-encode an ID so that it forms exactly one path segment.
     *
     * @param  string $id The store or authorization model ID, for example 'a/b' (encoded as 'a%2Fb')
     * @return string The ID encoded as RFC 3986 requires for a path segment
     */
    public static function encode(string $id): string
    {
        return rawurlencode($id);
    }

    /**
     * Throw a validation error when an ID is exactly "." or "..".
     *
     * @param string   $id      The store or authorization model ID to check
     * @param Messages $message The message explaining which kind of ID was rejected
     *
     * @throws ClientThrowable          If the ID is "." or ".."
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private static function rejectDotSegment(string $id, Messages $message): void
    {
        if (in_array($id, self::DOT_SEGMENTS, true)) {
            throw ClientError::Validation->exception(context: ['message' => Translator::trans($message)]);
        }
    }
}
