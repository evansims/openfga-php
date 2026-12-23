<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use OpenFGA\Models\Collections\{Usersets, UsersetsInterface};
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty};
use Override;
use stdClass;

/**
 * Represents a userset specification for computing groups of users.
 *
 * A Userset defines how to compute a collection of users through various means:
 * computed relationships, tuple-to-userset operations, unions, intersections,
 * or differences. This is a fundamental building block for complex authorization
 * patterns where user groups are derived dynamically.
 *
 * Use this when defining how groups of users should be computed in your
 * authorization model rules.
 */
final class Userset implements UsersetInterface
{
    public const string OPENAPI_MODEL = 'Userset';

    private static ?SchemaInterface $schema = null;

    /**
     * Create a userset. Set the one parameter that says how its users are found.
     *
     * @param object|null                    $direct          Any object, such as `new stdClass`, for the users a tuple relates
     *                                                        directly; it is always sent as an empty object
     * @param ObjectRelationInterface|null   $computedUserset The users of another relation of the same object
     * @param TupleToUsersetV1Interface|null $tupleToUserset  The users of a relation of a related object
     * @param UsersetsInterface|null         $union           The usersets of which a user must be in at least one
     * @param UsersetsInterface|null         $intersection    The usersets of which a user must be in every one
     * @param DifferenceV1Interface|null     $difference      The userset a user must be in, and the one they must not
     */
    public function __construct(
        private readonly ?object $direct = null,
        private readonly ?ObjectRelationInterface $computedUserset = null,
        private readonly ?TupleToUsersetV1Interface $tupleToUserset = null,
        private readonly ?UsersetsInterface $union = null,
        private readonly ?UsersetsInterface $intersection = null,
        private readonly ?DifferenceV1Interface $difference = null,
    ) {
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public static function schema(): SchemaInterface
    {
        return self::$schema ??= new Schema(
            className: self::class,
            properties: [
                new SchemaProperty(name: 'this', type: 'object', required: false, parameterName: 'direct'),
                new SchemaProperty(name: 'computedUserset', type: 'object', className: ObjectRelation::class, required: false),
                new SchemaProperty(name: 'tupleToUserset', type: 'object', className: TupleToUsersetV1::class, required: false),
                new SchemaProperty(name: 'union', type: 'object', className: Usersets::class, required: false),
                new SchemaProperty(name: 'intersection', type: 'object', className: Usersets::class, required: false),
                new SchemaProperty(name: 'difference', type: 'object', className: DifferenceV1::class, required: false),
            ],
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getComputedUserset(): ?ObjectRelationInterface
    {
        return $this->computedUserset;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getDifference(): ?DifferenceV1Interface
    {
        return $this->difference;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getDirect(): ?object
    {
        return $this->direct;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getIntersection(): ?UsersetsInterface
    {
        return $this->intersection;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getTupleToUserset(): ?TupleToUsersetV1Interface
    {
        return $this->tupleToUserset;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getUnion(): ?UsersetsInterface
    {
        return $this->union;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function jsonSerialize(): array
    {
        $data = [];

        if (null !== $this->direct) {
            // 'this' should be an empty object in JSON
            $data['this'] = new stdClass;
        }

        if ($this->computedUserset instanceof ObjectRelationInterface) {
            $data['computedUserset'] = $this->computedUserset->jsonSerialize();
        }

        if ($this->tupleToUserset instanceof TupleToUsersetV1Interface) {
            $data['tupleToUserset'] = $this->tupleToUserset->jsonSerialize();
        }

        if ($this->union instanceof UsersetsInterface) {
            $data['union'] = $this->union->jsonSerialize();
        }

        if ($this->intersection instanceof UsersetsInterface) {
            $data['intersection'] = $this->intersection->jsonSerialize();
        }

        if ($this->difference instanceof DifferenceV1Interface) {
            $data['difference'] = $this->difference->jsonSerialize();
        }

        return $data;
    }
}
