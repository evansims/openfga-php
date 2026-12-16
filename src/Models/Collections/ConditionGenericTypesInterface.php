<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use Override;

/**
 * The generic types of a condition parameter's list or map type, in order.
 *
 * Use this to give the element type of a `list` parameter or the value type of a `map` parameter. The API
 * sends and receives generic types as a list, such as `[{"type_name": "TYPE_NAME_STRING"}]`.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\Models\ConditionParameterInterface>
 *
 * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions
 */
interface ConditionGenericTypesInterface extends IndexedCollectionInterface
{
    /**
     * Serialize the generic types as the list the API takes.
     *
     * @return list<array{type_name: string, generic_types?: array<int, mixed>}> Each generic type, in order
     */
    #[Override]
    public function jsonSerialize(): array;
}
