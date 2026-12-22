<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Support\Http;

use Symfony\Contracts\HttpClient\{HttpClientInterface, ResponseInterface, ResponseStreamInterface};

/**
 * Symfony HTTP client for tests that follows redirects the way Symfony's real transports do.
 *
 * Symfony's MockHttpClient reports a redirect's target but never follows it. This decorator
 * follows it, up to the max_redirects option, 20 by default as in Symfony, and sends the same
 * method and options again, as a 307 or 308 asks.
 */
final class RedirectingHttpClient implements HttpClientInterface
{
    /**
     * @param HttpClientInterface $client       The client that answers each request (for example a MockHttpClient)
     * @param int                 $maxRedirects The redirects to follow when a request does not say
     */
    public function __construct(
        private HttpClientInterface $client,
        private int $maxRedirects = self::OPTIONS_DEFAULTS['max_redirects'],
    ) {
    }

    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        $left = $options['max_redirects'] ?? $this->maxRedirects;
        $response = $this->client->request($method, $url, $options);

        while (0 < $left && 300 <= $response->getStatusCode() && null !== $response->getInfo('redirect_url')) {
            $response = $this->client->request($method, $response->getInfo('redirect_url'), $options);
            --$left;
        }

        return $response;
    }

    public function stream(ResponseInterface | iterable $responses, ?float $timeout = null): ResponseStreamInterface
    {
        return $this->client->stream($responses, $timeout);
    }

    public function withOptions(array $options): static
    {
        return new self($this->client->withOptions($options), $options['max_redirects'] ?? $this->maxRedirects);
    }
}
