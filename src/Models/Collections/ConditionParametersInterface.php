<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use Override;

/**
 * The typed parameters of a condition, keyed by parameter name.
 *
 * A condition's expression reads its parameters by name, and the API sends and receives them as a map
 * from each name to its type, such as `{"region": {"type_name": "TYPE_NAME_STRING"}}`.
 *
 * @extends KeyedCollectionInterface<\OpenFGA\Models\ConditionParameterInterface>
 *
 * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions
 */
interface ConditionParametersInterface extends KeyedCollectionInterface
{
    /**
     * Serialize the parameters as the map the API takes, keyed by parameter name.
     *
     * @return array<string, mixed> Each parameter's type, keyed by parameter name
     */
    #[Override]
    public function jsonSerialize(): array;
}
