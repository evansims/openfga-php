<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models;

use Closure;
use Exception;
use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientException, ErrorText};
use OpenFGA\Models\{BatchCheckItem, Condition, RelationshipCondition, RelationshipConditionInterface};
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Schemas\SchemaInterface;
use stdClass;

use function OpenFGA\{tuple, tuples};
use function strlen;

it('creates a batch check item with required parameters', function (): void {
    $tupleKey = tuple('user:alice', 'reader', 'document:budget');
    $item = new BatchCheckItem(
        tupleKey: $tupleKey,
        correlationId: 'test-correlation-id-1',
    );

    expect($item->getTupleKey())->toBe($tupleKey);
    expect($item->getCorrelationId())->toBe('test-correlation-id-1');
    expect($item->getContextualTuples())->toBeNull();
    expect($item->getContext())->toBeNull();
});

it('creates a batch check item with all parameters', function (): void {
    $tupleKey = tuple('user:alice', 'reader', 'document:budget');
    $contextualTuples = tuples(
        tuple('user:bob', 'writer', 'document:budget'),
    );
    $context = (object) ['department' => 'engineering'];

    $item = new BatchCheckItem(
        tupleKey: $tupleKey,
        correlationId: 'test-correlation-id-2',
        contextualTuples: $contextualTuples,
        context: $context,
    );

    expect($item->getTupleKey())->toBe($tupleKey);
    expect($item->getCorrelationId())->toBe('test-correlation-id-2');
    expect($item->getContextualTuples())->toBe($contextualTuples);
    expect($item->getContext())->toBe($context);
});

it('validates correlation ID format - valid formats', function (): void {
    $tupleKey = tuple('user:alice', 'reader', 'document:budget');

    // Valid correlation IDs
    $validIds = [
        'test-id-1',
        'ABC123',
        'user-123-check',
        'a',
        '123456789012345678901234567890123456', // 36 chars max
        'test_id_with_underscores',
        'UPPERCASE-ID',
        'lowercase-id',
        'mixed-Case-ID-123',
    ];

    foreach ($validIds as $correlationId) {
        expect(fn () => new BatchCheckItem(
            tupleKey: $tupleKey,
            correlationId: $correlationId,
        ))->not->toThrow(Exception::class);
    }
});

it('validates correlation ID format - invalid formats', function (): void {
    $tupleKey = tuple('user:alice', 'reader', 'document:budget');

    // Invalid correlation IDs
    $invalidIds = [
        '', // empty
        'id with spaces',
        'id@with!special#chars',
        'id.with.dots',
        'id/with/slashes',
        'id:with:colons',
        'id+with+plus',
        'id=with=equals',
        '1234567890123456789012345678901234567', // 37 chars - too long
        'id(with)parentheses',
        'id[with]brackets',
        'id{with}braces',
        'id<with>angles',
        'id|with|pipes',
        'id\\with\\backslashes',
        'id"with"quotes',
        "id'with'quotes",
        'id,with,commas',
        'id;with;semicolons',
        'id%with%percent',
        'id^with^caret',
        'id&with&ampersand',
        'id*with*asterisk',
        'id?with?question',
    ];

    foreach ($invalidIds as $correlationId) {
        expect(fn () => new BatchCheckItem(
            tupleKey: $tupleKey,
            correlationId: $correlationId,
        ))->toThrow(ClientException::class);
    }
});

it('refuses a correlation ID that ends with a line break', function (): void {
    expect(fn () => new BatchCheckItem(
        tupleKey: tuple('user:alice', 'reader', 'document:budget'),
        correlationId: "check-1\n",
    ))->toThrow(ClientException::class);
});

