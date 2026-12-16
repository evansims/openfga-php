<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models;

use OpenFGA\Models\{RelationshipCondition, RelationshipConditionInterface};

describe('RelationshipCondition Model', function (): void {
    test('implements RelationshipConditionInterface', function (): void {
        expect(new RelationshipCondition('in_region'))->toBeInstanceOf(RelationshipConditionInterface::class);
    });

    test('returns the name and context it was given', function (): void {
        $condition = new RelationshipCondition('in_region', ['allowed' => ['us', 'ca']]);

        expect($condition->getName())->toBe('in_region');
        expect($condition->getContext())->toBe(['allowed' => ['us', 'ca']]);
    });

    test('has no context unless one is given', function (): void {
        expect((new RelationshipCondition('in_region'))->getContext())->toBeNull();
    });

    test('is sent as its name alone when it has no context', function (): void {
        expect(json_encode(new RelationshipCondition('in_region')))->toBe('{"name":"in_region"}');
    });

    test('an empty context is sent as an empty object', function (): void {
        expect(json_encode(new RelationshipCondition('in_region', [])))
            ->toBe('{"name":"in_region","context":{}}');
    });

    test('a keyed context is sent unchanged', function (): void {
        expect(json_encode(new RelationshipCondition('in_region', ['allowed' => ['us', 'ca']])))
            ->toBe('{"name":"in_region","context":{"allowed":["us","ca"]}}');
    });

    test('a context with only numeric keys is sent as an object', function (): void {
        expect(json_encode(new RelationshipCondition('in_region', ['us', 'ca'])))
            ->toBe('{"name":"in_region","context":{"0":"us","1":"ca"}}');
    });

    test('its schema requires a name and takes a context as a map', function (): void {
        $schema = RelationshipCondition::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(RelationshipCondition::class);
        expect(array_keys($properties))->toBe(['name', 'context']);
        expect($properties['name']->type)->toBe('string');
        expect($properties['name']->required)->toBeTrue();
        expect($properties['context']->type)->toBe('object');
        expect($properties['context']->format)->toBe('map');
        expect($properties['context']->required)->toBeFalse();
    });

    test('its schema is cached', function (): void {
        expect(RelationshipCondition::schema())->toBe(RelationshipCondition::schema());
    });

    test('names the API model it implements', function (): void {
        expect(RelationshipCondition::OPENAPI_MODEL)->toBe('RelationshipCondition');
    });
});
