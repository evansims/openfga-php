<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use OpenFGA\Models\{Computed, ComputedInterface, ModelInterface};

/**
 * A list of computed usersets, each naming the relation that grants the access.
 *
 * @extends IndexedCollection<\OpenFGA\Models\ComputedInterface>
 */
final class Computeds extends IndexedCollection implements ComputedsInterface
{
    /**
     * @phpstan-var class-string<ComputedInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = Computed::class;
}