it('cuts a refused correlation ID and escapes its control characters in the error', function (): void {
    $create = fn () => new BatchCheckItem(
        tupleKey: tuple('user:alice', 'reader', 'document:budget'),
        correlationId: "a\nforged \x1B[31mred" . str_repeat('x', 20_000),
    );

    expect($create)->toThrow(function (ClientException $exception): void {
        $message = $exception->getMessage();

        expect($message)->toContain('a%0Aforged %1B[31mred');
        expect(strlen($message))->toBeLessThan(ErrorText::MAX_BYTES + 512);
        expect($message)->not->toMatch('/[\x00-\x1F\x7F]/');
    });
});

it('serializes to JSON correctly with minimal data', function (): void {
    $tupleKey = tuple('user:alice', 'reader', 'document:budget');
    $item = new BatchCheckItem(
        tupleKey: $tupleKey,
        correlationId: 'test-correlation-id',
    );

    $json = $item->jsonSerialize();

    expect($json)->toBeArray();
    expect($json)->toHaveKeys(['tuple_key', 'correlation_id']);
    expect($json)->not->toHaveKey('contextual_tuples');
    expect($json)->not->toHaveKey('context');
    expect($json['correlation_id'])->toBe('test-correlation-id');
    expect($json['tuple_key'])->toBeArray();
});

it('serializes to JSON correctly with all data', function (): void {
    $tupleKey = tuple('user:alice', 'reader', 'document:budget');
    $contextualTuples = tuples(
        tuple('user:bob', 'writer', 'document:budget'),
    );
    $context = (object) ['department' => 'engineering'];

    $item = new BatchCheckItem(
        tupleKey: $tupleKey,
        correlationId: 'test-correlation-id',
        contextualTuples: $contextualTuples,
        context: $context,
    );

    $json = $item->jsonSerialize();

    expect($json)->toBeArray();
    expect($json)->toHaveKeys(['tuple_key', 'correlation_id', 'contextual_tuples', 'context']);
    expect($json['correlation_id'])->toBe('test-correlation-id');
    expect($json['tuple_key'])->toBeArray();
    expect($json['contextual_tuples'])->toBeArray();
    expect($json['context'])->toBe($context);
});

it('converts to array correctly', function (): void {
    $tupleKey = tuple('user:alice', 'reader', 'document:budget');
    $contextualTuples = tuples(
        tuple('user:bob', 'writer', 'document:budget'),
    );
    $context = (object) ['department' => 'engineering'];

    $item = new BatchCheckItem(
        tupleKey: $tupleKey,
        correlationId: 'test-correlation-id',
        contextualTuples: $contextualTuples,
        context: $context,
    );

    $array = $item->toArray();

    expect($array)->toBeArray();
    expect($array)->toHaveKeys(['tuple_key', 'correlation_id', 'contextual_tuples', 'context']);
    expect($array['correlation_id'])->toBe('test-correlation-id');
    expect($array['tuple_key'])->toBeArray();
    expect($array['contextual_tuples'])->toBeArray();
    expect($array['context'])->toBe($context);
});

it('creates from array with minimal data', function (): void {
    $data = [
        'tuple_key' => [
            'user' => 'user:alice',
            'relation' => 'reader',
            'object' => 'document:budget',
        ],
        'correlation_id' => 'test-correlation-id',
    ];

    $item = BatchCheckItem::fromArray($data);

    expect($item->getCorrelationId())->toBe('test-correlation-id');
    expect($item->getTupleKey()->getUser())->toBe('user:alice');
    expect($item->getTupleKey()->getRelation())->toBe('reader');
    expect($item->getTupleKey()->getObject())->toBe('document:budget');
    expect($item->getContextualTuples())->toBeNull();
    expect($item->getContext())->toBeNull();
});

it('creates from array with all data', function (): void {
    $context = (object) ['department' => 'engineering'];
    $data = [
        'tuple_key' => [
            'user' => 'user:alice',
            'relation' => 'reader',
            'object' => 'document:budget',
        ],
        'correlation_id' => 'test-correlation-id',
        'contextual_tuples' => [
            [
                'user' => 'user:bob',
                'relation' => 'writer',
                'object' => 'document:budget',
            ],
        ],
        'context' => $context,
    ];

    $item = BatchCheckItem::fromArray($data);

    expect($item->getCorrelationId())->toBe('test-correlation-id');
    expect($item->getTupleKey()->getUser())->toBe('user:alice');
    expect($item->getContextualTuples())->not->toBeNull();
    expect($item->getContextualTuples()->count())->toBe(1);
    expect($item->getContext())->toBe($context);
});

