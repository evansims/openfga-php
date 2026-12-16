<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models;

use OpenFGA\Models\{Condition, RelationshipCondition, RelationshipConditionReader};

describe('RelationshipConditionReader', function (): void {
    test('reads no condition as null', function (): void {
        expect(RelationshipConditionReader::from(null))->toBeNull();
    });

    test('keeps a condition object as it is', function (): void {
        $relationship = new RelationshipCondition('in_region', ['allowed' => ['us']]);
        $model = new Condition(name: 'in_region', expression: 'region in allowed');

        expect(RelationshipConditionReader::from($relationship))->toBe($relationship);
        expect(RelationshipConditionReader::from($model))->toBe($model);
    });

    test('reads an array with a name and no context', function (): void {
        $condition = RelationshipConditionReader::from(['name' => 'in_region']);

        expect($condition)->toBeInstanceOf(RelationshipCondition::class);
        expect($condition->getName())->toBe('in_region');
        expect($condition->getContext())->toBeNull();
    });

    test('reads an array with a name and an array context', function (): void {
        $condition = RelationshipConditionReader::from(['name' => 'in_region', 'context' => ['allowed' => ['us']]]);

        expect($condition->getName())->toBe('in_region');
        expect($condition->getContext())->toBe(['allowed' => ['us']]);
    });

    test('reads an array with a name and a stdClass context', function (): void {
        $condition = RelationshipConditionReader::from([
            'name' => 'in_region',
            'context' => (object) ['region' => 'us'],
        ]);

        expect($condition->getName())->toBe('in_region');
        expect($condition->getContext())->toBe(['region' => 'us']);
    });

    test('reads the empty stdClass context as an empty array', function (): void {
        expect(RelationshipConditionReader::from(['name' => 'in_region', 'context' => (object) []])->getContext())
            ->toBe([]);
    });

    test('cannot read anything else', function (mixed $value): void {
        expect(RelationshipConditionReader::from($value))->toBeFalse();
    })->with([
        'a string' => ['in_region'],
        'an integer' => [42],
        'an object that is not a condition' => [(object) ['name' => 'in_region']],
        'an array without a name' => [['context' => ['region' => 'us']]],
        'an array with a name that is not a string' => [['name' => 42]],
        'an array with a context that is a string' => [['name' => 'in_region', 'context' => 'us']],
        'an array with a context that is an object other than stdClass' => [
            ['name' => 'in_region', 'context' => new RelationshipCondition('other')],
        ],
    ]);
});
