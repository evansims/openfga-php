<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

/**
 * PSR-18 network exception for tests that keeps the request it failed to send.
 *
 * Real HTTP clients throw exceptions like this one, holding the request with its
 * credentials, so a test can check that nothing the SDK hands back reaches it.
 */
final class TransportException extends RuntimeException implements NetworkExceptionInterface
{
    /**
     * @param RequestInterface $request The request the client failed to send
     * @param string           $message The failure description (for example 'connection refused')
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