it('throws exception when creating from array with missing tuple_key', function (): void {
    $data = [
        'correlation_id' => 'test-correlation-id',
    ];

    expect(fn () => BatchCheckItem::fromArray($data))
        ->toThrow(InvalidArgumentException::class, 'Missing or invalid tuple_key data');
});

it('throws exception when creating from array with invalid tuple_key', function (): void {
    $data = [
        'tuple_key' => 'not-an-array',
        'correlation_id' => 'test-correlation-id',
    ];

    expect(fn () => BatchCheckItem::fromArray($data))
        ->toThrow(InvalidArgumentException::class, 'Missing or invalid tuple_key data');
});

it('throws exception when creating from array with missing correlation_id', function (): void {
    $data = [
        'tuple_key' => [
            'user' => 'user:alice',
            'relation' => 'reader',
            'object' => 'document:budget',
        ],
    ];

    expect(fn () => BatchCheckItem::fromArray($data))
        ->toThrow(InvalidArgumentException::class, 'Missing or invalid correlation_id');
});

it('throws exception when creating from array with invalid tuple key structure', function (): void {
    $data = [
        'tuple_key' => [
            'user' => 'user:alice',
            'relation' => 'reader',
            // missing object
        ],
        'correlation_id' => 'test-correlation-id',
    ];

    expect(fn () => BatchCheckItem::fromArray($data))
        ->toThrow(InvalidArgumentException::class, 'Invalid tuple key data structure');
});

it('handles invalid contextual tuples gracefully when creating from array', function (): void {
    $data = [
        'tuple_key' => [
            'user' => 'user:alice',
            'relation' => 'reader',
            'object' => 'document:budget',
        ],
        'correlation_id' => 'test-correlation-id',
        'contextual_tuples' => [
            [
                'user' => 'user:bob',
                // missing relation and object - should be ignored
            ],
            [
                'user' => 'user:charlie',
                'relation' => 'writer',
                'object' => 'document:spec',
            ],
        ],
    ];

    $item = BatchCheckItem::fromArray($data);

    expect($item->getContextualTuples())->not->toBeNull();
    expect($item->getContextualTuples()->count())->toBe(1); // Only valid tuple added
});

it('keeps the conditions of its tuple keys from an array', function (RelationshipConditionInterface $condition): void {
    $item = BatchCheckItem::fromArray([
        'tuple_key' => [
            'user' => 'user:alice',
            'relation' => 'reader',
            'object' => 'document:budget',
            'condition' => $condition,
        ],
        'correlation_id' => 'test-correlation-id',
        'contextual_tuples' => [
            [
                'user' => 'user:bob',
                'relation' => 'writer',
                'object' => 'document:budget',
                'condition' => $condition,
            ],
        ],
    ]);

    expect($item->getTupleKey()->getCondition())->toBe($condition);
    expect($item->getContextualTuples()->first()->getCondition())->toBe($condition);
})->with([
    'Condition' => [fn () => new Condition(name: 'in_region', expression: 'region == "us"', context: [
        'region' => 'us',
    ])],
    'RelationshipCondition' => [fn () => new RelationshipCondition('in_region', ['region' => 'us'])],
]);

