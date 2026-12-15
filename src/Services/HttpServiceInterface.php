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
     * Returns the most recent HTTP request sent by this service,
     * useful for debugging and error reporting. The returned request shows
     * `[redacted]` in place of credential headers, so it is for inspection
     * and not for sending again.
     *
     * @return HttpRequestInterface|null The last request, or null if no requests sent
     */
    public function getLastRequest(): ?HttpRequestInterface;

    /**
     * Get the HTTP response to the last call.
     *
     * Returns the response to the most recent call sent through this service,
     * useful for debugging and error reporting. A response with an error status,
     * or with a body over the size limit, is still recorded. After a call that got
     * no response, because it failed before it was sent or the connection failed,
     * this is null rather than the response to an earlier call.
     *
     * @return HttpResponseInterface|null The last call's response, or null if that call received none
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
