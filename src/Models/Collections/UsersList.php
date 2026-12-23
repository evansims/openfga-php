<?php

declare(strict_types=1);

namespace OpenFGA\Models\Collections;

use OpenFGA\Models\{ModelInterface, UsersListUser, UsersListUserInterface};
use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
use Override;

/**
 * A list of the users at a leaf of a relationship's userset tree.
 *
 * Get one from `getUsers()` on a leaf of an expand response.
 *
 * @extends IndexedCollection<\OpenFGA\Models\UsersListUserInterface>
 */
final class UsersList extends IndexedCollection implements UsersListInterface
{
    /**
     * @phpstan-var class-string<UsersListUserInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = UsersListUser::class;

    private static ?CollectionSchemaInterface $schema = null;

    /**
     * @inheritDoc
     */
    #[Override]
    public static function schema(): CollectionSchemaInterface
    {
        return self::$schema ??= new CollectionSchema(
            className: self::class,
            itemType: /** @var class-string */ self::$itemType,
            requireItems: false,
            wrapperKey: 'users',
        );
    }
}
