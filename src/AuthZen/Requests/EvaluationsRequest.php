<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Requests;

use const JSON_THROW_ON_ERROR;

use InvalidArgumentException;
use JsonException;
use OpenFGA\AuthZen\Models\{ActionInterface, ResourceInterface, SubjectInterface};
use OpenFGA\AuthZen\Models\Collections\EvaluationItemsInterface;
use OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic;
use OpenFGA\Exceptions\{ClientError, ClientThrowable};
use OpenFGA\Messages;
use OpenFGA\Network\{RequestContext, RequestMethod};
use OpenFGA\Requests\PathSegment;
use OpenFGA\Translation\Translator;
use Override;
use Psr\Http\Message\StreamFactoryInterface;
use ReflectionException;

/**
 * Request for a batch of AuthZEN access evaluations that share defaults.
 *
 * The request is sent to `POST /stores/{store_id}/access/v1/evaluations`. The defaults are sent once, each
 * evaluation with only what it sets, and the semantic, when given, as `options.evaluations_semantic`. A model ID,
 * when given, is sent as the `Openfga-Authorization-Model-Id` header.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see EvaluationsRequestInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final readonly class EvaluationsRequest implements EvaluationsRequestInterface
{
    /**
     * @param string                   $store       The store ID
     * @param EvaluationItemsInterface $evaluations The evaluations, each setting only what differs from the
     *                                              defaults, for example
     *                                              `new EvaluationItem(action: new Action('editor'))`
     * @param SubjectInterface|null    $subject     The subject every evaluation uses unless it sets its own
     * @param ActionInterface|null     $action      The action every evaluation uses unless it sets its own
     * @param ResourceInterface|null   $resource    The resource every evaluation uses unless it sets its own
     * @param object|null              $context     Values for conditions every evaluation uses unless it sets its
     *                                              own; sent as `json_encode()` writes it, as for `check()`
     * @param EvaluationsSemantic|null $semantic    How the server proceeds after each decision, or null for its
     *                                              default of running every evaluation
     * @param string|null              $model       The authorization model ID, or null for the store's latest model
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
        private EvaluationItemsInterface $evaluations,
        private ?SubjectInterface $subject = null,
        private ?ActionInterface $action = null,
        private ?ResourceInterface $resource = null,
        private ?object $context = null,
        private ?EvaluationsSemantic $semantic = null,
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
    public function getAction(): ?ActionInterface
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
    public function getEvaluations(): EvaluationItemsInterface
    {
        return $this->evaluations;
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
            'subject' => $this->subject?->jsonSerialize(),
            'action' => $this->action?->jsonSerialize(),
            'resource' => $this->resource?->jsonSerialize(),
            'context' => $this->context,
            'evaluations' => $this->evaluations->jsonSerialize(),
            'options' => null === $this->semantic ? null : ['evaluations_semantic' => $this->semantic->value],
        ], static fn ($value): bool => null !== $value);

        return new RequestContext(
            method: RequestMethod::POST,
            url: '/stores/' . PathSegment::encode($this->store) . '/access/v1/evaluations',
            body: $streamFactory->createStream(json_encode($body, JSON_THROW_ON_ERROR)),
            headers: null === $this->model ? [] : ['Openfga-Authorization-Model-Id' => $this->model],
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
    public function getResource(): ?ResourceInterface
    {
        return $this->resource;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getSemantic(): ?EvaluationsSemantic
    {
        return $this->semantic;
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
    public function getSubject(): ?SubjectInterface
    {
        return $this->subject;
    }
}
