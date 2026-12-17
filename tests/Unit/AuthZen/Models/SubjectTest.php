<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models;

use OpenFGA\AuthZen\Models\{Subject, SubjectInterface};
use OpenFGA\Schemas\SchemaValidator;

describe('Subject model', function (): void {
    test('implements SubjectInterface', function (): void {
        expect(new Subject('user', 'anne'))->toBeInstanceOf(SubjectInterface::class);
    });

    test('returns the type, id and properties it was given', function (): void {
        $model = new Subject('user', 'anne', ['department' => 'sales']);

        expect($model->getType())->toBe('user');
        expect($model->getId())->toBe('anne');
        expect($model->getProperties())->toBe(['department' => 'sales']);
    });

    test('has no properties unless they are given', function (): void {
        expect((new Subject('user', 'anne'))->getProperties())->toBeNull();
    });

    test('is sent as its type and id when it has no properties', function (): void {
        expect(json_encode(new Subject('user', 'anne')))->toBe('{"type":"user","id":"anne"}');
    });

    test('empty properties are sent as an empty object', function (): void {
        expect(json_encode(new Subject('user', 'anne', [])))
            ->toBe('{"type":"user","id":"anne","properties":{}}');
    });

    test('keyed properties are sent unchanged', function (): void {
        expect(json_encode(new Subject('user', 'anne', ['department' => 'sales'])))
            ->toBe('{"type":"user","id":"anne","properties":{"department":"sales"}}');
    });

    test('its schema requires a type and an id and takes properties as a map', function (): void {
        $schema = Subject::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(Subject::class);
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
        expect(Subject::schema())->toBe(Subject::schema());
    });

    test('names the API model it implements', function (): void {
        expect(Subject::OPENAPI_MODEL)->toBe('Subject');
    });

    test('reads the wire shape back into an equal subject', function (): void {
        $validator = (new SchemaValidator)->registerSchema(Subject::schema());

        expect($validator->validateAndTransform(['type' => 'user', 'id' => 'anne'], Subject::class))
            ->toEqual(new Subject('user', 'anne'));
        expect($validator->validateAndTransform(
            ['type' => 'user', 'id' => 'anne', 'properties' => ['department' => 'sales']],
            Subject::class,
        ))->toEqual(new Subject('user', 'anne', ['department' => 'sales']));
    });
});
