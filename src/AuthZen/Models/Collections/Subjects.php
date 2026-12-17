<?php

declare(strict_types=1);

namespace OpenFGA\AuthZen\Models\Collections;

use OpenFGA\AuthZen\Models\{Subject, SubjectInterface};
use OpenFGA\Models\Collections\IndexedCollection;
use OpenFGA\Models\ModelInterface;
use OpenFGA\Schemas\{CollectionSchema, CollectionSchemaInterface};
use Override;

/**
 * A list of the subjects an AuthZEN subject search returns.
 *
 * Each subject may perform the searched action on the searched resource.
 *
 * @experimental Experimental in OpenFGA; may change in a minor release.
 *
 * @extends IndexedCollection<\OpenFGA\AuthZen\Models\SubjectInterface>
 *
 * @see SubjectsInterface
 * @see SubjectInterface
 */
final class Subjects extends IndexedCollection implements SubjectsInterface
{
    /**
     * @phpstan-var class-string<SubjectInterface>
     *
     * @psalm-var class-string<ModelInterface>
     *
     * @var class-string<ModelInterface>
     */
    protected static string $itemType = Subject::class;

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
