<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use stdClass;

use function array_is_list;

/**
 * Prepares a PHP array that the API expects as a JSON object.
 *
 * PHP decodes the JSON object `{}` to `[]` and `{"0":"a"}` to a list, and `json_encode()` writes both back
 * as JSON arrays, which the API refuses where it takes an object, such as a context or a condition's
 * parameters. Pass such a value through `from()` before encoding it, so it is always written as an object.
 *
 * @internal
 */
final class JsonObject
{
    /**
     * Return a value that `json_encode()` writes as a JSON object.
     *
     * A list, the empty array included, is returned as an object with the same keys and values, such
     * as `{}` for `[]`. Any other array is returned unchanged, because `json_encode()` already writes it
     * as an object.
     *
     * @param  array<array-key, mixed>          $value The array to send, for example `['region' => 'us']`
     * @return array<array-key, mixed>|stdClass The value, ready for `json_encode()`
     */
    public static function from(array $value): array | stdClass
    {
        return array_is_list($value) ? (object) $value : $value;
    }
}
