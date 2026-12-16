<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use Http\Client\HttpAsyncClient;
use Http\Promise\Promise;
use LogicException;
use Override;
use Psr\Http\Client\{ClientExceptionInterface, ClientInterface};
use Psr\Http\Message\{RequestInterface, ResponseInterface};
use PsrDiscovery\Discover;
use RuntimeException;
use SensitiveParameter;
use SensitiveParameterValue;
use Throwable;
use UnexpectedValueException;

use function interface_exists;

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
        return HeldValue::psrClient($this->httpClient)->sendRequest($request);
    }

    /**
     * Send a list of requests at once through the HTTPlug async client, and wait for each in turn.
     *
     * Every request is handed to sendAsyncRequest() before any is waited on, so the client
     * can have them all in flight together. The promises are then waited on in the order
     * of the requests, whatever order the responses arrive in. Each request is sent once:
     * nothing here retries. Whatever sendAsyncRequest() or wait() throws for a request is
     * that request's result and does not stop the others. It is returned as it was thrown
     * and may hold the real request, credentials included, so the caller must not let it
     * leave the transport layer.
     *
     * @internal Only RequestManager calls this, to send a group of requests concurrently
     *
     * @param list<RequestInterface> $requests The requests to send, as they go on the wire
     *
     * @throws LogicException If the held client cannot send asynchronously; check sendsConcurrently() first
     *
     * @return list<ResponseInterface|Throwable> Each request's response, or what was thrown for it, in request order
     */
    public function sendAll(#[SensitiveParameter] array $requests): array
    {
        $client = $this->asyncClient();

        if (! $client instanceof HttpAsyncClient) {
            throw new LogicException("sendAll() needs a PSR-18 client that implements HTTPlug's HttpAsyncClient; check sendsConcurrently() first.");
        }

        $pending = [];

        foreach ($requests as $request) {
            try {
                $pending[] = $client->sendAsyncRequest($request);
            } catch (Throwable $throwable) {
                $pending[] = $throwable;
            }
        }

        return array_map(self::settle(...), $pending);
    }

    /**
     * Tell whether sendAll() can send requests concurrently.
     *
     * True when HTTPlug is installed and the PSR-18 client also implements its
     * HttpAsyncClient, as clients such as Guzzle's HTTPlug adapter or Symfony's
     * HttplugClient do.
     *
     * @internal Only RequestManager calls this, to choose between send() and sendAll()
     *
     * @throws LogicException If the held client is not a PSR-18 client
     *
     * @return bool True when the held client implements Http\Client\HttpAsyncClient
     */
    public function sendsConcurrently(): bool
    {
        return $this->asyncClient() instanceof HttpAsyncClient;
    }

    /**
     * Wait for a promise and hand back its response, or what was thrown for its request.
     *
     * @param  Promise|Throwable           $pending The promise sendAsyncRequest() returned, or what it threw
     * @return ResponseInterface|Throwable The response, what sendAsyncRequest() or wait() threw, or an
     *                                     UnexpectedValueException when the promise held something else
     */
    private static function settle(Promise | Throwable $pending): ResponseInterface | Throwable
    {
        if ($pending instanceof Throwable) {
            return $pending;
        }

        try {
            /** @var mixed $response */
            $response = $pending->wait(true);
        } catch (Throwable $throwable) {
            return $throwable;
        }

        if ($response instanceof ResponseInterface) {
            return $response;
        }

        return new UnexpectedValueException('The HTTP client fulfilled a promise with something other than a PSR-7 response.');
    }

    /**
     * Read the held client as an HTTPlug async client.
     *
     * @throws LogicException If the held client is not a PSR-18 client
     *
     * @return HttpAsyncClient|null The held client when HTTPlug is installed and the client implements
     *                              HttpAsyncClient, or null
     */
    private function asyncClient(): ?HttpAsyncClient
    {
        if (! interface_exists(HttpAsyncClient::class)) {
            return null;
        }

        $client = HeldValue::psrClient($this->httpClient);

        return $client instanceof HttpAsyncClient ? $client : null;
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
}
