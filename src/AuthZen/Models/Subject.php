<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models;

use OpenFGA\Models\JsonObject;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

/**
 * The user, service or other principal an AuthZEN request asks about.
 *
 * Create one with the type and id of a user in your authorization model, such as `new Subject('user', 'anne')`,
 * to ask whether that user may perform an action on a resource. A subject search returns its results as
 * subjects too.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @see SubjectInterface
 * @see https://openid.net/specs/authorization-api-1_0.html AuthZEN Authorization API
 */
final class Subject implements SubjectInterface
{
    public const string OPENAPI_MODEL = 'Subject';

    private static ?SchemaInterface $schema = null;

    /**
     * @param string                    $type       The subject's type in your authorization model, for example
     *                                              `'user'`
     * @param string                    $id         The subject's identifier within its type, for example `'anne'`
     * @param array<string, mixed>|null $properties Optional attributes of the subject, for example
     *                                              `['department' => 'sales']`; always sent as a JSON object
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
