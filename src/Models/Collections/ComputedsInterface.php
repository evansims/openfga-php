<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use Override;

/**
 * A list of computed usersets, each naming the relation that grants the access.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\Models\ComputedInterface>
 */
interface ComputedsInterface extends IndexedCollectionInterface
{
    /**
     * @return array<int, array{userset: string}>
     */
    #[Override]
    public function jsonSerialize(): array;
}
