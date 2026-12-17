<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models;

use OpenFGA\AuthZen\Models\{Resource, ResourceInterface};
use OpenFGA\Schemas\SchemaValidator;

describe('Resource model', function (): void {
    test('implements ResourceInterface', function (): void {
        expect(new Resource('document', 'roadmap'))->toBeInstanceOf(ResourceInterface::class);
    });

    test('returns the type, id and properties it was given', function (): void {
        $model = new Resource('document', 'roadmap', ['owner' => 'anne']);

        expect($model->getType())->toBe('document');
        expect($model->getId())->toBe('roadmap');
        expect($model->getProperties())->toBe(['owner' => 'anne']);
    });

    test('has no properties unless they are given', function (): void {
        expect((new Resource('document', 'roadmap'))->getProperties())->toBeNull();
    });

    test('is sent as its type and id when it has no properties', function (): void {
        expect(json_encode(new Resource('document', 'roadmap')))->toBe('{"type":"document","id":"roadmap"}');
    });

    test('empty properties are sent as an empty object', function (): void {
        expect(json_encode(new Resource('document', 'roadmap', [])))
            ->toBe('{"type":"document","id":"roadmap","properties":{}}');
    });

    test('keyed properties are sent unchanged', function (): void {
        expect(json_encode(new Resource('document', 'roadmap', ['owner' => 'anne'])))
            ->toBe('{"type":"document","id":"roadmap","properties":{"owner":"anne"}}');
    });

    test('its schema requires a type and an id and takes properties as a map', function (): void {
        $schema = Resource::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(Resource::class);
        expect(array_keys($properties))->toBe(['type', 'id', 'properties']);
        expect($properties['type']->type)->toBe('string');
        expect($properties['type']->required)->toBeTrue();
        expect($properties['id']->type)->toBe('string');
        expect($properties['id']->required)->toBeTrue();
        expect($properties['properties']->type)->toBe('object');
        expect($properties['properties']->format)->toBe('map');
        expect($properties['properties']->required)->toBeFalse();
    });

    test('its schema is cached', function (): void {
        expect(Resource::schema())->toBe(Resource::schema());
    });

    test('names the API model it implements', function (): void {
        expect(Resource::OPENAPI_MODEL)->toBe('Resource');
    });

    test('reads the wire shape back into an equal resource', function (): void {
        $validator = (new SchemaValidator)->registerSchema(Resource::schema());

        expect($validator->validateAndTransform(['type' => 'document', 'id' => 'roadmap'], Resource::class))
            ->toEqual(new Resource('document', 'roadmap'));
        expect($validator->validateAndTransform(
            ['type' => 'document', 'id' => 'roadmap', 'properties' => ['owner' => 'anne']],
            Resource::class,
        ))->toEqual(new Resource('document', 'roadmap', ['owner' => 'anne']));
    });
});
