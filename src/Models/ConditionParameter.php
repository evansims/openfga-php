<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use OpenFGA\Models\Collections\{ConditionGenericTypes, ConditionGenericTypesInterface};
use OpenFGA\Models\Enums\TypeName;
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;

/**
 * Represents a parameter type definition for ABAC conditions.
 *
 * ConditionParameter defines the type structure for parameters used in
 * attribute-based access control conditions. It specifies the data type
 * (string, int, list, map, etc.) and, for a list or a map, the generic type
 * of its elements.
 *
 * Use this when defining the expected parameter types for conditions
 * in your authorization model. The parameter's name is the key you give it
 * in ConditionParameters.
 *
 * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions
 */
final class ConditionParameter implements ConditionParameterInterface
{
    public const string OPENAPI_MODEL = 'ConditionParamTypeRef';

    private static ?SchemaInterface $schema = null;

    /**
     * Create the type of a condition parameter, or of an element of a list or a map.
     *
     * @param TypeName                            $typeName     The parameter's type (for example TypeName::LIST)
     * @param ConditionGenericTypesInterface|null $genericTypes The generic types of a list or map, in order
     *                                                          (for example `string` for a `list<string>`)
     */
    public function __construct(
        private readonly TypeName $typeName,
        private readonly ?ConditionGenericTypesInterface $genericTypes = null,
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
                new SchemaProperty(
                    name: 'type_name',
                    type: 'string',
                    required: true,
                    enum: array_map(static fn (TypeName $type): string => $type->value, TypeName::cases()),
                ),
                new SchemaProperty(
                    name: 'generic_types',
                    type: 'object',
                    className: ConditionGenericTypes::class,
                    required: false,
                ),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getGenericTypes(): ?ConditionGenericTypesInterface
    {
        return $this->genericTypes;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getTypeName(): TypeName
    {
        return $this->typeName;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function jsonSerialize(): array
    {
        return array_filter([
            'type_name' => $this->typeName->value,
            'generic_types' => $this->genericTypes?->jsonSerialize(),
        ], static fn ($value): bool => null !== $value);
    }
}
