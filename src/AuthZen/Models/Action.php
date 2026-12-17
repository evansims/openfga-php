<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\JsonObject;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

/**
 * The action an AuthZEN request asks about, named after a relation in your authorization model.
 *
 * Create one with a relation's name, such as `new Action('can_read')`, to ask whether a subject may perform it
 * on a resource. An action search returns its results as actions too.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see ActionInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class Action implements ActionInterface
{
    public const string OPENAPI_MODEL = 'Action';

    private static ?SchemaInterface $schema = null;

    /**
     * @param string                    $name       The relation to check, for example `'can_read'`
     * @param array<string, mixed>|null $properties Optional attributes of the action, for example
     *                                              `['method' => 'GET']`; always sent as a JSON object
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    public function __construct(
        private readonly string $name,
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
                new SchemaProperty(name: 'name', type: 'string', required: true),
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
    public function getName(): string
    {
        return $this->name;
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
    public function jsonSerialize(): array
    {
        return array_filter([
            'name' => $this->name,
            'properties' => null === $this->properties ? null : JsonObject::from($this->properties),
        ], static fn ($value): bool => null !== $value);
    }
}
