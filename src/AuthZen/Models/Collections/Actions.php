<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\{Action, ActionInterface};
use OpenFGA\Models\Collections\IndexedCollection;
use OpenFGA\Models\ModelInterface;
use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
use Override;

/**
 * A list of the actions an AuthZEN action search returns.
 *
 * The searched subject may perform each action on the searched resource.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollection<\OpenFGA\AuthZen\Models\ActionInterface>
 *
 * @see ActionsInterface
 * @see ActionInterface
 */
final class Actions extends IndexedCollection implements ActionsInterface
{
    /**
     * @phpstan-var class-string<ActionInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = Action::class;

    private static ?CollectionSchemaInterface $schema = null;

    /**
     * @inheritDoc
     *
     * @experimental Experimental in OpenFGA; may change in a minor release.
     */
    #[Override]
    public static function schema(): CollectionSchemaInterface
    {
        return self::$schema ??= new CollectionSchema(
            className: self::class,
            itemType: /** @var class-string */ self::$itemType,
            requireItems: false,
        );
    }
}
