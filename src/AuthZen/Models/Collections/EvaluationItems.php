<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\{EvaluationItem, EvaluationItemInterface};
use OpenFGA\Models\Collections\IndexedCollection;
use OpenFGA\Models\ModelInterface;
use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
use Override;

/**
 * A list of the evaluations in an AuthZEN batch request.
 *
 * Each item sets what differs from the request, such as the action, and the results come back in the order
 * of the items.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollection<\OpenFGA\AuthZen\Models\EvaluationItemInterface>
 *
 * @see EvaluationItemsInterface
 * @see EvaluationItemInterface
 */
final class EvaluationItems extends IndexedCollection implements EvaluationItemsInterface
{
    /**
     * @phpstan-var class-string<EvaluationItemInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = EvaluationItem::class;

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
