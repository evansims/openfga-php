<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\JsonObject;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

/**
 * The object an AuthZEN request asks about, such as a document, folder or repository.
 *
 * Create one with the type and id of an object in your authorization model, such as
 * `new Resource('document', 'roadmap')`, to ask whether a subject may act on it. A resource search returns
 * its results as resources too.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see ResourceInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class Resource implements ResourceInterface
{
    public const string OPENAPI_MODEL = 'Resource';

    private static ?SchemaInterface $schema = null;

    /**
     * @param string                    $type       The resource's type in your authorization model, for example
     *                                              `'document'`
     * @param string                    $id         The resource's identifier within its type, for example `'roadmap'`
     * @param array<string, mixed>|null $properties Optional attributes of the resource, for example
     *                                              `['owner' => 'anne']`; always sent as a JSON object
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private readonly string $type,
        private readonly string $id,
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
                new SchemaProperty(name: 'id', type: 'string', required: true),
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
    public function getId(): string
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
