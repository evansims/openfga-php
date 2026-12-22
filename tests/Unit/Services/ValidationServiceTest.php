<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Services;

use OpenFGA\Exceptions\{SerializationError, SerializationException};
use OpenFGA\Schemas\{Schema, SchemaInterface, SchemaProperty, ValidationService};
use RuntimeException;
use stdClass;

describe('ValidationService', function (): void {
    beforeEach(function (): void {
        $this->service = new ValidationService;
    });

    describe('validate()', function (): void {
        test('validates data against registered schema', function (): void {
            // Create a test schema
            $schema = $this->createStub(SchemaInterface::class);
            $schema->method('getClassName')->willReturn('TestClass');

            $property1 = new SchemaProperty(
                name: 'name',
                type: 'string',
                required: true,
            );

            $property2 = new SchemaProperty(
                name: 'age',
                type: 'integer',
                required: false,
                default: 0,
            );

            $schema->method('getProperties')->willReturn([$property1, $property2]);

            // Register schema
            $this->service->registerSchema($schema);

            // Test valid data
            $data = ['name' => 'John Doe'];
            $result = $this->service->validate($data, 'TestClass');

            expect($result)->toBe(['name' => 'John Doe', 'age' => 0]);
        });

        test('throws exception for non-array data', function (): void {
            $this->service->validate('not an array', 'TestClass');
        })->throws(SerializationException::class, 'Invalid item type');

        test('throws exception for unregistered schema', function (): void {
            $this->service->validate(['test' => 'data'], 'UnknownClass');
        })->throws(SerializationException::class, 'Item type is not defined for UnknownClass');

        test('throws exception for missing required properties', function (): void {
            $schema = $this->createStub(SchemaInterface::class);
            $schema->method('getClassName')->willReturn('TestClass');

            $property = new SchemaProperty(
                name: 'required_field',
                type: 'string',
                required: true,
            );

            $schema->method('getProperties')->willReturn([$property]);

            $this->service->registerSchema($schema);
            $this->service->validate([], 'TestClass');
        })->throws(SerializationException::class, 'Invalid item type');

        test('validates nested objects', function (): void {
            // Parent schema
            $parentSchema = $this->createStub(SchemaInterface::class);
            $parentSchema->method('getClassName')->willReturn('ParentClass');

            $nestedProperty = new SchemaProperty(
                name: 'child',
                type: 'object',
                required: true,
                className: 'ChildClass',
            );

            $parentSchema->method('getProperties')->willReturn([$nestedProperty]);

            // Child schema
            $childSchema = $this->createStub(SchemaInterface::class);
            $childSchema->method('getClassName')->willReturn('ChildClass');

            $childProperty = new SchemaProperty(
                name: 'value',
                type: 'string',
                required: true,
            );

            $childSchema->method('getProperties')->willReturn([$childProperty]);

            // Register schemas
            $this->service->registerSchema($parentSchema);
            $this->service->registerSchema($childSchema);

            // Test nested validation
            $data = [
                'child' => ['value' => 'test'],
            ];

            $result = $this->service->validate($data, 'ParentClass');
            expect($result)->toBe(['child' => ['value' => 'test']]);
        });

        test('validates arrays of objects', function (): void {
            // Schema with array property
            $schema = $this->createStub(SchemaInterface::class);
            $schema->method('getClassName')->willReturn('TestClass');

            $arrayProperty = new SchemaProperty(
                name: 'items',
                type: 'array',
                required: true,
                items: ['type' => 'object', 'className' => 'ItemClass'],
            );

            $schema->method('getProperties')->willReturn([$arrayProperty]);

            // Item schema
            $itemSchema = $this->createStub(SchemaInterface::class);
            $itemSchema->method('getClassName')->willReturn('ItemClass');

            $itemProperty = new SchemaProperty(
                name: 'id',
                type: 'integer',
                required: true,
            );

            $itemSchema->method('getProperties')->willReturn([$itemProperty]);

            // Register schemas
            $this->service->registerSchema($schema);
            $this->service->registerSchema($itemSchema);

            // Test array validation
            $data = [
                'items' => [
                    ['id' => 1],
                    ['id' => 2],
                ],
            ];

            $result = $this->service->validate($data, 'TestClass');
            expect($result)->toBe([
                'items' => [
                    ['id' => 1],
                    ['id' => 2],
                ],
            ]);
        });
    });

    describe('validateProperty()', function (): void {
        test('validates string properties', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'string',
                required: true,
            );

            $result = $this->service->validateProperty('hello', $property, 'test.path');
            expect($result)->toBe('hello');
        });

        test('validates integer properties', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'integer',
                required: true,
            );

            $result = $this->service->validateProperty(42, $property, 'test.path');
            expect($result)->toBe(42);
        });

        test('validates boolean properties', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'boolean',
                required: true,
            );

            $result = $this->service->validateProperty(true, $property, 'test.path');
            expect($result)->toBe(true);
        });

        test('validates enum properties', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'string',
                required: true,
                enum: ['red', 'green', 'blue'],
            );

            $result = $this->service->validateProperty('green', $property, 'test.path');
            expect($result)->toBe('green');
        });

        test('throws exception for invalid enum value', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'string',
                required: true,
                enum: ['red', 'green', 'blue'],
            );

            $this->service->validateProperty('yellow', $property, 'test.path');
        })->throws(SerializationException::class, 'Invalid item type');

        test('throws exception for type mismatch', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'integer',
                required: true,
            );

            $this->service->validateProperty('not an integer', $property, 'test.path');
        })->throws(SerializationException::class, 'Invalid item type');

        test('validates null values', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'null',
                required: true,
            );

            $result = $this->service->validateProperty(null, $property, 'test.path');
            expect($result)->toBeNull();
        });

        test('validates object properties', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'object',
                required: true,
            );

            // Test with stdClass object
            $obj = new stdClass;
            $result = $this->service->validateProperty($obj, $property, 'test.path');
            expect($result)->toBe($obj);

            // Test with associative array
            $array = ['key' => 'value'];
            $result = $this->service->validateProperty($array, $property, 'test.path');
            expect($result)->toBe($array);

            // Test with empty array (valid for empty object)
            $empty = [];
            $result = $this->service->validateProperty($empty, $property, 'test.path');
            expect($result)->toBe($empty);
        });

        test('validates number properties', function (): void {
            $property = new SchemaProperty(
                name: 'test',
                type: 'number',
                required: true,
            );

            // Test with float
            $result = $this->service->validateProperty(3.14, $property, 'test.path');
            expect($result)->toBe(3.14);

            // Test with integer (valid for number type)
            $result = $this->service->validateProperty(42, $property, 'test.path');
            expect($result)->toBe(42);
        });

        test('accepts an integer-keyed array for a map property', function (): void {
            $property = new SchemaProperty(name: 'context', type: 'object', format: 'map');

            expect($this->service->validateProperty([1 => 'a', 2 => 'b'], $property, 'Assertion.context'))
                ->toBe([1 => 'a', 2 => 'b']);
        });

        test('refuses an integer-keyed array for an object property without the map format', function (): void {
            $property = new SchemaProperty(name: 'context', type: 'object');

            $this->service->validateProperty([1 => 'a', 2 => 'b'], $property, 'Assertion.context');
        })->throws(
            SerializationException::class,
            'Invalid item type for context in Assertion: expected object, got array',
        );
    });

    describe('registerSchema()', function (): void {
        test('registers a schema', function (): void {
            $schema = $this->createStub(SchemaInterface::class);
            $schema->method('getClassName')->willReturn('TestClass');

            $result = $this->service->registerSchema($schema);

            expect($result)->toBe($this->service);
            expect($this->service->hasSchema('TestClass'))->toBeTrue();
        });

        test('allows method chaining', function (): void {
            $schema1 = $this->createStub(SchemaInterface::class);
            $schema1->method('getClassName')->willReturn('Class1');

            $schema2 = $this->createStub(SchemaInterface::class);
            $schema2->method('getClassName')->willReturn('Class2');

            $this->service
                ->registerSchema($schema1)
                ->registerSchema($schema2);

            expect($this->service->hasSchema('Class1'))->toBeTrue();
            expect($this->service->hasSchema('Class2'))->toBeTrue();
        });
    });

    describe('hasSchema()', function (): void {
        test('returns true for registered schema', function (): void {
            $schema = $this->createStub(SchemaInterface::class);
            $schema->method('getClassName')->willReturn('TestClass');

            $this->service->registerSchema($schema);

            expect($this->service->hasSchema('TestClass'))->toBeTrue();
        });

        test('returns false for unregistered schema', function (): void {
            expect($this->service->hasSchema('UnknownClass'))->toBeFalse();
        });
    });

    describe('InvalidItemType messages', function (): void {
        beforeEach(function (): void {
            $this->messageOf = static function (callable $validate): string {
                try {
                    $validate();
                } catch (SerializationException $exception) {
                    expect($exception->kind())->toBe(SerializationError::InvalidItemType);
                    expect($exception->getMessage())->not->toContain('%');

                    return $exception->getMessage();
                }

                throw new RuntimeException('The validation did not fail.');
            };

            $this->service->registerSchema(new Schema('ItemClass', [
                new SchemaProperty(name: 'id', type: 'integer', required: true),
            ]));
            $this->service->registerSchema(new Schema('TestClass', [
                new SchemaProperty(name: 'name', type: 'string', required: true),
                new SchemaProperty(name: 'child', type: 'object', className: 'ItemClass'),
                new SchemaProperty(
                    name: 'items',
                    type: 'array',
                    items: ['type' => 'object', 'className' => 'ItemClass'],
                ),
                new SchemaProperty(name: 'tags', type: 'array', items: ['type' => 'string']),
            ]));
        });

        test('data that is not an array names the class', function (): void {
            $message = ($this->messageOf)(fn () => $this->service->validate('text', 'TestClass'));

            expect($message)->toBe('Invalid item type for TestClass in TestClass: expected array, got string');
        });

        test('a missing required property names the property and the class', function (): void {
            $message = ($this->messageOf)(fn () => $this->service->validate([], 'TestClass'));

            expect($message)->toBe('Invalid item type for name in TestClass: expected string, got null');
        });

        test('a property of the wrong type names the property and the class', function (): void {
            $message = ($this->messageOf)(fn () => $this->service->validate(['name' => 42], 'TestClass'));

            expect($message)->toBe('Invalid item type for name in TestClass: expected string, got int');
        });

        test('a nested object with a wrong property names the nested property and its class', function (): void {
            $message = ($this->messageOf)(
                fn () => $this->service->validate(['name' => 'anne', 'child' => ['id' => 'one']], 'TestClass'),
            );

            expect($message)->toBe('Invalid item type for id in ItemClass: expected integer, got string');
        });

        test('an object property that is not an array names the property and the class', function (): void {
            $message = ($this->messageOf)(
                fn () => $this->service->validate(['name' => 'anne', 'child' => new stdClass], 'TestClass'),
            );

            expect($message)
                ->toBe('Invalid item type for child in TestClass: expected array (for object), got stdClass');
        });

        test('an object in a list that is not an array names its index and the class', function (): void {
            $message = ($this->messageOf)(
                fn () => $this->service->validate(['name' => 'anne', 'items' => [['id' => 1], 'text']], 'TestClass'),
            );

            expect($message)
                ->toBe('Invalid item type for items[1] in TestClass: expected array (for object), got string');
        });

        test('a list item of the wrong type names its index and the class', function (): void {
            $message = ($this->messageOf)(
                fn () => $this->service->validate(['name' => 'anne', 'tags' => ['first', 2]], 'TestClass'),
            );

            expect($message)->toBe('Invalid item type for tags[1] in TestClass: expected string, got int');
        });

        test('an object in a JSON object sent where a list is expected names its key and the class', function (): void {
            $data = json_decode('{"name": "anne", "items": {"first": {"id": 1}, "second": "text"}}', true);

            $message = ($this->messageOf)(fn () => $this->service->validate($data, 'TestClass'));

            expect($message)
                ->toBe('Invalid item type for items[second] in TestClass: expected array (for object), got string');
        });

        test('an item of the wrong type in a JSON object sent as a list names its key', function (): void {
            $data = json_decode('{"name": "anne", "tags": {"first": "a", "second": 2}}', true);

            $message = ($this->messageOf)(fn () => $this->service->validate($data, 'TestClass'));

            expect($message)->toBe('Invalid item type for tags[second] in TestClass: expected string, got int');
        });

        test('a key holding control characters is escaped', function (): void {
            $data = ['name' => 'anne', 'tags' => ["first\nforged" => 2]];

            try {
                $this->service->validate($data, 'TestClass');
            } catch (SerializationException $exception) {
            }

            expect($exception ?? null)->toBeInstanceOf(SerializationException::class);
            expect($exception->context()['path'])->toBe('TestClass.tags[first%0Aforged]');
            expect($exception->context()['property'])->toBe('tags[first%0Aforged]');
            expect($exception->getMessage())->toContain('tags[first%0Aforged]')->not->toContain("\n");
        });

        test('a property validated on its own names its path', function (): void {
            $property = new SchemaProperty(name: 'region', type: 'string');

            $message = ($this->messageOf)(fn () => $this->service->validateProperty(42, $property, 'Condition.region'));

            expect($message)->toBe('Invalid item type for region in Condition: expected string, got int');
        });
    });
});
