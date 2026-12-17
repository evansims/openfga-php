<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\{EvaluationResult, EvaluationResultInterface};
use OpenFGA\Models\Collections\IndexedCollection;
use OpenFGA\Models\ModelInterface;
use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
use Override;

/**
 * A list of the results of an AuthZEN batch evaluation.
 *
 * The results are in the order of the evaluations the request sent, so the result at an index answers the
 * item at the same index.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollection<\OpenFGA\AuthZen\Models\EvaluationResultInterface>
 *
 * @see EvaluationResultsInterface
 * @see EvaluationResultInterface
 */
final class EvaluationResults extends IndexedCollection implements EvaluationResultsInterface
{
    /**
     * @phpstan-var class-string<EvaluationResultInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = EvaluationResult::class;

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
