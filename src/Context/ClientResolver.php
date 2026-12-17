<?php

declare(strict_types=1);

namespace OpenFGA\Context;

use InvalidArgumentException;
use OpenFGA\{ClientInterface, Messages};
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Translation\Translator;
use ReflectionException;

/**
 * Find the client a helper function sends its request with.
 *
 * Helpers such as `write()` and `allowed()` take an optional client and fall back to the one
 * set by an enclosing `context()`. When neither is there, the helper has nothing to send with,
 * and the exception tells you the two ways to give it one.
 *
 * @internal
 */
final class ClientResolver
{
    /**
     * Return the client to send with: the one given, or the active context's.
     *
     * @param ClientInterface|null $client The client passed to the helper, or `null` to use the context's
     *
     * @throws ClientThrowable          If there is no client and no context with a client
     *                                  (`ClientError::Configuration`)
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return ClientInterface The client the helper should send its request with
     */
    public static function resolve(?ClientInterface $client): ClientInterface
    {
        return $client
            ?? Context::getClient()
            ?? throw ClientError::Configuration->exception(context: ['message' => Translator::trans(Messages::HELPER_CLIENT_MISSING)]);
    }
}
