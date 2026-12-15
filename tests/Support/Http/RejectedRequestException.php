<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Psr\Http\Client\RequestExceptionInterface;
use Psr\Http\Message\RequestInterface;
use RuntimeException;

/**
 * PSR-18 request exception for tests that keeps the request the client refused to send.
 *
 * A real HTTP client throws this kind of exception for a request it judges malformed,
 * holding the request with its credentials, so a test can check that the SDK converts it
 * before anything outside the transport sees it.
 */
final class RejectedRequestException extends RuntimeException implements RequestExceptionInterface
{
    /**
     * @param RequestInterface $request The request the client refused to send
     * @param string           $message The failure description (for example 'malformed header')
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
