<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use OpenFGA\Models\Collections\{TypeDefinitionRelations, TypeDefinitionRelationsInterface};
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;
use stdClass;

/**
 * Represents a type definition in your authorization model.
 *
 * A TypeDefinition defines an object type (like "document," "folder," "user")
 * and specifies the relations that can exist for objects of this type.
 * Each relation defines how users can be related to objects, such as "owner,"
 * "editor," or "viewer" relationships.
 *
 * Use this when defining the schema of object types and their allowed
 * relationships in your authorization model.
 */
final class TypeDefinition implements TypeDefinitionInterface
{
    public const string OPENAPI_MODEL = 'TypeDefinition';

    private static ?SchemaInterface $schema = null;

    /**
     * @param string                                $type      The object type this definition is for, for example `'document'`
     * @param TypeDefinitionRelationsInterface|null $relations The type's relations by name, each with the userset that has it, or null for none
     * @param MetadataInterface|null                $metadata  The metadata of each relation, and the module and source file when the model is modular, or null for none
     */
    public function __construct(
        private readonly string $type,
        private readonly ?TypeDefinitionRelationsInterface $relations = null,
        private readonly ?MetadataInterface $metadata = null,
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
                new SchemaProperty(name: 'type', type: 'string', required: true),
                new SchemaProperty(name: 'relations', type: 'object', className: TypeDefinitionRelations::class, required: false),
                new SchemaProperty(name: 'metadata', type: 'object', className: Metadata::class, required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getMetadata(): ?MetadataInterface
    {
        return $this->metadata;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getRelations(): ?TypeDefinitionRelationsInterface
    {
        return $this->relations;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $data = [
            'type' => $this->type,
        ];

        // Always include relations (even if empty)
        $relations = $this->relations;

        if ($relations instanceof TypeDefinitionRelationsInterface && 0 < $relations->count()) {
            $data['relations'] = $relations->jsonSerialize();
        } else {
            $data['relations'] = new stdClass; // Empty object for empty relations
        }

        if ($this->metadata instanceof MetadataInterface) {
            $data['metadata'] = $this->metadata->jsonSerialize();
        }

        return $data;
    }
}
