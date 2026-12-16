<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use stdClass;

use function is_array;
use function is_string;

/**
 * Reads a tuple's condition from the array shape a model's `fromArray()` is given.
 *
 * Assertions and batch check items accept their tuples as arrays, such as the ones `jsonSerialize()` writes or
 * a decoded API response holds. Both read the `condition` of such a tuple here, so they accept the same shapes
 * and refuse the same values.
 *
 * @internal
 */
final class RelationshipConditionReader
{
    /**
     * Read a tuple's condition from an array-shaped tuple.
     *
     * Null means the tuple has no condition, and a condition object is kept as it is. An array with a string
     * `name`, the shape `jsonSerialize()` writes, becomes a `RelationshipCondition`, its optional `context` read
     * from an array or from the `stdClass` written for an empty or list context. Anything else, such as an array
     * without a name or with a context that is a string, cannot be read.
     *
     * @param  mixed                                     $value The tuple's condition, such as `['name' => 'in_region']`
     * @return false|RelationshipConditionInterface|null The condition, null if there is none, or false if the value
     *                                                   cannot be read as a condition
     */
    public static function from(mixed $value): RelationshipConditionInterface | false | null
    {
        if (null === $value || $value instanceof RelationshipConditionInterface) {
            return $value;
        }

        if (! is_array($value) || ! is_string($value['name'] ?? null)) {
            return false;
        }

        /** @var mixed $context */
        $context = $value['context'] ?? null;

        if ($context instanceof stdClass) {
            $context = (array) $context;
        }

        if (null !== $context && ! is_array($context)) {
            return false;
        }

        return new RelationshipCondition($value['name'], $context);
    }
}
