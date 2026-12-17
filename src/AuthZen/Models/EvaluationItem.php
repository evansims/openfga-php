<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\JsonObject;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;
use stdClass;

/**
 * One evaluation in an AuthZEN batch request, setting only what differs from the request's defaults.
 *
 * Set any of a subject, action, resource and context, such as `new EvaluationItem(action: new Action('can_write'))`
 * to ask the same question as the request with another action. The results come back in the order of the items.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see EvaluationItemInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class EvaluationItem implements EvaluationItemInterface
{
    public const string OPENAPI_MODEL = 'EvaluationsItemRequest';

    private static ?SchemaInterface $schema = null;

    /**
     * @param SubjectInterface|null  $subject  The subject to ask about, or null to use the request's
     * @param ActionInterface|null   $action   The action to ask about, or null to use the request's
     * @param ResourceInterface|null $resource The resource to ask about, or null to use the request's
     * @param object|null            $context  Values for conditions, for example `(object) ['ip' => '10.0.0.1']`,
     *                                         or null to use the request's; its public properties are always
     *                                         sent as a JSON object
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private readonly ?SubjectInterface $subject = null,
        private readonly ?ActionInterface $action = null,
        private readonly ?ResourceInterface $resource = null,
        private readonly ?object $context = null,
    ) {
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public static function schema(): SchemaInterface
    {
        return self::$schema ??= new Schema(
            className: self::class,
            properties: [
                new SchemaProperty(name: 'subject', type: 'object', required: false, className: Subject::class),
                new SchemaProperty(name: 'action', type: 'object', required: false, className: Action::class),
                new SchemaProperty(name: 'resource', type: 'object', required: false, className: Resource::class),
                new SchemaProperty(name: 'context', type: 'object', format: 'map', required: false),
            ],
        );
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
    public function getSubject(): ?SubjectInterface
    {
        return $this->subject;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array | stdClass
    {
        $item = array_filter([
            'subject' => $this->subject?->jsonSerialize(),
            'action' => $this->action?->jsonSerialize(),
            'resource' => $this->resource?->jsonSerialize(),
            'context' => null === $this->context ? null : JsonObject::from(get_object_vars($this->context)),
        ], static fn ($value): bool => null !== $value);

        return [] === $item ? new stdClass : $item;
    }
}
