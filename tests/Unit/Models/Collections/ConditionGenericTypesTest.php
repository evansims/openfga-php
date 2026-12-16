<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models\Collections;

use OpenFGA\Exceptions\ClientException;
use OpenFGA\Models\Collections\{ConditionGenericTypes, ConditionGenericTypesInterface};
use OpenFGA\Models\ConditionParameter;
use OpenFGA\Models\Enums\TypeName;
use OpenFGA\Schemas\CollectionSchemaInterface;
use stdClass;

describe('ConditionGenericTypes Collection', function (): void {
    test('implements interface', function (): void {
        expect(new ConditionGenericTypes)->toBeInstanceOf(ConditionGenericTypesInterface::class);
    });

    test('holds the element type of a list in order', function (): void {
        $element = new ConditionParameter(TypeName::STRING);
        $types = new ConditionGenericTypes([$element]);

        expect($types->count())->toBe(1);
        expect($types->get(0))->toBe($element);
    });

    test('holds the key and value types of a map in order', function (): void {
        $key = new ConditionParameter(TypeName::STRING);
        $value = new ConditionParameter(TypeName::INT);
        $types = new ConditionGenericTypes([$key, $value]);

        expect($types->toArray())->toBe([$key, $value]);
    });

    test('serializes as a list', function (): void {
        $types = new ConditionGenericTypes([
            new ConditionParameter(TypeName::STRING),
            new ConditionParameter(TypeName::LIST, new ConditionGenericTypes([new ConditionParameter(TypeName::INT)])),
        ]);

        expect(json_encode($types))->toBe(
            '[{"type_name":"TYPE_NAME_STRING"},'
            . '{"type_name":"TYPE_NAME_LIST","generic_types":[{"type_name":"TYPE_NAME_INT"}]}]',
        );
    });

    test('serializes empty to an empty list', function (): void {
        expect(json_encode(new ConditionGenericTypes))->toBe('[]');
    });

    test('schema', function (): void {
        $schema = ConditionGenericTypes::schema();

        expect($schema)->toBeInstanceOf(CollectionSchemaInterface::class);
        expect($schema->getClassName())->toBe(ConditionGenericTypes::class);
        expect($schema->getItemType())->toBe(ConditionParameter::class);
    });

    test('throws on invalid type', function (): void {
        (new ConditionGenericTypes)->add(new stdClass);
    })->throws(ClientException::class);
});
