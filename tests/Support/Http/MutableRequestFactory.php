<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Psr\Http\Message\{RequestFactoryInterface, RequestInterface, UriInterface};

use function is_string;

/**
 * PSR-17 factory whose requests and URIs change in place.
 */
final class MutableRequestFactory implements RequestFactoryInterface
{
    public function createRequest(string $method, $uri): RequestInterface
    {
        return new MutableRequest($method, $uri instanceof UriInterface || ! is_string($uri) ? $uri : new MutableUri($uri));
    }
}
