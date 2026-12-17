<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models;

use OpenFGA\AuthZen\Models\{Action, ActionInterface};
use OpenFGA\Schemas\SchemaValidator;

describe('Action model', function (): void {
    test('implements ActionInterface', function (): void {
        expect(new Action('can_read'))->toBeInstanceOf(ActionInterface::class);
    });

    test('returns the name and properties it was given', function (): void {
        $action = new Action('can_read', ['method' => 'GET']);

        expect($action->getName())->toBe('can_read');
        expect($action->getProperties())->toBe(['method' => 'GET']);
    });

    test('has no properties unless they are given', function (): void {
        expect((new Action('can_read'))->getProperties())->toBeNull();
    });

    test('is sent as its name alone when it has no properties', function (): void {
        expect(json_encode(new Action('can_read')))->toBe('{"name":"can_read"}');
    });

    test('empty properties are sent as an empty object', function (): void {
        expect(json_encode(new Action('can_read', [])))->toBe('{"name":"can_read","properties":{}}');
    });

    test('keyed properties are sent unchanged', function (): void {
        expect(json_encode(new Action('can_read', ['method' => 'GET'])))
            ->toBe('{"name":"can_read","properties":{"method":"GET"}}');
    });

    test('its schema requires a name and takes properties as a map', function (): void {
        $schema = Action::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(Action::class);
        expect(array_keys($properties))->toBe(['name', 'properties']);
        expect($properties['name']->type)->toBe('string');
        expect($properties['name']->required)->toBeTrue();
        expect($properties['properties']->type)->toBe('object');
        expect($properties['properties']->format)->toBe('map');
        expect($properties['properties']->required)->toBeFalse();
    });

    test('its schema is cached', function (): void {
        expect(Action::schema())->toBe(Action::schema());
    });

    test('names the API model it implements', function (): void {
        expect(Action::OPENAPI_MODEL)->toBe('Action');
    });

    test('reads the wire shape back into an equal action', function (): void {
        $validator = (new SchemaValidator)->registerSchema(Action::schema());

        expect($validator->validateAndTransform(['name' => 'can_read'], Action::class))
            ->toEqual(new Action('can_read'));
        expect($validator->validateAndTransform(
            ['name' => 'can_read', 'properties' => ['method' => 'GET']],
            Action::class,
        ))->toEqual(new Action('can_read', ['method' => 'GET']));
    });
});
