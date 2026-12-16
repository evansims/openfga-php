<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

/**
 * The condition a relationship tuple is written with: a condition's name and the context stored with it.
 *
 * Pass one to `tuple()` or `TupleKey` to make a relationship conditional, such as
 * `new RelationshipCondition('in_region', ['allowed' => ['us', 'ca']])`, and read one back from every
 * tuple the server returns with a condition. The condition itself, its expression and parameters, belongs
 * to the authorization model; see `Condition`.
 *
 * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions Documentation
 */
final class RelationshipCondition implements RelationshipConditionInterface
{
    public const string OPENAPI_MODEL = 'RelationshipCondition';

    private static ?SchemaInterface $schema = null;

    /**
     * @param string                       $name    The name of a condition in the authorization model, for example
     *                                              `'in_region'`
     * @param array<array-key, mixed>|null $context Optional values stored with the relationship, for example
     *                                              `['allowed' => ['us', 'ca']]`; always sent as a JSON object
     */
    public function __construct(
        private readonly string $name,
        private readonly ?array $context = null,
    ) {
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
                new SchemaProperty(name: 'name', type: 'string', required: true),
                new SchemaProperty(name: 'context', type: 'object', format: 'map', required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getContext(): ?array
    {
        return $this->context;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return array_filter([
            'name' => $this->name,
            'context' => null === $this->context ? null : JsonObject::from($this->context),
        ], static fn ($value): bool => null !== $value);
    }
}
