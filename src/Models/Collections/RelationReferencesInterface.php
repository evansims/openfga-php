<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use Override;

/**
 * A list of the types of user a relation accepts directly.
 *
 * Get one from `getDirectlyRelatedUserTypes()` on a relation's metadata.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\Models\RelationReferenceInterface>
 */
interface RelationReferencesInterface extends IndexedCollectionInterface
{
    /**
     * Serialize the collection to an array.
     *
     * @return array<string, array{type: string, relation?: string, wildcard?: object, condition?: string}>
     */
    #[Override]
    public function jsonSerialize(): array;
}
