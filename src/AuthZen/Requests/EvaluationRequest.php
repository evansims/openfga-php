<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use const JSON_THROW_ON_ERROR;

use InvalidArgumentException;
use JsonException;
use OpenFGA\AuthZen\Models\{ActionInterface, ResourceInterface, SubjectInterface};
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Network\{RequestContext, RequestMethod};
use OpenFGA\Requests\PathSegment;
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\StreamFactoryInterface;
use ReflectionException;

/**
 * Request for an AuthZEN access evaluation: may this subject perform this action on this resource?
 *
 * The request is sent to `POST /stores/{store_id}/access/v1/evaluation`. A model ID, when given, is sent as the
 * `Openfga-Authorization-Model-Id` header.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see EvaluationRequestInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final readonly class EvaluationRequest implements EvaluationRequestInterface
{
    /**
     * @param string            $store    The store ID
     * @param SubjectInterface  $subject  The subject asking for access, for example `new Subject('user', 'anne')`
     * @param ActionInterface   $action   The action, whose name is a relation, for example `new Action('viewer')`
     * @param ResourceInterface $resource The resource, for example `new Resource('document', 'roadmap')`
     * @param object|null       $context  Values for conditions, for example `(object) ['ip' => '10.0.0.1']`; sent as
     *                                    `json_encode()` writes it, as for `check()`
     * @param string|null       $model    The authorization model ID, or null for the store's latest model
     *
     * @throws ClientThrowable          If the store ID or the model ID (when given) is empty, or the store ID is "." or
     *                                  ".."
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private string $store,
        private SubjectInterface $subject,
        private ActionInterface $action,
        private ResourceInterface $resource,
        private ?object $context = null,
        private ?string $model = null,
    ) {
        if ('' === $this->store) {
            throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_STORE_ID_EMPTY)]);
        }

        PathSegment::assertStore($this->store);

        if ('' === $this->model) {
            throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::REQUEST_MODEL_ID_EMPTY)]);
        }
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getAction(): ActionInterface
    {
        return $this->action;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getContext(): ?object
    {
        return $this->context;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getModel(): ?string
    {
        return $this->model;
    }

    /**
     * @inheritDoc
     *
     * @throws JsonException If the body cannot be encoded as JSON
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
    {
        $body = array_filter([
            'subject' => $this->subject->jsonSerialize(),
            'action' => $this->action->jsonSerialize(),
            'resource' => $this->resource->jsonSerialize(),
            'context' => $this->context,
        ], static fn ($value): bool => null !== $value);

        return new RequestContext(
            method: RequestMethod::POST,
            url: '/stores/' . PathSegment::encode($this->store) . '/access/v1/evaluation',
            body: $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR)),
            headers: null === $this->model ? [] : ['Openfga-Authorization-Model-Id' => $this->model],
            useApiUrl: true,
            resendable: true,
            maxResponseBytes: RequestContext::SMALL_RESPONSE_BYTES,
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getResource(): ResourceInterface
    {
        return $this->resource;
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

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getSubject(): SubjectInterface
    {
        return $this->subject;
    }
}
