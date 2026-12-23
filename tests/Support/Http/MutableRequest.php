<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Psr\Http\Message\{RequestInterface, UriInterface};

/**
 * PSR-7 request whose with*() methods change it in place.
 *
 * Use it to test that the SDK never derives a copy for the application from the request it sends.
 */
final class MutableRequest implements RequestInterface
{
    use MutableMessage;

    private string $requestTarget = '/';

    public function __construct(private string $method, private UriInterface $uri)
    {
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getRequestTarget(): string
    {
        return $this->requestTarget;
    }

    public function getUri(): UriInterface
    {
        return $this->uri;
    }

    public function withMethod(string $method): static
    {
        $this->method = $method;

        return $this;
    }

    public function withRequestTarget(string $requestTarget): static
    {
        $this->requestTarget = $requestTarget;

        return $this;
    }

    public function withUri(UriInterface $uri, bool $preserveHost = false): static
    {
        $this->uri = $uri;

        return $this;
    }
}
