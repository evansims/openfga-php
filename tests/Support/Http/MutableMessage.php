<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Nyholm\Psr7\Stream;
use Psr\Http\Message\StreamInterface;

use function implode;
use function is_array;
use function strcasecmp;

/**
 * The parts of a PSR-7 message that MutableRequest and MutableResponse share.
 *
 * Every with*() method changes the message it is called on and returns that same message, which
 * PSR-7 forbids and some implementations do anyway.
 */
trait MutableMessage
{
    private ?StreamInterface $body = null;

    /**
     * @var array<string, list<string>>
     */
    private array $headers = [];

    private string $protocolVersion = '1.1';

    public function getBody(): StreamInterface
    {
        return $this->body ??= Stream::create('');
    }

    public function getHeader(string $name): array
    {
        foreach ($this->headers as $held => $values) {
            if (0 === strcasecmp((string) $held, $name)) {
                return $values;
            }
        }

        return [];
    }

    public function getHeaderLine(string $name): string
    {
        return implode(', ', $this->getHeader($name));
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getProtocolVersion(): string
    {
        return $this->protocolVersion;
    }

    public function hasHeader(string $name): bool
    {
        return [] !== $this->getHeader($name);
    }

    public function withAddedHeader(string $name, $value): static
    {
        return $this->withHeader($name, [...$this->getHeader($name), ...(is_array($value) ? $value : [$value])]);
    }

    public function withBody(StreamInterface $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function withHeader(string $name, $value): static
    {
        $this->withoutHeader($name);
        $this->headers[$name] = is_array($value) ? $value : [$value];

        return $this;
    }

    public function withoutHeader(string $name): static
    {
        foreach ($this->headers as $held => $values) {
            if (0 === strcasecmp((string) $held, $name)) {
                unset($this->headers[$held]);
            }
        }

        return $this;
    }

    public function withProtocolVersion(string $version): static
    {
        $this->protocolVersion = $version;

        return $this;
    }
}
