<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use OpenFGA\Models\{ModelInterface, UserTypeFilter, UserTypeFilterInterface};

/**
 * A list of the types of user a list users request returns.
 *
 * Create one with the `filters()` helper, or pass it filters yourself.
 *
 * @extends IndexedCollection<\OpenFGA\Models\UserTypeFilterInterface>
 */
final class UserTypeFilters extends IndexedCollection implements UserTypeFiltersInterface
{
    /**
     * @phpstan-var class-string<UserTypeFilterInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = UserTypeFilter::class;
}
