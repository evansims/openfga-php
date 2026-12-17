<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\{Resource, ResourceInterface};
use OpenFGA\Models\Collections\IndexedCollection;
use OpenFGA\Models\ModelInterface;
use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
use Override;

/**
 * A list of the resources an AuthZEN resource search returns.
 *
 * The searched subject may perform the searched action on each resource.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollection<\OpenFGA\AuthZen\Models\ResourceInterface>
 *
 * @see ResourcesInterface
 * @see ResourceInterface
 */
final class Resources extends IndexedCollection implements ResourcesInterface
{
    /**
     * @phpstan-var class-string<ResourceInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = Resource::class;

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
