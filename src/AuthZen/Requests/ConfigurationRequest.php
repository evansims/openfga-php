<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Network\{RequestContext, RequestMethod};
use OpenFGA\Requests\PathSegment;
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\StreamFactoryInterface;
use ReflectionException;

/**
 * Request for a store's AuthZEN configuration.
 *
 * The request is sent to `GET /.well-known/authzen-configuration/{store_id}` without a body.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see ConfigurationRequestInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final readonly class ConfigurationRequest implements ConfigurationRequestInterface
{
    /**
     * @param string $store The store ID
     *
     * @throws ClientThrowable          If the store ID is empty, ".", or ".."
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private string $store,
    ) {
        if ('' === $this->store) {
            throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
        }

        PathSegment::assertStore($this->store);
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    {
        return new RequestContext(
            method: RequestMethod::GET,
            url: '/.well-known/authzen-configuration/' . PathSegment::encode($this->store),
            useApiUrl: true,
            resendable: true,
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getStore(): string
    {
        return $this->store;
    }
}
