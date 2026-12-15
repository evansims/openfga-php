<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models;

use OpenFGA\Models\{CheckError, CheckErrorInterface};
use OpenFGA\Schemas\SchemaInterface;
use stdClass;

describe('CheckError Model', function (): void {
    test('holds the message and the codes it is given', function (): void {
        $error = new CheckError(
            message: "relation 'document#approver' not found",
            inputError: 'validation_error',
            internalError: 'internal_error',
        );

        expect($error->getMessage())->toBe("relation 'document#approver' not found");
        expect($error->getInputError())->toBe('validation_error');
        expect($error->getInternalError())->toBe('internal_error');
    });

    test('defaults every field to null', function (): void {
        $error = new CheckError;

        expect($error->getMessage())->toBeNull();
        expect($error->getInputError())->toBeNull();
        expect($error->getInternalError())->toBeNull();
    });

    test('implements CheckErrorInterface and names its API definition', function (): void {
        expect(new CheckError)->toBeInstanceOf(CheckErrorInterface::class);
        expect(CheckError::OPENAPI_MODEL)->toBe('CheckError');
    });

    test('reads the fields the server sends', function (): void {
        $error = CheckError::fromArray([
            'input_error' => 'validation_error',
            'message' => "relation 'document#approver' not found",
        ]);

        expect($error->getInputError())->toBe('validation_error');
        expect($error->getMessage())->toBe("relation 'document#approver' not found");
        expect($error->getInternalError())->toBeNull();
    });

    test('reads a field that is not a string as null', function (string $field, mixed $value): void {
        $error = CheckError::fromArray([$field => $value]);

        expect($error->getMessage())->toBeNull();
        expect($error->getInputError())->toBeNull();
        expect($error->getInternalError())->toBeNull();
    })->with([
        'message as an integer' => ['message', 42],
        'input_error as an array' => ['input_error', ['x']],
        'internal_error as null' => ['internal_error', null],
        'message as an object' => ['message', new stdClass],
    ]);

    test('reads a code that comes without a message', function (): void {
        $error = CheckError::fromArray(['input_error' => 'validation_error']);

        expect($error->getInputError())->toBe('validation_error');
        expect($error->getMessage())->toBeNull();
        expect($error->getInternalError())->toBeNull();
    });

    test('ignores a field the API does not define that holds an array, beside an input error', function (): void {
        $error = CheckError::fromArray(['input_error' => 'validation_error', 'details' => ['line' => 3]]);

        expect($error->getInputError())->toBe('validation_error');
        expect($error->getMessage())->toBeNull();
        expect($error->jsonSerialize())->toBe(['input_error' => 'validation_error']);
    });

    test('ignores a field the API does not define that holds a number, beside a message', function (): void {
        $error = CheckError::fromArray(['code' => 2000, 'message' => 'x']);

        expect($error->jsonSerialize())->toBe(['message' => 'x']);
    });

    test("serializes only the fields that are set, in the API's order", function (): void {
        $all = new CheckError(
            message: 'deadline exceeded',
            inputError: 'validation_error',
            internalError: 'internal_error',
        );
        $one = new CheckError(internalError: 'deadline_exceeded');

        expect($all->jsonSerialize())->toBe([
            'input_error' => 'validation_error',
            'internal_error' => 'internal_error',
            'message' => 'deadline exceeded',
        ]);
        expect($one->jsonSerialize())->toBe(['internal_error' => 'deadline_exceeded']);
        expect((new CheckError)->jsonSerialize())->toBe([]);
    });

    test('keeps an empty message when it serializes', function (): void {
        $error = new CheckError(message: '');

        expect($error->jsonSerialize())->toBe(['message' => '']);
        expect(CheckError::fromArray(['message' => ''])->getMessage())->toBe('');
    });

    test('declares three optional string properties in its schema', function (): void {
        $schema = CheckError::schema();

        expect($schema)->toBeInstanceOf(SchemaInterface::class);
        expect($schema->getClassName())->toBe(CheckError::class);

        $properties = $schema->getProperties();

        expect(array_keys($properties))->toBe(['input_error', 'internal_error', 'message']);

        foreach ($properties as $property) {
            expect($property->type)->toBe('string');
            expect($property->required)->toBeFalse();
        }

        expect(CheckError::schema())->toBe($schema);
    });
});
