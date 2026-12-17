<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\JsonObject;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

/**
 * The type of subject an AuthZEN subject search returns.
 *
 * Use one to ask, for example, which users may read a document: `new SubjectFilter('user')`. The search
 * returns every matching subject of that type.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see SubjectFilterInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class SubjectFilter implements SubjectFilterInterface
{
    public const string OPENAPI_MODEL = 'SubjectFilter';

    private static ?SchemaInterface $schema = null;

    /**
     * @param string                    $type       The type of subject to search for, for example `'user'`
     * @param string|null               $id         An optional subject identifier, which the search ignores
     * @param array<string, mixed>|null $properties Optional attributes of the filter, for example
     *                                              `['department' => 'sales']`; always sent as a JSON object
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private readonly string $type,
        private readonly ?string $id = null,
        private readonly ?array $properties = null,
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
                new SchemaProperty(name: 'type', type: 'string', required: true),
                new SchemaProperty(name: 'id', type: 'string', required: false),
                new SchemaProperty(name: 'properties', type: 'object', format: 'map', required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getId(): ?string
    {
        return $this->id;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getProperties(): ?array
    {
        return $this->properties;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return array_filter([
            'type' => $this->type,
            'id' => $this->id,
            'properties' => null === $this->properties ? null : JsonObject::from($this->properties),
        ], static fn ($value): bool => null !== $value);
    }
}