it('keeps the conditions of its contextual tuples when read from its own JSON', function (Closure $read): void {
    $item = new BatchCheckItem(
        tupleKey: tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', [
            'allowed' => ['us'],
        ])),
        correlationId: 'check-1',
        contextualTuples: new TupleKeys([
            tuple('user:bob', 'viewer', 'document:1', new RelationshipCondition('in_region', [])),
        ]),
    );

    $copy = BatchCheckItem::fromArray($read($item));
    $contextual = $copy->getContextualTuples()->first();

    expect($copy->getTupleKey()->getUser())->toBe('user:anne');
    expect($copy->getTupleKey()->getCondition())->toBeNull();
    expect($contextual->getUser())->toBe('user:bob');
    expect($contextual->getCondition()->getName())->toBe('in_region');
    expect($contextual->getCondition()->getContext())->toBe([]);
})->with([
    'decoded JSON' => [static fn (BatchCheckItem $item): array => json_decode(json_encode($item), true)],
    'jsonSerialize()' => [static fn (BatchCheckItem $item): array => $item->jsonSerialize()],
]);

it('keeps a condition given as an array on the checked tuple key', function (): void {
    $item = BatchCheckItem::fromArray([
        'tuple_key' => [
            'user' => 'user:anne',
            'relation' => 'viewer',
            'object' => 'document:1',
            'condition' => ['name' => 'in_region', 'context' => ['allowed' => ['us']]],
        ],
        'correlation_id' => 'check-1',
    ]);

    $condition = $item->getTupleKey()->getCondition();

    expect($condition->getName())->toBe('in_region');
    expect($condition->getContext())->toBe(['allowed' => ['us']]);
});

it('reads a checked tuple key whose condition cannot be read without a condition', function (mixed $condition): void {
    $item = BatchCheckItem::fromArray([
        'tuple_key' => [
            'user' => 'user:anne',
            'relation' => 'viewer',
            'object' => 'document:1',
            'condition' => $condition,
        ],
        'correlation_id' => 'check-1',
    ]);

    expect($item->getTupleKey()->getUser())->toBe('user:anne');
    expect($item->getTupleKey()->getRelation())->toBe('viewer');
    expect($item->getTupleKey()->getObject())->toBe('document:1');
    expect($item->getTupleKey()->getCondition())->toBeNull();
})->with([
    'a condition without a name' => [['context' => ['region' => 'us']]],
    'a condition name alone' => ['in_region'],
    'a context that is a string' => [['name' => 'in_region', 'context' => 'us']],
]);

it('refuses a checked tuple key whose user is not a string, whatever its condition', function (): void {
    expect(fn () => BatchCheckItem::fromArray([
        'tuple_key' => [
            'user' => 42,
            'relation' => 'viewer',
            'object' => 'document:1',
            'condition' => ['name' => 'in_region'],
        ],
        'correlation_id' => 'check-1',
    ]))->toThrow(InvalidArgumentException::class, 'Invalid tuple key data structure');
});

it('skips a contextual tuple whose condition has no name', function (): void {
    $item = BatchCheckItem::fromArray([
        'tuple_key' => ['user' => 'user:anne', 'relation' => 'viewer', 'object' => 'document:1'],
        'correlation_id' => 'check-1',
        'contextual_tuples' => [
            ['user' => 'user:bob', 'relation' => 'viewer', 'object' => 'document:1', 'condition' => ['context' => []]],
            ['user' => 'user:dan', 'relation' => 'viewer', 'object' => 'document:1', 'condition' => 'in_region'],
            ['user' => 'user:carol', 'relation' => 'viewer', 'object' => 'document:1'],
        ],
    ]);

    expect($item->getContextualTuples()->count())->toBe(1);
    expect($item->getContextualTuples()->first()->getUser())->toBe('user:carol');
});

it('has valid schema', function (): void {
    $schema = BatchCheckItem::schema();

    expect($schema)->toBeInstanceOf(SchemaInterface::class);
    expect($schema->getClassName())->toBe(BatchCheckItem::class);
    expect($schema->getProperties())->toHaveCount(4);
});

