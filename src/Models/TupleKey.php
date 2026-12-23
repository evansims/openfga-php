<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientError, ClientException, ErrorText};
use OpenFGA\Messages;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use OpenFGA\Translation\Translator;
use Override;
use ReflectionException;

/**
 * Represents a relationship tuple key defining a connection between user, relation, and object.
 *
 * A TupleKey is the fundamental unit of authorization in OpenFGA, representing
 * a specific relationship like "user:anne is reader of document:budget."
 * It consists of three parts: user (who), relation (what type of access),
 * and object (what resource), optionally with a condition for attribute-based access.
 *
 * Use this when creating, querying, or managing specific relationships in your
 * authorization system.
 */
final class TupleKey implements TupleKeyInterface
{
    public const string OPENAPI_MODEL = 'TupleKey';

    private static ?SchemaInterface $schema = null;

    /**
     * @param string                              $user      The user associated with the tuple key
     * @param string                              $relation  The relation associated with the tuple key
     * @param string                              $object    The object associated with the tuple key
     * @param RelationshipConditionInterface|null $condition Optional condition for the tuple key, such as
     *                                                       `new RelationshipCondition('in_region')`
     *
     * @throws ClientException          If the user or object has whitespace between other characters
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    public function __construct(
        private readonly string $user,
        private readonly string $relation,
        private readonly string $object,
        private readonly ?RelationshipConditionInterface $condition = null,
    ) {
        // Validate that identifiers don't contain internal whitespace
        // We check for whitespace between non-whitespace characters, not leading/trailing
        if (1 === preg_match('/\S\s+\S/', $this->user)) {
            throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_INVALID_IDENTIFIER_FORMAT, ['identifier' => ErrorText::cut($this->user), ])]);
        }

        if (1 === preg_match('/\S\s+\S/', $this->object)) {
            throw ClientError::Validation->exception(context: ['message' => Translator::trans(Messages::MODEL_INVALID_IDENTIFIER_FORMAT, ['identifier' => ErrorText::cut($this->object), ])]);
        }
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function schema(): SchemaInterface
    {
        return self::$schema ??= new Schema(
            className: self::class,
            properties: [
                new SchemaProperty(name: 'user', type: 'string', required: true),
                new SchemaProperty(name: 'relation', type: 'string', required: true),
                new SchemaProperty(name: 'object', type: 'string', required: true),
                new SchemaProperty(
                    name: 'condition',
                    type: 'object',
                    className: RelationshipCondition::class,
                    required: false,
                ),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getCondition(): ?RelationshipConditionInterface
    {
        return $this->condition;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getObject(): string
    {
        return $this->object;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getRelation(): string
    {
        return $this->relation;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getUser(): string
    {
        return $this->user;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $condition = null === $this->condition
            ? null
            : new RelationshipCondition($this->condition->getName(), $this->condition->getContext());

        return array_filter([
            'user' => $this->user,
            'relation' => $this->relation,
            'object' => $this->object,
            'condition' => $condition?->jsonSerialize(),
        ], static fn ($value): bool => null !== $value);
    }
}
