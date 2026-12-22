<?php

declare(strict_types=1);

namespace OpenFGA\Models;

use InvalidArgumentException;
use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
use ReflectionException;

use function count;
use function iterator_to_array;
use function min;

/**
 * Split the writes and deletes of one operation into chunks the API accepts.
 *
 * WriteTuplesRequest and BatchTupleOperation both chunk through here, so they always
 * cut the same operation in the same places. It takes time in proportion to the number of tuples.
 *
 * @internal
 */
final class TupleChunks
{
    /**
     * Static helpers only; there is nothing to construct.
     */
    private function __construct()
    {
    }

    /**
     * Split tuples into chunks, in order, with every write before the first delete.
     *
     * Each chunk is full except perhaps the last, so the chunk that holds the last writes is
     * topped up with the first deletes.
     *
     * @param TupleKeysInterface|null $writes  The tuples to write, or null for none
     * @param TupleKeysInterface|null $deletes The tuples to delete, or null for none
     * @param int                     $size    The most tuples in one chunk (for example 100)
     *
     * @psalm-param positive-int $size
     *
     * @throws ClientThrowable          If a chunk's tuple collection fails validation
     * @throws InvalidArgumentException If message translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return list<array{TupleKeys|null, TupleKeys|null}> The writes and the deletes of each chunk, null where it
     *                                                     has none
     */
    public static function split(?TupleKeysInterface $writes, ?TupleKeysInterface $deletes, int $size): array
    {
        $writeList = $writes instanceof TupleKeysInterface ? iterator_to_array($writes, false) : [];
        $deleteList = $deletes instanceof TupleKeysInterface ? iterator_to_array($deletes, false) : [];
        $writeCount = count($writeList);
        $total = $writeCount + count($deleteList);
        $chunks = [];

        for ($start = 0; $start < $total; $start += $size) {
            $end = min($start + $size, $total);
            $chunkWrites = [];
            $chunkDeletes = [];

            for ($index = $start; $index < $end; ++$index) {
                if ($index < $writeCount) {
                    $chunkWrites[] = $writeList[$index];
                } else {
                    $chunkDeletes[] = $deleteList[$index - $writeCount];
                }
            }

            $chunks[] = [
                [] !== $chunkWrites ? new TupleKeys($chunkWrites) : null,
                [] !== $chunkDeletes ? new TupleKeys($chunkDeletes) : null,
            ];
        }

        return $chunks;
    }
}
