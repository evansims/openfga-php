<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models\Collections;

use OpenFGA\Exceptions\{ClientException, SerializationException};
use OpenFGA\Messages;
use OpenFGA\Models\TupleKey;
use OpenFGA\Schemas\CollectionSchemaInterface;
use OpenFGA\Tests\Support\Collections\{InvalidIndexedCollection, InvalidTypeIndexedCollection, TestIndexedCollection};
use stdClass;

use function count;

describe('IndexedCollection', function (): void {
    test('throws TypeError when $itemType is not defined', function (): void {
        new InvalidIndexedCollection;
    })->throws(
        ClientException::class,
        trans(
            Messages::COLLECTION_UNDEFINED_ITEM_TYPE,
            ['class' => 'OpenFGA\Tests\Support\Collections\InvalidIndexedCollection'],
        ),
    );

    test('throws TypeError when $itemType does not implement ModelInterface', function (): void {
        new InvalidTypeIndexedCollection;
    })->throws(
        ClientException::class,
        trans(
            Messages::COLLECTION_INVALID_ITEM_TYPE_INTERFACE,
            ['interface' => 'OpenFGA\Models\ModelInterface', 'given' => 'stdClass'],
        ),
    );

    test('constructs with valid $itemType', function (): void {
        $collection = new TestIndexedCollection;

        expect($collection->count())->toBe(0);
        expect($collection->isEmpty())->toBe(true);
    });

    test('every() returns true for empty collection', function (): void {
        $collection = new TestIndexedCollection;

        $result = $collection->every(fn () => false);

        expect($result)->toBe(true);
    });

    test('every() returns true when all items match callback', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'viewer', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1, $tuple2);

        $result = $collection->every(fn (TupleKey $tuple) => 'viewer' === $tuple->getRelation());

        expect($result)->toBe(true);
    });

    test('every() returns false when any item does not match callback', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1, $tuple2);

        $result = $collection->every(fn (TupleKey $tuple) => 'viewer' === $tuple->getRelation());

        expect($result)->toBe(false);
    });

    test('filter() returns empty collection when no items match', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1, $tuple2);

        $filtered = $collection->filter(fn (TupleKey $tuple) => 'admin' === $tuple->getRelation());

        expect($filtered)->toBeInstanceOf(TestIndexedCollection::class);
        expect($filtered->count())->toBe(0);
        expect($filtered->isEmpty())->toBe(true);
    });

    test('filter() returns matching items', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');
        $tuple3 = new TupleKey(user: 'user:charlie', relation: 'viewer', object: 'document:3');

        $collection = new TestIndexedCollection($tuple1, $tuple2, $tuple3);

        $filtered = $collection->filter(fn (TupleKey $tuple) => 'viewer' === $tuple->getRelation());

        expect($filtered->count())->toBe(2);
        expect($filtered->toArray())->toBe([$tuple1, $tuple3]);
    });

    test('first() with callback returns first matching item', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');
        $tuple3 = new TupleKey(user: 'user:charlie', relation: 'viewer', object: 'document:3');

        $collection = new TestIndexedCollection($tuple1, $tuple2, $tuple3);

        $result = $collection->first(fn (TupleKey $tuple) => 'viewer' === $tuple->getRelation());

        expect($result)->toBe($tuple1);
    });

    test('first() with callback returns null when no items match', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1, $tuple2);

        $result = $collection->first(fn (TupleKey $tuple) => 'admin' === $tuple->getRelation());

        expect($result)->toBeNull();
    });

    test('key() throws OutOfBoundsException when position is invalid', function (): void {
        $collection = new TestIndexedCollection;

        $collection->key();
    })->throws(ClientException::class, trans(Messages::COLLECTION_INVALID_POSITION));

    test('offsetSet() throws InvalidArgumentException with wrong type', function (): void {
        $collection = new TestIndexedCollection;
        $wrongType = new stdClass;

        $collection->offsetSet(0, $wrongType);
    })->throws(
        ClientException::class,
        trans(
            Messages::COLLECTION_INVALID_ITEM_INSTANCE,
            ['expected' => 'OpenFGA\Models\TupleKey', 'given' => 'stdClass'],
        ),
    );

    test('offsetSet() with null offset appends item', function (): void {
        $collection = new TestIndexedCollection;
        $tuple = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');

        $collection->offsetSet(null, $tuple);

        expect($collection->count())->toBe(1);
        expect($collection->get(0))->toBe($tuple);
    });

    test('offsetSet() with specific offset sets item at position', function (): void {
        $collection = new TestIndexedCollection;
        $tuple = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');

        $collection->offsetSet(5, $tuple);

        expect($collection->count())->toBe(1);
        expect($collection->offsetGet(5))->toBe($tuple);
        expect($collection->offsetExists(5))->toBe(true);
    });

    test('offsetUnset() removes item and reorders numeric indexes', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');
        $tuple3 = new TupleKey(user: 'user:charlie', relation: 'viewer', object: 'document:3');

        $collection = new TestIndexedCollection($tuple1, $tuple2, $tuple3);

        expect($collection->count())->toBe(3);
        expect($collection->get(1))->toBe($tuple2);

        $collection->offsetUnset(1);

        expect($collection->count())->toBe(2);
        expect($collection->get(0))->toBe($tuple1);
        expect($collection->get(1))->toBe($tuple3);
        expect($collection->offsetExists(2))->toBe(false);
    });

    test('offsetUnset() with non-numeric key does not reorder', function (): void {
        $collection = new TestIndexedCollection;
        $tuple = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');

        $collection->offsetSet('key', $tuple);
        expect($collection->offsetExists('key'))->toBe(true);

        $collection->offsetUnset('key');
        expect($collection->offsetExists('key'))->toBe(false);
    });

    test('reduce() applies callback to accumulate value', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');
        $tuple3 = new TupleKey(user: 'user:charlie', relation: 'viewer', object: 'document:3');

        $collection = new TestIndexedCollection($tuple1, $tuple2, $tuple3);

        $result = $collection->reduce([], fn (array $acc, TupleKey $tuple) => [
            ...$acc,
            $tuple->getUser(),
        ]);

        expect($result)->toBe(['user:anne', 'user:bob', 'user:charlie']);
    });

    test('reduce() returns initial value for empty collection', function (): void {
        $collection = new TestIndexedCollection;

        $result = $collection->reduce('initial', fn (string $acc, TupleKey $tuple) => $acc . $tuple->getUser());

        expect($result)->toBe('initial');
    });

    test('some() returns false for empty collection', function (): void {
        $collection = new TestIndexedCollection;

        $result = $collection->some(fn () => true);

        expect($result)->toBe(false);
    });

    test('some() returns true when any item matches callback', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1, $tuple2);

        $result = $collection->some(fn (TupleKey $tuple) => 'editor' === $tuple->getRelation());

        expect($result)->toBe(true);
    });

    test('some() returns false when no items match callback', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1, $tuple2);

        $result = $collection->some(fn (TupleKey $tuple) => 'admin' === $tuple->getRelation());

        expect($result)->toBe(false);
    });

    test('withItems() creates new collection with additional items', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1);
        $newCollection = $collection->withItems($tuple2);

        expect($collection->count())->toBe(1); // Original unchanged
        expect($newCollection->count())->toBe(2); // New collection has both
        expect($newCollection)->not->toBe($collection); // Different instance
        expect($newCollection->toArray())->toBe([$tuple1, $tuple2]);
    });

    test('schema() throws exception when $itemType is not defined', function (): void {
        InvalidIndexedCollection::schema();
    })->throws(SerializationException::class);

    test('schema() throws exception when $itemType is invalid', function (): void {
        InvalidTypeIndexedCollection::schema();
    })->throws(SerializationException::class);

    test('schema() returns valid schema for concrete collection', function (): void {
        $schema = TestIndexedCollection::schema();

        expect($schema)->toBeInstanceOf(CollectionSchemaInterface::class);
    });

    test('schema() caches schema instances', function (): void {
        $schema1 = TestIndexedCollection::schema();
        $schema2 = TestIndexedCollection::schema();

        expect($schema1)->toBe($schema2); // Same instance
    });

    test('normalizeItems() handles mixed iterable and single items', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');
        $tuple3 = new TupleKey(user: 'user:charlie', relation: 'viewer', object: 'document:3');

        // Mix single items and arrays
        $collection = new TestIndexedCollection($tuple1, [$tuple2, $tuple3]);

        expect($collection->count())->toBe(3);
        expect($collection->toArray())->toBe([$tuple1, $tuple2, $tuple3]);
    });

    test('iterator position management works correctly', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1, $tuple2);

        // Test iterator methods
        expect($collection->valid())->toBe(true);
        expect($collection->current())->toBe($tuple1);
        expect($collection->key())->toBe(0);

        $collection->next();
        expect($collection->valid())->toBe(true);
        expect($collection->current())->toBe($tuple2);
        expect($collection->key())->toBe(1);

        $collection->next();
        expect($collection->valid())->toBe(false);

        $collection->rewind();
        expect($collection->valid())->toBe(true);
        expect($collection->current())->toBe($tuple1);
        expect($collection->key())->toBe(0);
    });

    test('collection works with foreach iteration', function (): void {
        $tuple1 = new TupleKey(user: 'user:anne', relation: 'viewer', object: 'document:1');
        $tuple2 = new TupleKey(user: 'user:bob', relation: 'editor', object: 'document:2');

        $collection = new TestIndexedCollection($tuple1, $tuple2);

        $iterated = [];

        foreach ($collection as $key => $value) {
            $iterated[$key] = $value;
        }

        expect($iterated)->toBe([0 => $tuple1, 1 => $tuple2]);
    });

    describe('iteration', function (): void {
        beforeEach(function (): void {
            $this->named = static fn (string $name): TupleKey => new TupleKey("user:{$name}", 'viewer', 'document:1');
            $this->collection = new TestIndexedCollection(
                ($this->named)('a'),
                ($this->named)('b'),
                ($this->named)('c'),
            );

            $this->visit = static function (TestIndexedCollection $collection, ?callable $onFirst = null): array {
                $visited = [];

                foreach ($collection as $key => $item) {
                    $visited[] = "{$key}={$item->getUser()}";

                    if (1 === count($visited) && null !== $onFirst) {
                        $onFirst($collection);
                    }
                }

                return $visited;
            };
        });

        test('a change made while iterating is seen by the steps that follow', function (
            callable $change,
            array $expected,
        ): void {
            $visited = ($this->visit)(
                $this->collection,
                fn (TestIndexedCollection $collection) => $change($collection, $this->named),
            );

            expect($visited)->toBe($expected);
        })->with([
            'add()' => [
                static fn ($items, $named) => $items->add($named('d')),
                ['0=user:a', '1=user:b', '2=user:c', '3=user:d'],
            ],
            'appending with []' => [
                static function ($items, $named): void {
                    $items[] = $named('d');
                },
                ['0=user:a', '1=user:b', '2=user:c', '3=user:d'],
            ],
            'setting a new index' => [
                static function ($items, $named): void {
                    $items[7] = $named('d');
                },
                ['0=user:a', '1=user:b', '2=user:c', '7=user:d'],
            ],
            'replacing an item' => [
                static function ($items, $named): void {
                    $items[1] = $named('d');
                },
                ['0=user:a', '1=user:d', '2=user:c'],
            ],
            'unsetting an index, which reindexes and restarts the position' => [
                static function ($items): void {
                    unset($items[0]);
                },
                ['0=user:a', '1=user:c'],
            ],
            'unsetting an index given as a string, which leaves a gap' => [
                static function ($items): void {
                    unset($items['1']);
                },
                ['0=user:a', '2=user:c'],
            ],
            'unsetting an index that does not exist' => [
                static function ($items): void {
                    unset($items[9]);
                },
                ['0=user:a', '1=user:b', '2=user:c'],
            ],
            'clear()' => [static fn ($items) => $items->clear(), ['0=user:a']],
            'clear() and add()' => [
                static function ($items, $named): void {
                    $items->clear();
                    $items->add($named('d'))->add($named('e'));
                },
                ['0=user:a', '1=user:e'],
            ],
            'withItems()' => [
                static fn ($items, $named) => $items->withItems($named('d')),
                ['0=user:a', '1=user:b', '2=user:c'],
            ],
        ]);

        test('a change made part-way through is seen from the current position on', function (): void {
            $this->collection->rewind();
            $this->collection->next();
            expect($this->collection->key())->toBe(1);

            $this->collection->add(($this->named)('d'));
            unset($this->collection['1']);

            expect($this->collection->key())->toBe(2);
            expect($this->collection->current()->getUser())->toBe('user:c');

            $this->collection->next();
            expect($this->collection->key())->toBe(3);
            expect($this->collection->current()->getUser())->toBe('user:d');

            $this->collection->next();
            expect($this->collection->valid())->toBeFalse();
        });

        test('changes made between iterations are seen by the next one', function (): void {
            expect(($this->visit)($this->collection))->toBe(['0=user:a', '1=user:b', '2=user:c']);

            $this->collection->add(($this->named)('d'));
            expect(($this->visit)($this->collection))->toBe(['0=user:a', '1=user:b', '2=user:c', '3=user:d']);

            unset($this->collection[1]);
            expect(($this->visit)($this->collection))->toBe(['0=user:a', '1=user:c', '2=user:d']);

            $this->collection->clear();
            expect(($this->visit)($this->collection))->toBe([]);

            $this->collection->add(($this->named)('e'));
            expect(($this->visit)($this->collection))->toBe(['0=user:e']);
        });

        test('an item added after the last step continues the iteration', function (): void {
            ($this->visit)($this->collection);
            expect($this->collection->valid())->toBeFalse();

            $this->collection->add(($this->named)('d'));

            expect($this->collection->valid())->toBeTrue();
            expect($this->collection->key())->toBe(3);
            expect($this->collection->current()->getUser())->toBe('user:d');
        });

        test('withItems() called part-way leaves both collections iterating on their own', function (): void {
            $this->collection->next();
            $this->collection->key();

            $copy = $this->collection->withItems(($this->named)('d'));
            unset($this->collection['1']);

            expect($copy->key())->toBe(1);
            expect($copy->current()->getUser())->toBe('user:b');
            expect($this->collection->key())->toBe(2);
            expect(($this->visit)($copy))->toBe(['0=user:a', '1=user:b', '2=user:c', '3=user:d']);
            expect(($this->visit)($this->collection))->toBe(['0=user:a', '2=user:c']);
        });

        test('a loop nested in another over the same collection shares its position', function (): void {
            $pairs = [];

            foreach ($this->collection as $outer) {
                foreach ($this->collection as $inner) {
                    $pairs[] = [$outer->getUser(), $inner->getUser()];
                }
            }

            expect($pairs)->toBe([['user:a', 'user:a'], ['user:a', 'user:b'], ['user:a', 'user:c']]);
        });

        test('a loop left early starts again from the first item', function (): void {
            foreach ($this->collection as $key => $item) {
                if (1 === $key) {
                    break;
                }
            }

            expect($this->collection->key())->toBe(1);
            expect(($this->visit)($this->collection))->toBe(['0=user:a', '1=user:b', '2=user:c']);
        });

        test('rewinding after a partial loop leaves the collection equal to a fresh one', function (): void {
            $fresh = clone $this->collection;

            $this->collection->next();
            $this->collection->key();
            $this->collection->rewind();

            expect($this->collection)->toEqual($fresh);
        });
    });
});
