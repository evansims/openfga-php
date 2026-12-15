<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use LogicException;
use Override;
use Psr\Http\Client\{ClientExceptionInterface, ClientInterface};
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use PsrDiscovery\Discover;
use RuntimeException;
use SensitiveParameter;
use SensitiveParameterValue;

/**
 * PSR-18 compliant HTTP client implementation.
 *
 * This implementation wraps any PSR-18 compatible HTTP client,
 * providing automatic discovery if no client is provided. It ensures
 * compatibility with various HTTP client libraries while maintaining
 * a consistent interface for the OpenFGA SDK. The PSR-18 client is held inside a
 * SensitiveParameterValue, so dump(), var_export() and an (array) cast never show it
 * or the requests it keeps, and serialize() throws.
 */
final readonly class PsrHttpClient implements HttpClientInterface
{
    /**
     * The underlying PSR-18 HTTP client, held so that only send() reaches it.
     */
    private SensitiveParameterValue $httpClient;

    /**
     * Create a new PSR HTTP client instance.
     *
     * @param ClientInterface|null $httpClient Optional PSR-18 HTTP client; will use discovery if not provided
     */
    public function __construct(#[SensitiveParameter] ?ClientInterface $httpClient = null)
    {
        $this->httpClient = new SensitiveParameterValue($httpClient ?? $this->discoverHttpClient());
    }

    /**
     * @inheritDoc
     *
     * @throws ClientExceptionInterface If an error happens during processing the request
     * @throws LogicException           If the held client is not a PSR-18 client
     */
    #[Override]
    public function send(#[SensitiveParameter] RequestInterface $request): ResponseInterface
    {
        return $this->httpClient()->sendRequest($request);
    }

    /**
     * Discover an available PSR-18 HTTP client.
     *
     * Uses PSR discovery to find an available HTTP client implementation
     * in the current environment.
     *
     * @throws RuntimeException If no PSR-18 client can be discovered
     *
     * @return ClientInterface The discovered HTTP client
     */
    private function discoverHttpClient(): ClientInterface
    {
        $client = Discover::httpClient();

        if (null === $client) {
            throw new RuntimeException('No PSR-18 HTTP client found. Please install a PSR-18 compatible HTTP client package.');
        }

        return $client;
    }

    /**
     * Read the PSR-18 client out of its SensitiveParameterValue.
     *
     * @throws LogicException If the held value is not a PSR-18 client
     *
     * @return ClientInterface The client given to the constructor or discovered
     */
    private function httpClient(): ClientInterface
    {
        if ($this->httpClient->getValue() instanceof ClientInterface) {
            return $this->httpClient->getValue();
        }

        throw new LogicException('The HTTP client must be a PSR-18 client.');
    }
}
