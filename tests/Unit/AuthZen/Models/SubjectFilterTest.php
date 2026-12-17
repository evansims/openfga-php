<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models;

use OpenFGA\AuthZen\Models\{SubjectFilter, SubjectFilterInterface};
use OpenFGA\Schemas\SchemaValidator;

describe('SubjectFilter model', function (): void {
    test('implements SubjectFilterInterface', function (): void {
        expect(new SubjectFilter('user'))->toBeInstanceOf(SubjectFilterInterface::class);
    });

    test('returns the type, id and properties it was given', function (): void {
        $filter = new SubjectFilter('user', 'anne', ['department' => 'sales']);

        expect($filter->getType())->toBe('user');
        expect($filter->getId())->toBe('anne');
        expect($filter->getProperties())->toBe(['department' => 'sales']);
    });

    test('has no id or properties unless they are given', function (): void {
        $filter = new SubjectFilter('user');

        expect($filter->getId())->toBeNull();
        expect($filter->getProperties())->toBeNull();
    });

    test('is sent as its type alone when nothing else is set', function (): void {
        expect(json_encode(new SubjectFilter('user')))->toBe('{"type":"user"}');
    });

    test('sends an id when one is given', function (): void {
        expect(json_encode(new SubjectFilter('user', 'anne')))->toBe('{"type":"user","id":"anne"}');
    });

    test('empty properties are sent as an empty object', function (): void {
        expect(json_encode(new SubjectFilter('user', properties: [])))->toBe('{"type":"user","properties":{}}');
    });

    test('keyed properties are sent unchanged', function (): void {
        expect(json_encode(new SubjectFilter('user', properties: ['department' => 'sales'])))
            ->toBe('{"type":"user","properties":{"department":"sales"}}');
    });

    test('its schema requires only a type and takes properties as a map', function (): void {
        $schema = SubjectFilter::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(SubjectFilter::class);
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
        expect(SubjectFilter::schema())->toBe(SubjectFilter::schema());
    });

    test('names the API model it implements', function (): void {
        expect(SubjectFilter::OPENAPI_MODEL)->toBe('SubjectFilter');
    });

    test('reads the wire shape back into an equal filter', function (): void {
        $validator = (new SchemaValidator)->registerSchema(SubjectFilter::schema());

        expect($validator->validateAndTransform(['type' => 'user'], SubjectFilter::class))
            ->toEqual(new SubjectFilter('user'));
        expect($validator->validateAndTransform(
            ['type' => 'user', 'id' => 'anne', 'properties' => ['department' => 'sales']],
            SubjectFilter::class,
        ))->toEqual(new SubjectFilter('user', 'anne', ['department' => 'sales']));
    });
});
