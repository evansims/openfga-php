<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use OpenFGA\Exceptions\{ClientThrowable, NetworkException};
use OpenFGA\Requests\RequestInterface;
use Psr\Http\Message\{RequestInterface as HttpRequestInterface, ResponseInterface as HttpResponseInterface};

/**
 * Service for handling HTTP communication.
 *
 * This service abstracts HTTP operations from the Client class,
 * providing a clean interface for sending requests and managing
 * HTTP-related state like last request/response tracking.
 */
interface HttpServiceInterface
{
    /**
     * Get the last HTTP request sent.
     *
     * Returns the most recent HTTP request this service sent, useful for debugging
     * and error reporting. A call that fails before its request is sent, such as one
     * whose authentication fails while the request is built, leaves it as it was.
     * The returned request shows `[redacted]` in place of credential headers, so it
     * is for inspection and not for sending again. A token request to an identity
     * provider is never recorded here.
     *
     * @return HttpRequestInterface|null The last request sent, or null if none has been sent
     */
    public function getLastRequest(): ?HttpRequestInterface;

    /**
     * Get the HTTP response to the last request sent.
     *
     * Returns the response to the request that getLastRequest() returns, useful for
     * debugging and error reporting. A response with an error status, or with a body
     * over the size limit, is still recorded. When that request got no response, for
     * example because the connection failed, this is null. A call that fails before
     * its request is sent leaves getLastRequest() and getLastResponse() as they were.
     * A token request to an identity provider, and its response, are never recorded here.
     *
     * @return HttpResponseInterface|null The response to the last request sent, or null if it got none
     */
    public function getLastResponse(): ?HttpResponseInterface;

    /**
     * Send an HTTP request.
     *
     * Sends a request to the OpenFGA API and returns the response.
     * This method handles all HTTP-level concerns including authentication,
     * retries, and error handling. A response body larger than the configured
     * limit fails with a NetworkException (NetworkError::Unexpected) whose context
     * message names the limit; a streamed list of objects answered with 200 is exempt.
     *
     * @param RequestInterface $request The OpenFGA request to send
     *
     * @throws NetworkException For network-related errors
     * @throws ClientThrowable  For other client errors
     *
     * @return HttpResponseInterface The HTTP response
     */
    public function send(RequestInterface $request): HttpResponseInterface;
}
