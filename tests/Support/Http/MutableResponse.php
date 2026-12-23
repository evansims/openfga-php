<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Psr\Http\Message\{ResponseInterface, StreamInterface};

/**
 * PSR-7 response whose with*() methods change it in place.
 *
 * Use it to test that the SDK leaves the response the HTTP client returned as it was.
 */
final class MutableResponse implements ResponseInterface
{
    use MutableMessage;

    private string $reasonPhrase = '';

    public function __construct(private int $statusCode, StreamInterface $body)
    {
        $this->body = $body;
    }

    public function getReasonPhrase(): string
    {
        return $this->reasonPhrase;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function withStatus(int $code, string $reasonPhrase = ''): static
    {
        $this->statusCode = $code;
        $this->reasonPhrase = $reasonPhrase;

        return $this;
    }
}
