<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use OpenFGA\Models\{ModelInterface, RelationReference, RelationReferenceInterface};

/**
 * A list of the types of user a relation accepts directly.
 *
 * Get one from `getDirectlyRelatedUserTypes()` on a relation's metadata.
 *
 * @extends IndexedCollection<\OpenFGA\Models\RelationReferenceInterface>
 */
final class RelationReferences extends IndexedCollection implements RelationReferencesInterface
{
    /**
     * @phpstan-var class-string<RelationReferenceInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = RelationReference::class;
}
