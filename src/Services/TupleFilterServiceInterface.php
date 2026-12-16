<?php

declare(strict_types=1);

namespace OpenFGA\Services;

use OpenFGA\Models\Collections\TupleKeysInterface;

/**
 * Service for filtering and deduplicating tuple operations.
 *
 * Use it before sending a write request so that the request holds no tuple twice and no write
 * that one of its deletes undoes. Writes and deletes are compared on what the API sends for each:
 * - Writes are deduplicated on user, relation, object and condition (name and context)
 * - Deletes are deduplicated on user, relation and object, since a delete sends no condition
 * - A write is dropped when a delete has the same user, relation, object and condition
 * - Order is preserved based on first occurrence
 *
 * @see https://openfga.dev/docs/api#/Relationship%20Tuples/Write
 */
interface TupleFilterServiceInterface
{
    /**
     * Filter duplicate tuples from writes and deletes collections.
     *
     * Two writes with the same user, relation, object and condition become one, while two writes
     * of one tuple with different conditions both stay and reach the server. Two deletes with the
     * same user, relation and object become one, the first kept, whatever their conditions. A
     * write is removed when a delete has the same user, relation, object and condition, so the
     * final state is deletion; a write and a delete of one tuple with different conditions both
     * stay. Empty results are returned as null.
     *
     * @param  TupleKeysInterface|null                                       $writes  The writes, such as user:anne
     * @param  TupleKeysInterface|null                                       $deletes The deletes, such as user:bob
     * @return array{0: TupleKeysInterface|null, 1: TupleKeysInterface|null} Filtered writes and deletes, null if empty
     */
    public function filterDuplicates(?TupleKeysInterface $writes, ?TupleKeysInterface $deletes): array;
}
