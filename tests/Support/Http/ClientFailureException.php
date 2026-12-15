<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

/**
 * Bare PSR-18 client exception for tests that keeps the request it failed on.
 *
 * It implements only the base PSR-18 interface, as a client may for a failure that is
 * neither a network nor a request problem, and it still holds the request with its
 * credentials, as such an exception may.
 */
final class ClientFailureException extends RuntimeException implements ClientExceptionInterface
{
    /**
     * @param RequestInterface $request The request the client failed on
     * @param string           $message The failure description (for example 'client misconfigured')
     */
    public function __construct(private readonly RequestInterface $request, string $message)
    {
        parent::__construct($message);
    }

    public function getRequest(): RequestInterface
    {
        return $this->request;
    }
}
