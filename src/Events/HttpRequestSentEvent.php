<?php

declare(strict_types=1);

namespace OpenFGA\Events;

use InvalidArgumentException;
use OpenFGA\Network\RequestRedactor;
use Psr\Http\Message\RequestInterface;

/**
 * Event fired when an HTTP request is sent to the OpenFGA API.
 *
 * This event contains the outgoing request details for telemetry and debugging.
 * It never carries credentials: both the request and the payload show the values
 * of the Authorization, Proxy-Authorization and Cookie headers as '[redacted]'.
 */
final class HttpRequestSentEvent extends AbstractEvent
{
    /**
     * The sent request with its credential headers redacted.
     */
    private readonly RequestInterface $request;

    /**
     * Create a new HTTP request sent event.
     *
     * @param RequestInterface $request   The HTTP request being sent; the event keeps a redacted copy
     * @param string           $operation The OpenFGA operation name (for example, 'check', 'write')
     * @param string|null      $storeId   The store ID for the operation
     * @param string|null      $modelId   The model ID for the operation
     *
     * @throws InvalidArgumentException If the PSR-7 implementation rejects a redacted header
     */
    public function __construct(
        RequestInterface $request,
        private readonly string $operation,
        private readonly ?string $storeId = null,
        private readonly ?string $modelId = null,
    ) {
        $this->request = RequestRedactor::request($request);

        parent::__construct([
            'method' => $this->request->getMethod(),
            'uri' => RequestRedactor::url($this->request->getUri()),
            'operation' => $this->operation,
            'store_id' => $this->storeId,
            'model_id' => $this->modelId,
            'headers' => $this->request->getHeaders(),
            'body_size' => $this->request->getBody()->getSize(),
        ]);
    }

    /**
     * Get the model ID for the operation.
     *
     * @return string|null The model ID or null if not applicable
     */
    public function getModelId(): ?string
    {
        return $this->modelId;
    }

    /**
     * Get the OpenFGA operation name.
     *
     * @return string The operation name (for example, 'check', 'write', 'read')
     */
    public function getOperation(): string
    {
        return $this->operation;
    }

    /**
     * Get the HTTP request being sent.
     *
     * @return RequestInterface The PSR-7 request, with '[redacted]' in place of credential header values
     */
    public function getRequest(): RequestInterface
    {
        return $this->request;
    }

    /**
     * Get the store ID for the operation.
     *
     * @return string|null The store ID or null if not applicable
     */
    public function getStoreId(): ?string
    {
        return $this->storeId;
    }
}
