<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use Override;

/**
 * A type definition's relations, keyed by relation name.
 *
 * Get one from `getRelations()` on a type definition.
 *
 * @extends KeyedCollectionInterface<\OpenFGA\Models\UsersetInterface>
 */
interface TypeDefinitionRelationsInterface extends KeyedCollectionInterface
{
    /**
     * Serialize the collection to an array.
     *
     * @return array<string, mixed>
     */
    #[Override]
    public function jsonSerialize(): array;
}
