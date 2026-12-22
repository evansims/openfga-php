<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models;

use OpenFGA\Models\{BatchTupleOperation, TupleKeyInterface};
use OpenFGA\Models\Collections\{TupleKeys, TupleKeysInterface};
use OpenFGA\Requests\WriteTuplesRequest;

use function array_map;
use function OpenFGA\tuple;
use function range;

/**
 * Build a numbered collection of tuples.
 *
 * @param string $prefix The prefix of each user (for example 'w' for user:w1, user:w2 and so on)
 * @param int    $count  The number of tuples, or 0 for null
 */
function numberedTuples(string $prefix, int $count): ?TupleKeysInterface
{
    return 0 === $count ? null : new TupleKeys(array_map(
        static fn (int $number): TupleKeyInterface => tuple("user:{$prefix}{$number}", 'viewer', 'document:roadmap'),
        range(1, $count),
    ));
}

/**
 * List the users of a collection of tuples, or null for no collection.
 *
 * @param  ?TupleKeysInterface $tuples
 * @return list<string>|null
 */
function usersOf(?TupleKeysInterface $tuples): ?array
{
    return null === $tuples ? null : array_map(
        static fn (TupleKeyInterface $tuple): string => $tuple->getUser(),
        $tuples->toArray(),
    );
}

$compositions = [
    'the last writes share a chunk with the first deletes' => [4, 5, 3, [
        [['user:w1', 'user:w2', 'user:w3'], null],
        [['user:w4'], ['user:d1', 'user:d2']],
        [null, ['user:d3', 'user:d4', 'user:d5']],
    ]],
    'the writes end exactly at a chunk boundary' => [4, 3, 2, [
        [['user:w1', 'user:w2'], null],
        [['user:w3', 'user:w4'], null],
        [null, ['user:d1', 'user:d2']],
        [null, ['user:d3']],
    ]],
    'one chunk holds every write and the first delete' => [1, 2, 2, [
        [['user:w1'], ['user:d1']],
        [null, ['user:d2']],
    ]],
    'only writes' => [3, 0, 2, [
        [['user:w1', 'user:w2'], null],
        [['user:w3'], null],
    ]],
    'only deletes' => [0, 3, 2, [
        [null, ['user:d1', 'user:d2']],
        [null, ['user:d3']],
    ]],
];

test('a write request is cut into chunks in order, writes first', function (int $writes, int $deletes, int $size, array $expected): void {
    $request = new WriteTuplesRequest('store-id', 'model-id', numberedTuples('w', $writes), numberedTuples('d', $deletes));

    expect(array_map(
        static fn (WriteTuplesRequest $chunk): array => [usersOf($chunk->getWrites()), usersOf($chunk->getDeletes())],
        $request->chunk($size),
    ))->toBe($expected);
})->with($compositions);

test('a batch operation is cut into the same chunks', function (int $writes, int $deletes, int $size, array $expected): void {
    $operation = new BatchTupleOperation(numberedTuples('w', $writes), numberedTuples('d', $deletes));

    expect(array_map(
        static fn (BatchTupleOperation $chunk): array => [usersOf($chunk->getWrites()), usersOf($chunk->getDeletes())],
        $operation->chunk($size),
    ))->toBe($expected);
})->with($compositions);
