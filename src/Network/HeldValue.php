<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use LogicException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use SensitiveParameterValue;

use function is_string;

/**
 * Read a value the SDK keeps inside a SensitiveParameterValue, as the type it must have.
 *
 * The SDK holds every credential, the PSR-18 client it was given, its wrapper, and requests
 * that carry real headers inside a SensitiveParameterValue, so that no dumper shows them.
 * getValue() returns mixed, so each reader here checks the held value's type and hands it
 * back typed. The SDK only ever stores the type it reads back, so the LogicException
 * marks a bug in the SDK, not something a caller can cause.
 *
 * @internal Only the SDK's own classes call this, to read the values they hold
 */
final class HeldValue
{
    /**
     * Read a held HTTP client wrapper.
     *
     * @param SensitiveParameterValue<mixed> $held The wrapper as the SDK holds it (for example a PsrHttpClient)
     *
     * @throws LogicException If the held value is not an HttpClientInterface
     *
     * @return HttpClientInterface The held wrapper
     */
    public static function httpClient(SensitiveParameterValue $held): HttpClientInterface
    {
        if ($held->getValue() instanceof HttpClientInterface) {
            return $held->getValue();
        }

        throw new LogicException('The held value must be an HttpClientInterface.');
    }

    /**
     * Read a held PSR-18 client.
     *
     * @param SensitiveParameterValue<mixed> $held The client as the SDK holds it (for example the one given to a Client)
     *
     * @throws LogicException If the held value is not a PSR-18 client
     *
     * @return ClientInterface The held client
     */
    public static function psrClient(SensitiveParameterValue $held): ClientInterface
    {
        if ($held->getValue() instanceof ClientInterface) {
            return $held->getValue();
        }

        throw new LogicException('The held value must be a PSR-18 client.');
    }

    /**
     * Read a held PSR-7 request.
     *
     * @param SensitiveParameterValue<mixed> $held The request as the SDK holds it, real headers included
     *
     * @throws LogicException If the held value is not a PSR-7 request
     *
     * @return RequestInterface The held request
     */
    public static function request(SensitiveParameterValue $held): RequestInterface
    {
        if ($held->getValue() instanceof RequestInterface) {
            return $held->getValue();
        }

        throw new LogicException('The held value must be a PSR-7 request.');
    }

    /**
     * Read a held string.
     *
     * @param SensitiveParameterValue<mixed> $held The string as the SDK holds it (for example a client secret)
     *
     * @throws LogicException If the held value is not a string
     *
     * @return string The held string
     */
    public static function string(SensitiveParameterValue $held): string
    {
        if (is_string($held->getValue())) {
            return $held->getValue();
        }

        throw new LogicException('The held value must be a string.');
    }
}
