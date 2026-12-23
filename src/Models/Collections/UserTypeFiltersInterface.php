<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use Override;

/**
 * A list of the types of user a list users request returns.
 *
 * Create one with the `filters()` helper, or pass it filters yourself.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\Models\UserTypeFilterInterface>
 */
interface UserTypeFiltersInterface extends IndexedCollectionInterface
{
    /**
     * @return array<int, array{type: string, relation?: string}>
     */
    #[Override]
    public function jsonSerialize(): array;
}