it('round-trip serialization works correctly', function (): void {
    $tupleKey = tuple('user:alice', 'reader', 'document:budget');
    $contextualTuples = tuples(
        tuple('user:bob', 'writer', 'document:budget'),
    );
    $context = (object) ['department' => 'engineering'];

    $original = new BatchCheckItem(
        tupleKey: $tupleKey,
        correlationId: 'test-correlation-id',
        contextualTuples: $contextualTuples,
        context: $context,
    );

    // Serialize to array and back
    $array = $original->jsonSerialize();
    $reconstructed = BatchCheckItem::fromArray($array);

    expect($reconstructed->getCorrelationId())->toBe($original->getCorrelationId());
    expect($reconstructed->getTupleKey()->getUser())->toBe($original->getTupleKey()->getUser());
    expect($reconstructed->getTupleKey()->getRelation())->toBe($original->getTupleKey()->getRelation());
    expect($reconstructed->getTupleKey()->getObject())->toBe($original->getTupleKey()->getObject());
    expect($reconstructed->getContextualTuples())->not->toBeNull();
    expect($reconstructed->getContextualTuples()->count())->toBe($original->getContextualTuples()->count());
    expect($reconstructed->getContext())->toBe($original->getContext());
});

test('an empty context is sent as an empty object', function (): void {
    $item = new BatchCheckItem(
        tupleKey: tuple('user:anne', 'viewer', 'document:1'),
        correlationId: 'check-1',
        context: (object) [],
    );

    expect(json_encode($item))->toContain('"context":{}');
});

test('a keyed context is sent unchanged', function (): void {
    $item = new BatchCheckItem(
        tupleKey: tuple('user:anne', 'viewer', 'document:1'),
        correlationId: 'check-1',
        context: (object) ['region' => 'us'],
    );

    expect(json_encode($item))->toContain('"context":{"region":"us"}');
});

it('reads back what toArray() writes, with every condition and the context', function (): void {
    $context = (object) ['region' => 'us', 'allowed' => ['us', 'ca']];
    $item = new BatchCheckItem(
        tupleKey: tuple('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', [
            'allowed' => ['us'],
        ])),
        correlationId: 'check-1',
        contextualTuples: new TupleKeys([
            tuple('user:bob', 'viewer', 'document:1', new RelationshipCondition('in_region', [])),
            tuple('user:carol', 'viewer', 'document:1', new RelationshipCondition('is_open', ['open' => true])),
            tuple('user:dave', 'viewer', 'document:1'),
        ]),
        context: $context,
    );

    $array = $item->toArray();
    $copy = BatchCheckItem::fromArray($array);
    $contextual = $copy->getContextualTuples()->toArray();

    expect($array['contextual_tuples'])->each->toBeArray();
    expect($copy->getCorrelationId())->toBe('check-1');
    expect($copy->getTupleKey()->getCondition()->getName())->toBe('in_region');
    expect($copy->getTupleKey()->getCondition()->getContext())->toBe(['allowed' => ['us']]);
    expect($contextual)->toHaveCount(3);
    expect($contextual[0]->getUser())->toBe('user:bob');
    expect($contextual[0]->getCondition()->getName())->toBe('in_region');
    expect($contextual[0]->getCondition()->getContext())->toBe([]);
    expect($contextual[1]->getUser())->toBe('user:carol');
    expect($contextual[1]->getCondition()->getName())->toBe('is_open');
    expect($contextual[1]->getCondition()->getContext())->toBe(['open' => true]);
    expect($contextual[2]->getUser())->toBe('user:dave');
    expect($contextual[2]->getCondition())->toBeNull();
    expect($copy->getContext())->toBe($context);
});

it('reads the context of its own decoded JSON as an object', function (): void {
    $item = new BatchCheckItem(
        tupleKey: tuple('user:anne', 'viewer', 'document:1'),
        correlationId: 'check-1',
        context: (object) ['region' => 'us', 'allowed' => ['us', 'ca']],
    );

    $copy = BatchCheckItem::fromArray(json_decode(json_encode($item), true));

    expect($copy->getContext())->toBeInstanceOf(stdClass::class);
    expect($copy->getContext())->toEqual((object) ['region' => 'us', 'allowed' => ['us', 'ca']]);
    expect(json_encode($copy))->toBe(json_encode($item));
});
