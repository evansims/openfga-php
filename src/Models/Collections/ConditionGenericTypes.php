<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use OpenFGA\Models\{ConditionParameter, ConditionParameterInterface, ModelInterface};

/**
 * The generic types of a condition parameter's list or map type, in order.
 *
 * A `list<string>` parameter has one generic type, `string`; a `map<int>` parameter has one, `int`. The API
 * sends and receives them as a list, so build this collection from a list such as
 * `[new ConditionParameter(TypeName::STRING)]`.
 *
 * @extends IndexedCollection<\OpenFGA\Models\ConditionParameterInterface>
 *
 * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions
 */
final class ConditionGenericTypes extends IndexedCollection implements ConditionGenericTypesInterface
{
    /**
     * @phpstan-var class-string<ConditionParameterInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = ConditionParameter::class;
}
