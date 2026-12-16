<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use Override;

/**
 * Represents the condition a relationship tuple is written with.
 *
 * A conditional relationship holds only while a condition of the authorization model evaluates to true.
 * The tuple names that condition and may store part of its context, such as the regions a grant allows,
 * which OpenFGA combines with the context of each check. Use it to write a conditional tuple: it is the
 * shape the API takes for a tuple's condition when you write the tuple, and returns when you read it.
 *
 * @see https://openfga.dev/docs/modeling/conditions OpenFGA Conditions Documentation
 * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write Writing relationship tuples
 */
interface RelationshipConditionInterface extends ModelInterface
{
    /**
     * Get the context stored with the relationship.
     *
     * These values are evaluated together with the context given at check time, so a tuple can carry
     * the values that belong to the grant itself, such as `['allowed' => ['us', 'ca']]`. A context read
     * from the server may have integer keys when the stored JSON object has only numeric keys.
     *
     * @return array<array-key, mixed>|null The stored context, or null if none was given
     */
    public function getContext(): ?array;

    /**
     * Get the name of the condition the relationship is written with.
     *
     * The name refers to a condition defined in the authorization model, such as `in_region`.
     *
     * @return string The name of a condition in the authorization model
     */
    public function getName(): string;

    /**
     * Serialize the condition for JSON encoding.
     *
     * The condition is written as its name and, when one is set, its context, which is always written
     * as a JSON object, `{}` included.
     *
     * @return array<string, mixed> The serialized condition, for example `['name' => 'in_region']`
     */
    #[Override]
    public function jsonSerialize(): array;
}
