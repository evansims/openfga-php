<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models;

use OpenFGA\AuthZen\Models\{ResourceFilter, ResourceFilterInterface};
use OpenFGA\Schemas\SchemaValidator;

describe('ResourceFilter model', function (): void {
    test('implements ResourceFilterInterface', function (): void {
        expect(new ResourceFilter('document'))->toBeInstanceOf(ResourceFilterInterface::class);
    });

    test('returns the type, id and properties it was given', function (): void {
        $filter = new ResourceFilter('document', 'roadmap', ['owner' => 'anne']);

        expect($filter->getType())->toBe('document');
        expect($filter->getId())->toBe('roadmap');
        expect($filter->getProperties())->toBe(['owner' => 'anne']);
    });

    test('has no id or properties unless they are given', function (): void {
        $filter = new ResourceFilter('document');

        expect($filter->getId())->toBeNull();
        expect($filter->getProperties())->toBeNull();
    });

    test('is sent as its type alone when nothing else is set', function (): void {
        expect(json_encode(new ResourceFilter('document')))->toBe('{"type":"document"}');
    });

    test('sends an id when one is given', function (): void {
        expect(json_encode(new ResourceFilter('document', 'roadmap')))->toBe('{"type":"document","id":"roadmap"}');
    });

    test('empty properties are sent as an empty object', function (): void {
        expect(json_encode(new ResourceFilter('document', properties: [])))
            ->toBe('{"type":"document","properties":{}}');
    });

    test('keyed properties are sent unchanged', function (): void {
        expect(json_encode(new ResourceFilter('document', properties: ['owner' => 'anne'])))
            ->toBe('{"type":"document","properties":{"owner":"anne"}}');
    });

    test('its schema requires only a type and takes properties as a map', function (): void {
        $schema = ResourceFilter::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(ResourceFilter::class);
        expect(array_keys($properties))->toBe(['type', 'id', 'properties']);
        expect($properties['type']->type)->toBe('string');
        expect($properties['type']->required)->toBeTrue();
        expect($properties['id']->type)->toBe('string');
        expect($properties['id']->required)->toBeFalse();
        expect($properties['properties']->type)->toBe('object');
        expect($properties['properties']->format)->toBe('map');
        expect($properties['properties']->required)->toBeFalse();
    });

    test('its schema is cached', function (): void {
        expect(ResourceFilter::schema())->toBe(ResourceFilter::schema());
    });

    test('names the API model it implements', function (): void {
        expect(ResourceFilter::OPENAPI_MODEL)->toBe('ResourceFilter');
    });

    test('reads the wire shape back into an equal filter', function (): void {
        $validator = (new SchemaValidator)->registerSchema(ResourceFilter::schema());

        expect($validator->validateAndTransform(['type' => 'document'], ResourceFilter::class))
            ->toEqual(new ResourceFilter('document'));
        expect($validator->validateAndTransform(
            ['type' => 'document', 'id' => 'roadmap', 'properties' => ['owner' => 'anne']],
            ResourceFilter::class,
        ))->toEqual(new ResourceFilter('document', 'roadmap', ['owner' => 'anne']));
    });
});
