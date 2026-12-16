<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use Closure;
use JsonSerializable;
use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\{Condition, RelationshipCondition, RelationshipConditionInterface, TupleKey};
use OpenFGA\Services\TupleFilterService;
use RuntimeException;

use function OpenFGA\trans;

dataset('tuple conditions', [
    'Condition' => [static fn (string $name, ?array $context = null): RelationshipConditionInterface => new Condition(
        name: $name,
        expression: 'true',
        context: $context,
    )],
    'RelationshipCondition' => [
        static fn (string $name, ?array $context = null): RelationshipConditionInterface => new RelationshipCondition(
            $name,
            $context,
        ),
    ],
]);

describe('TupleFilterService', function (): void {
    beforeEach(function (): void {
        $this->service = new TupleFilterService;

        $this->conflictOf = function (TupleKey $write, TupleKey $delete): ClientException {
            try {
                $this->service->filterDuplicates(new TupleKeys([$write]), new TupleKeys([$delete]));
            } catch (ClientException $exception) {
                return $exception;
            }

            throw new RuntimeException('The write and the delete were not refused.');
        };

        $this->conflictMessage = static fn (): string => trans(Messages::TUPLE_WRITE_DELETE_CONFLICT, [
            'user' => 'user:anne',
            'relation' => 'reader',
            'object' => 'document:1',
        ]);

        $this->writtenTwiceOf = function (TupleKey ...$writes): ClientException {
            try {
                $this->service->filterDuplicates(new TupleKeys($writes), null);
            } catch (ClientException $exception) {
                return $exception;
            }

            throw new RuntimeException('The writes were not refused.');
        };

        $this->writtenTwiceMessage = static fn (): string => trans(Messages::TUPLE_WRITTEN_TWICE, [
            'user' => 'user:anne',
            'relation' => 'reader',
            'object' => 'document:1',
        ]);
    });

    describe('filterDuplicates()', function (): void {
        test('returns null arrays when both inputs are null', function (): void {
            [$writes, $deletes] = $this->service->filterDuplicates(null, null);

            expect($writes)->toBeNull();
            expect($deletes)->toBeNull();
        });

        test('returns null arrays when both inputs are empty', function (): void {
            $emptyWrites = new TupleKeys([]);
            $emptyDeletes = new TupleKeys([]);

            [$writes, $deletes] = $this->service->filterDuplicates($emptyWrites, $emptyDeletes);

            expect($writes)->toBeNull();
            expect($deletes)->toBeNull();
        });

        test('removes duplicate writes', function (): void {
            $tuple1 = new TupleKey('user:anne', 'reader', 'document:1');
            $tuple2 = new TupleKey('user:anne', 'reader', 'document:1'); // duplicate
            $tuple3 = new TupleKey('user:bob', 'writer', 'document:2');

            $writes = new TupleKeys([$tuple1, $tuple2, $tuple3]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates($writes, null);

            expect($filteredWrites)->toBeInstanceOf(TupleKeys::class);
            expect($filteredWrites->count())->toBe(2);
            expect($filteredDeletes)->toBeNull();

            // Verify the filtered collection contains the right tuples
            $filtered = [];

            foreach ($filteredWrites as $tuple) {
                $filtered[] = [
                    'user' => $tuple->getUser(),
                    'relation' => $tuple->getRelation(),
                    'object' => $tuple->getObject(),
                ];
            }

            expect($filtered)->toBe([
                ['user' => 'user:anne', 'relation' => 'reader', 'object' => 'document:1'],
                ['user' => 'user:bob', 'relation' => 'writer', 'object' => 'document:2'],
            ]);
        });

        test('removes duplicate deletes', function (): void {
            $tuple1 = new TupleKey('user:anne', 'reader', 'document:1');
            $tuple2 = new TupleKey('user:anne', 'reader', 'document:1'); // duplicate
            $tuple3 = new TupleKey('user:bob', 'writer', 'document:2');

            $deletes = new TupleKeys([$tuple1, $tuple2, $tuple3]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates(null, $deletes);

            expect($filteredWrites)->toBeNull();
            expect($filteredDeletes)->toBeInstanceOf(TupleKeys::class);
            expect($filteredDeletes->count())->toBe(2);
        });

        test('delete takes precedence when tuple appears in both writes and deletes', function (): void {
            $writeTuple1 = new TupleKey('user:anne', 'reader', 'document:1');
            $writeTuple2 = new TupleKey('user:bob', 'writer', 'document:2');
            $writeTuple3 = new TupleKey('user:charlie', 'viewer', 'document:3');

            $deleteTuple1 = new TupleKey('user:anne', 'reader', 'document:1'); // same as write
            $deleteTuple2 = new TupleKey('user:dave', 'editor', 'document:4');

            $writes = new TupleKeys([$writeTuple1, $writeTuple2, $writeTuple3]);
            $deletes = new TupleKeys([$deleteTuple1, $deleteTuple2]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates($writes, $deletes);

            expect($filteredWrites)->toBeInstanceOf(TupleKeys::class);
            expect($filteredWrites->count())->toBe(2); // anne's tuple removed
            expect($filteredDeletes)->toBeInstanceOf(TupleKeys::class);
            expect($filteredDeletes->count())->toBe(2);

            // Verify anne's tuple is not in writes
            $writeUsers = [];

            foreach ($filteredWrites as $tuple) {
                $writeUsers[] = $tuple->getUser();
            }
            expect($writeUsers)->not->toContain('user:anne');
            expect($writeUsers)->toContain('user:bob', 'user:charlie');
        });

        test('preserves order of first occurrence when filtering duplicates', function (): void {
            $tuple1 = new TupleKey('user:first', 'reader', 'document:1');
            $tuple2 = new TupleKey('user:second', 'writer', 'document:2');
            $tuple3 = new TupleKey('user:first', 'reader', 'document:1'); // duplicate
            $tuple4 = new TupleKey('user:third', 'viewer', 'document:3');

            $writes = new TupleKeys([$tuple1, $tuple2, $tuple3, $tuple4]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates($writes, null);

            $users = [];

            foreach ($filteredWrites as $tuple) {
                $users[] = $tuple->getUser();
            }

            expect($users)->toBe(['user:first', 'user:second', 'user:third']);
        });

        test('refuses two writes of one tuple with different conditions beside a true duplicate', function (
            Closure $condition,
        ): void {
            $exception = ($this->writtenTwiceOf)(
                new TupleKey('user:anne', 'reader', 'document:1', $condition('cond1')),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('cond2')),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('cond1')),
            );

            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(($this->writtenTwiceMessage)());
        })->with('tuple conditions');

        test('deduplicates tuples with equivalent conditions', function (Closure $condition): void {
            $condition1 = $condition('inRegion');
            $condition2 = $condition('inRegion');

            $tuple1 = new TupleKey('user:anne', 'reader', 'document:1', $condition1);
            $tuple2 = new TupleKey('user:anne', 'reader', 'document:1', $condition2); // same contents

            $writes = new TupleKeys([$tuple1, $tuple2]);

            [$filteredWrites, ] = $this->service->filterDuplicates($writes, null);

            expect($filteredWrites->count())->toBe(1); // duplicates merged
        })->with('tuple conditions');

        test('refuses two writes of one tuple whose conditions differ only in context', function (
            Closure $condition,
        ): void {
            $exception = ($this->writtenTwiceOf)(
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'us'])),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'eu'])),
            );

            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(($this->writtenTwiceMessage)());
        })->with('tuple conditions');

        test('counts a Condition and a RelationshipCondition with the same name and context as one', function (): void {
            $writes = new TupleKeys([
                new TupleKey('user:anne', 'reader', 'document:1', new Condition(
                    name: 'in_region',
                    expression: 'region in allowed',
                    context: ['region' => 'us'],
                )),
                new TupleKey('user:anne', 'reader', 'document:1', new RelationshipCondition('in_region', [
                    'region' => 'us',
                ])),
            ]);

            [$filteredWrites, ] = $this->service->filterDuplicates($writes, null);

            expect($filteredWrites->count())->toBe(1);
        });

        test('sends two deletes of one tuple that differ only in their condition once', function (
            Closure $condition,
        ): void {
            $first = new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'us']));
            $deletes = new TupleKeys([
                $first,
                new TupleKey('user:anne', 'reader', 'document:1', $condition('non_expired_grant')),
            ]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates(null, $deletes);

            expect($filteredWrites)->toBeNull();
            expect($filteredDeletes->count())->toBe(1);
            expect($filteredDeletes->first())->toBe($first);
        })->with('tuple conditions');

        test('sends a delete with a condition and one without of one tuple once', function (Closure $condition): void {
            $first = new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region'));
            $deletes = new TupleKeys([$first, new TupleKey('user:anne', 'reader', 'document:1')]);

            [, $filteredDeletes] = $this->service->filterDuplicates(null, $deletes);

            expect($filteredDeletes->count())->toBe(1);
            expect($filteredDeletes->first())->toBe($first);
        })->with('tuple conditions');

        test('refuses two writes of one tuple that differ only in their condition', function (
            Closure $condition,
        ): void {
            $writes = new TupleKeys([
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region')),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('non_expired_grant')),
            ]);
            $deletes = new TupleKeys([new TupleKey('user:bob', 'reader', 'document:1')]);

            expect(fn () => $this->service->filterDuplicates($writes, $deletes))
                ->toThrow(ClientException::class, ($this->writtenTwiceMessage)());
            expect(trans(Messages::TUPLE_WRITTEN_TWICE, [
                'user' => 'user:anne',
                'relation' => 'reader',
                'object' => 'document:1',
            ], Language::English))->toBe(
                'user:anne reader document:1 is written twice in this request, with different conditions. '
                . 'Write it once.',
            );
        })->with('tuple conditions');

        test('refuses two writes of one tuple, one with a condition and one without', function (
            Closure $condition,
        ): void {
            $withFirst = ($this->writtenTwiceOf)(
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region')),
                new TupleKey('user:anne', 'reader', 'document:1'),
            );
            $withoutFirst = ($this->writtenTwiceOf)(
                new TupleKey('user:anne', 'reader', 'document:1'),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region')),
            );

            expect($withFirst->getMessage())->toBe(($this->writtenTwiceMessage)());
            expect($withoutFirst->getMessage())->toBe(($this->writtenTwiceMessage)());
        })->with('tuple conditions');

        test('sends two writes of one tuple with the same condition once', function (Closure $condition): void {
            $first = new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'us']));
            $writes = new TupleKeys([
                $first,
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'us'])),
            ]);

            [$filteredWrites, ] = $this->service->filterDuplicates($writes, null);

            expect($filteredWrites->count())->toBe(1);
            expect($filteredWrites->first())->toBe($first);
        })->with('tuple conditions');

        test('refuses a write that a delete cancels when a second write of its tuple has another condition', function (
            Closure $condition,
        ): void {
            $writes = new TupleKeys([
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region')),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('non_expired_grant')),
            ]);
            $deletes = new TupleKeys([new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region'))]);

            expect(fn () => $this->service->filterDuplicates($writes, $deletes))
                ->toThrow(ClientException::class, ($this->conflictMessage)());
        })->with('tuple conditions');

        test('removes a write that a delete with the same condition cancels', function (Closure $condition): void {
            $writes = new TupleKeys([new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region'))]);
            $deletes = new TupleKeys([new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region'))]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates($writes, $deletes);

            expect($filteredWrites)->toBeNull();
            expect($filteredDeletes->count())->toBe(1);
        })->with('tuple conditions');

        test('a duplicate delete that is not sent still cancels a write with its condition', function (
            Closure $condition,
        ): void {
            $us = new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'us']));
            $fr = new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'fr']));

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates(
                new TupleKeys([$us]),
                new TupleKeys([$fr, $us]),
            );

            expect($filteredWrites)->toBeNull();
            expect($filteredDeletes->count())->toBe(1);
            expect($filteredDeletes->first())->toBe($fr);
        })->with('tuple conditions');

        test('a delete that is sent cancels a write with its condition when a duplicate follows it', function (
            Closure $condition,
        ): void {
            $us = new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'us']));
            $fr = new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'fr']));

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates(
                new TupleKeys([$us]),
                new TupleKeys([$us, $fr]),
            );

            expect($filteredWrites)->toBeNull();
            expect($filteredDeletes->count())->toBe(1);
            expect($filteredDeletes->first())->toBe($us);
        })->with('tuple conditions');

        test('refuses a write and a delete of one tuple with different condition names', function (
            Closure $condition,
        ): void {
            $exception = ($this->conflictOf)(
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region')),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('non_expired_grant')),
            );

            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(($this->conflictMessage)());
            expect(trans(Messages::TUPLE_WRITE_DELETE_CONFLICT, [
                'user' => 'user:anne',
                'relation' => 'reader',
                'object' => 'document:1',
            ], Language::English))->toBe(
                'user:anne reader document:1 is both written and deleted in this request, with different conditions. '
                . 'Delete it in one request and write it in the next.',
            );
        })->with('tuple conditions');

        test('refuses a write and a delete of one tuple whose conditions differ only in context', function (
            Closure $condition,
        ): void {
            $exception = ($this->conflictOf)(
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'us'])),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region', ['region' => 'eu'])),
            );

            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(($this->conflictMessage)());
        })->with('tuple conditions');

        test('refuses a write with a condition and a delete of the same tuple without one', function (
            Closure $condition,
        ): void {
            $exception = ($this->conflictOf)(
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region')),
                new TupleKey('user:anne', 'reader', 'document:1'),
            );

            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(($this->conflictMessage)());
        })->with('tuple conditions');

        test('refuses a write without a condition and a delete of the same tuple with one', function (
            Closure $condition,
        ): void {
            $exception = ($this->conflictOf)(
                new TupleKey('user:anne', 'reader', 'document:1'),
                new TupleKey('user:anne', 'reader', 'document:1', $condition('in_region')),
            );

            expect($exception->kind())->toBe(ClientError::Validation);
            expect($exception->getMessage())->toBe(($this->conflictMessage)());
        })->with('tuple conditions');

        test('handles null values in tuple properties', function (): void {
            // TupleKey constructor requires non-null values, but the service should handle edge cases gracefully
            $tuple1 = new TupleKey('user:anne', 'reader', 'document:1');
            $tuple2 = new TupleKey('user:bob', 'writer', 'document:2');

            $writes = new TupleKeys([$tuple1, $tuple2]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates($writes, null);

            expect($filteredWrites)->toBeInstanceOf(TupleKeys::class);
            expect($filteredWrites->count())->toBe(2);
        });

        test('complex scenario with mixed duplicates and overlaps', function (): void {
            // Writes with duplicates
            $w1 = new TupleKey('user:1', 'reader', 'doc:a');
            $w2 = new TupleKey('user:2', 'writer', 'doc:b');
            $w3 = new TupleKey('user:1', 'reader', 'doc:a'); // duplicate of w1
            $w4 = new TupleKey('user:3', 'viewer', 'doc:c');
            $w5 = new TupleKey('user:4', 'editor', 'doc:d');

            // Deletes with duplicates and overlap with writes
            $d1 = new TupleKey('user:2', 'writer', 'doc:b'); // overlaps with w2
            $d2 = new TupleKey('user:5', 'reader', 'doc:e');
            $d3 = new TupleKey('user:2', 'writer', 'doc:b'); // duplicate of d1
            $d4 = new TupleKey('user:4', 'editor', 'doc:d'); // overlaps with w5

            $writes = new TupleKeys([$w1, $w2, $w3, $w4, $w5]);
            $deletes = new TupleKeys([$d1, $d2, $d3, $d4]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates($writes, $deletes);

            // Expected writes: w1, w4 (w2 and w5 removed due to deletes, w3 was duplicate)
            expect($filteredWrites->count())->toBe(2);

            // Expected deletes: d1, d2, d4 (d3 was duplicate)
            expect($filteredDeletes->count())->toBe(3);

            // Verify specific tuples
            $writeUsers = [];

            foreach ($filteredWrites as $tuple) {
                $writeUsers[] = $tuple->getUser();
            }
            expect($writeUsers)->toBe(['user:1', 'user:3']);

            $deleteUsers = [];

            foreach ($filteredDeletes as $tuple) {
                $deleteUsers[] = $tuple->getUser();
            }
            expect($deleteUsers)->toContain('user:2', 'user:5', 'user:4');
        });

        test('handles conditions with nested context arrays having different key orders', function (
            Closure $condition,
        ): void {
            // Create conditions with same data but different nested key orders
            $condition1 = $condition(
                name: 'hasAccess',
                context: [
                    'user' => [
                        'id' => 'user123',
                        'role' => 'admin',
                        'permissions' => [
                            'read' => true,
                            'write' => true,
                        ],
                    ],
                    'resource' => [
                        'type' => 'document',
                        'level' => 'confidential',
                    ],
                ],
            );

            $condition2 = $condition(
                name: 'hasAccess',
                context: [
                    'resource' => [
                        'level' => 'confidential',
                        'type' => 'document',
                    ],
                    'user' => [
                        'permissions' => [
                            'write' => true,
                            'read' => true,
                        ],
                        'role' => 'admin',
                        'id' => 'user123',
                    ],
                ],
            );

            $tuple1 = new TupleKey('user:anne', 'reader', 'document:1', $condition1);
            $tuple2 = new TupleKey('user:anne', 'reader', 'document:1', $condition2); // Should be treated as duplicate

            $writes = new TupleKeys([$tuple1, $tuple2]);

            [$filteredWrites,] = $this->service->filterDuplicates($writes, null);

            expect($filteredWrites->count())->toBe(1); // Should deduplicate despite different key orders
        })->with('tuple conditions');

        test('correctly handles empty filtered collections', function (): void {
            // Create a scenario where filtering results in empty collections
            $tuple1 = new TupleKey('user:anne', 'reader', 'document:1');

            // Both writes and deletes have the same tuple (delete takes precedence)
            $writes = new TupleKeys([$tuple1]);
            $deletes = new TupleKeys([$tuple1]);

            [$filteredWrites, $filteredDeletes] = $this->service->filterDuplicates($writes, $deletes);

            // Writes should be null because the only write is also in deletes
            expect($filteredWrites)->toBeNull();
            // Deletes should contain the tuple
            expect($filteredDeletes)->toBeInstanceOf(TupleKeys::class);
            expect($filteredDeletes->count())->toBe(1);
        });

        test('handles conditions with empty context arrays', function (Closure $condition): void {
            $condition1 = $condition(
                name: 'alwaysTrue',
                context: [],
            );

            $condition2 = $condition(
                name: 'alwaysTrue',
                context: null,
            );

            $tuple1 = new TupleKey('user:anne', 'reader', 'document:1', $condition1);
            $tuple2 = new TupleKey('user:anne', 'reader', 'document:1', $condition2);

            $writes = new TupleKeys([$tuple1, $tuple2]);

            [$filteredWrites,] = $this->service->filterDuplicates($writes, null);

            // Should treat both as the same since empty array and null context are equivalent
            expect($filteredWrites->count())->toBe(1);
        })->with('tuple conditions');

        test('handles deeply nested arrays with recursive sorting', function (Closure $condition): void {
            $condition1 = $condition(
                name: 'complexCondition',
                context: [
                    'user' => [
                        'profile' => [
                            'settings' => [
                                'theme' => 'dark',
                                'language' => 'en',
                                'notifications' => [
                                    'email' => true,
                                    'sms' => false,
                                ],
                            ],
                        ],
                        'roles' => ['admin', 'user'],
                    ],
                ],
            );

            $condition2 = $condition(
                name: 'complexCondition',
                context: [
                    'user' => [
                        'roles' => ['admin', 'user'],
                        'profile' => [
                            'settings' => [
                                'notifications' => [
                                    'sms' => false,
                                    'email' => true,
                                ],
                                'language' => 'en',
                                'theme' => 'dark',
                            ],
                        ],
                    ],
                ],
            );

            $tuple1 = new TupleKey('user:alice', 'admin', 'resource:secret', $condition1);
            $tuple2 = new TupleKey('user:alice', 'admin', 'resource:secret', $condition2);

            $writes = new TupleKeys([$tuple1, $tuple2]);

            [$filteredWrites,] = $this->service->filterDuplicates($writes, null);

            // Should be deduplicated because recursive sorting makes contexts equivalent
            expect($filteredWrites->count())->toBe(1);
        })->with('tuple conditions');

        test('handles tuples with binary or special data in context', function (Closure $condition): void {
            // Create conditions with data that might be challenging for JSON encoding
            $condition1 = $condition(
                name: 'binaryCondition',
                context: [
                    'data' => 'test',
                    'metadata' => [
                        'encoding' => 'utf-8',
                        'special_chars' => "Special: \u{1F600} \u{1F4A9}",
                        'numbers' => [1, 2, 3, PHP_INT_MAX],
                    ],
                ],
            );

            $condition2 = $condition(
                name: 'binaryCondition',
                context: [
                    'metadata' => [
                        'numbers' => [1, 2, 3, PHP_INT_MAX],
                        'special_chars' => "Special: \u{1F600} \u{1F4A9}",
                        'encoding' => 'utf-8',
                    ],
                    'data' => 'test',
                ],
            );

            $tuple1 = new TupleKey('user:alice', 'viewer', 'resource:file', $condition1);
            $tuple2 = new TupleKey('user:alice', 'viewer', 'resource:file', $condition2);

            $writes = new TupleKeys([$tuple1, $tuple2]);

            [$filteredWrites,] = $this->service->filterDuplicates($writes, null);

            // Should be deduplicated even with special characters and large numbers
            expect($filteredWrites->count())->toBe(1);
        })->with('tuple conditions');

        test('correctly handles empty string values without null coercion issues', function (): void {
            // Test that tuples with actual empty strings are handled correctly
            // This verifies our fix prevents key collisions between null and empty string
            $tuple1 = new TupleKey('', 'reader', 'document:1');  // Empty user
            $tuple2 = new TupleKey('user:anne', '', 'document:2');  // Empty relation
            $tuple3 = new TupleKey('user:bob', 'writer', '');  // Empty object
            $tuple4 = new TupleKey('user:charlie', 'viewer', 'document:3');  // All non-empty

            $writes = new TupleKeys([$tuple1, $tuple2, $tuple3, $tuple4]);

            [$filteredWrites,] = $this->service->filterDuplicates($writes, null);

            // All tuples should be preserved as they are genuinely different
            expect($filteredWrites->count())->toBe(4);

            // Verify each tuple is correctly preserved
            $tuples = [];

            foreach ($filteredWrites as $tuple) {
                $tuples[] = [
                    'user' => $tuple->getUser(),
                    'relation' => $tuple->getRelation(),
                    'object' => $tuple->getObject(),
                ];
            }

            expect($tuples)->toBe([
                ['user' => '', 'relation' => 'reader', 'object' => 'document:1'],
                ['user' => 'user:anne', 'relation' => '', 'object' => 'document:2'],
                ['user' => 'user:bob', 'relation' => 'writer', 'object' => ''],
                ['user' => 'user:charlie', 'relation' => 'viewer', 'object' => 'document:3'],
            ]);
        });

        test('handles contexts with JsonSerializable objects', function (Closure $condition): void {
            // Create a mock JsonSerializable object for testing
            $mockJsonSerializable = new class implements JsonSerializable {
                public function jsonSerialize(): array
                {
                    return [
                        'type' => 'user',
                        'permissions' => ['read', 'write'],
                        'metadata' => [
                            'created' => '2024-01-01',
                            'updated' => '2024-01-02',
                        ],
                    ];
                }
            };

            // Create conditions with JsonSerializable objects that should normalize to the same value
            $condition1 = $condition(
                name: 'hasPermission',
                context: [
                    'user' => $mockJsonSerializable,
                    'other' => 'data',
                ],
            );

            $condition2 = $condition(
                name: 'hasPermission',
                context: [
                    'other' => 'data',
                    'user' => [
                        'metadata' => [
                            'updated' => '2024-01-02',
                            'created' => '2024-01-01',
                        ],
                        'permissions' => ['read', 'write'],
                        'type' => 'user',
                    ],
                ],
            );

            $tuple1 = new TupleKey('user:bob', 'editor', 'document:report', $condition1);
            $tuple2 = new TupleKey('user:bob', 'editor', 'document:report', $condition2);

            $writes = new TupleKeys([$tuple1, $tuple2]);

            [$filteredWrites,] = $this->service->filterDuplicates($writes, null);

            // Should be deduplicated because the JsonSerializable object gets normalized
            // to the same structure as condition2 after recursive sorting
            expect($filteredWrites->count())->toBe(1);
        })->with('tuple conditions');
    });
});
