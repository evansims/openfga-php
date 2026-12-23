<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Psr\Http\Message\UriInterface;

use function parse_url;

/**
 * PSR-7 URI whose with*() methods change it in place.
 */
final class MutableUri implements UriInterface
{
    /**
     * @var array<string, int|string|null>
     */
    private array $parts;

    /**
     * @param string $uri The URI (for example 'https://fga.example.test/stores?page_size=1')
     */
    public function __construct(string $uri)
    {
        $this->parts = parse_url($uri) + ['scheme' => '', 'host' => '', 'port' => null, 'path' => '', 'query' => '', 'fragment' => ''];
        $this->parts['userInfo'] = ($this->parts['user'] ?? '') . (isset($this->parts['pass']) ? ':' . $this->parts['pass'] : '');
    }

    public function __toString(): string
    {
        return $this->parts['scheme'] . '://' . $this->getAuthority() . $this->parts['path']
            . ('' === $this->parts['query'] ? '' : '?' . $this->parts['query'])
            . ('' === $this->parts['fragment'] ? '' : '#' . $this->parts['fragment']);
    }

    public function getAuthority(): string
    {
        return ('' === $this->parts['userInfo'] ? '' : $this->parts['userInfo'] . '@') . $this->parts['host']
            . (null === $this->parts['port'] ? '' : ':' . $this->parts['port']);
    }

    public function getFragment(): string
    {
        return $this->parts['fragment'];
    }

    public function getHost(): string
    {
        return $this->parts['host'];
    }

    public function getPath(): string
    {
        return $this->parts['path'];
    }

    public function getPort(): ?int
    {
        return $this->parts['port'];
    }

    public function getQuery(): string
    {
        return $this->parts['query'];
    }

    public function getScheme(): string
    {
        return $this->parts['scheme'];
    }

    public function getUserInfo(): string
    {
        return $this->parts['userInfo'];
    }

    public function withFragment(string $fragment): UriInterface
    {
        return $this->with('fragment', $fragment);
    }

    public function withHost(string $host): UriInterface
    {
        return $this->with('host', $host);
    }

    public function withPath(string $path): UriInterface
    {
        return $this->with('path', $path);
    }

    public function withPort(?int $port): UriInterface
    {
        return $this->with('port', $port);
    }

    public function withQuery(string $query): UriInterface
    {
        return $this->with('query', $query);
    }

    public function withScheme(string $scheme): UriInterface
    {
        return $this->with('scheme', $scheme);
    }

    public function withUserInfo(string $user, ?string $password = null): UriInterface
    {
        return $this->with('userInfo', $user . (null === $password ? '' : ':' . $password));
    }

    /**
     * Replace one part of this URI.
     *
     * @param string          $part  The part to replace (for example 'query')
     * @param int|string|null $value Its new value (for example 'page_size=1')
     */
    private function with(string $part, int | string | null $value): self
    {
        $this->parts[$part] = $value;

        return $this;
    }
}
