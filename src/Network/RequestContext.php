<?php

declare(strict_types=1);

namespace OpenFGA\Network;

use Override;
use Psr\Http\Message\StreamInterface;

/**
 * Implementation of request context for OpenFGA API operations.
 *
 * This class provides a concrete implementation of the RequestContextInterface,
 * encapsulating all the information needed to construct and execute HTTP requests
 * to the OpenFGA API. It stores request metadata including HTTP method, URL,
 * headers, body content, and routing configuration in an immutable structure.
 *
 * The RequestContext serves as a data transfer object that carries request
 * information from the high-level API operations down to the HTTP transport
 * layer, ensuring that all necessary context is preserved throughout the
 * request processing pipeline.
 *
 * @see RequestContextInterface Request context interface
 */
final readonly class RequestContext implements RequestContextInterface
{
    /**
     * Create a new request context for an OpenFGA API operation.
     *
     * Constructs an immutable request context containing all the information
     * necessary to execute an HTTP request to the OpenFGA API. The context
     * encapsulates the request method, target URL, optional body content,
     * custom headers, and routing configuration.
     *
     * @param RequestMethod         $method         The HTTP method for this request (GET, POST, PUT, DELETE)
     * @param string                $url            The target URL path for the API operation, typically relative
     *                                              to the base API URL
     * @param StreamInterface|null  $body           Optional request body stream containing JSON data for POST/PUT
     *                                              operations
     * @param array<string, string> $headers        Custom HTTP headers to include with the request, merged with
     *                                              default headers
     * @param bool                  $useApiUrl      Whether to prepend the base API URL to the request URL (true for
     *                                              most operations)
     * @param bool                  $resendable     Whether the request may be sent again after a transport error,
     *                                              because repeating it has no further effect (true for a check, a
     *                                              read, or an assertion write that replaces; false for anything
     *                                              that creates something or writes tuples)
     * @param bool                  $retryResponses Whether the request manager may send the request again after a
     *                                              429, or after a 408, 422, 502, 503 or 504 when it is resendable
     *                                              (false for a chunk of a non-transactional write, which is retried
     *                                              by the write itself)
     */
    public function __construct(
        private RequestMethod $method,
        private string $url,
        private ?StreamInterface $body = null,
        private array $headers = [],
        private bool $useApiUrl = true,
        private bool $resendable = false,
        private bool $retryResponses = true,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getBody(): ?StreamInterface
    {
        return $this->body;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getMethod(): RequestMethod
    {
        return $this->method;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * Tell whether the request may be sent again after a transport error.
     *
     * A request that is safe to repeat, such as a check or a listing, may be handed
     * to the retry strategy, and is also sent again after a 408, 422, 502, 503 or 504.
     * Anything else is not sent again after a transport error or those statuses,
     * because the server may have applied the first attempt even though its answer
     * never arrived; it is sent again only after a 429, as retriesResponses() allows.
     *
     * @return bool True when the request may be sent again after a transport error, false when it may not
     */
    public function isResendable(): bool
    {
        return $this->resendable;
    }

    /**
     * Tell whether a refused or unavailable response may be answered by sending the request again.
     *
     * When the server answers 429, the request manager waits as long as the
     * `Retry-After` header asks, up to 30 seconds, and sends the request again, up to
     * `httpMaxRetries` times. A request that is safe to repeat is also sent again
     * after a 408, 422, 502, 503 or 504. A chunk of a non-transactional write says
     * no, because the write retries each chunk itself.
     *
     * @return bool True when the request manager may retry a refused response, false when it returns the first one
     */
    public function retriesResponses(): bool
    {
        return $this->retryResponses;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function useApiUrl(): bool
    {
        return $this->useApiUrl;
    }
}
