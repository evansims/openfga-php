<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use Override;

/**
 * A list of the users at a leaf of a relationship's userset tree.
 *
 * Get one from `getUsers()` on a leaf of an expand response.
 *
 * @extends IndexedCollectionInterface<\OpenFGA\Models\UsersListUserInterface>
 */
interface UsersListInterface extends IndexedCollectionInterface
{
    /**
     * @return array<int, string>
     */
    #[Override]
    public function jsonSerialize(): array;
}
