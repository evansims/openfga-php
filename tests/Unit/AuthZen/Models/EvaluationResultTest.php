<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\AuthZen\Models;

use OpenFGA\AuthZen\Models\{EvaluationResult, EvaluationResultInterface};
use OpenFGA\Schemas\SchemaValidator;

describe('EvaluationResult model', function (): void {
    test('implements EvaluationResultInterface', function (): void {
        expect(new EvaluationResult(true))->toBeInstanceOf(EvaluationResultInterface::class);
    });

    test('returns the decision and context it was given', function (): void {
        $result = new EvaluationResult(false, ['reason' => 'not an owner']);

        expect($result->getDecision())->toBeFalse();
        expect($result->getContext())->toBe(['reason' => 'not an owner']);
    });

    test('has no context unless one is given', function (): void {
        expect((new EvaluationResult(true))->getContext())->toBeNull();
    });

    test('is sent as its decision alone when it has no context', function (): void {
        expect(json_encode(new EvaluationResult(true)))->toBe('{"decision":true}');
        expect(json_encode(new EvaluationResult(false)))->toBe('{"decision":false}');
    });

    test('an empty context is sent as an empty object', function (): void {
        expect(json_encode(new EvaluationResult(true, [])))->toBe('{"decision":true,"context":{}}');
    });

    test('its schema requires nothing and reads a missing decision as a denial', function (): void {
        $schema = EvaluationResult::schema();
        $properties = $schema->getProperties();

        expect($schema->getClassName())->toBe(EvaluationResult::class);
        expect(array_keys($properties))->toBe(['decision', 'context']);
        expect($properties['decision']->type)->toBe('boolean');
        expect($properties['decision']->required)->toBeFalse();
        expect($properties['decision']->default)->toBeFalse();
        expect($properties['context']->type)->toBe('object');
        expect($properties['context']->format)->toBe('map');
        expect($properties['context']->required)->toBeFalse();
    });

    test('its schema is cached', function (): void {
        expect(EvaluationResult::schema())->toBe(EvaluationResult::schema());
    });

    test('names the API model it implements', function (): void {
        expect(EvaluationResult::OPENAPI_MODEL)->toBe('EvaluationResponse');
    });

    test('reads the wire shape back into an equal result', function (): void {
        $validator = (new SchemaValidator)->registerSchema(EvaluationResult::schema());

        expect($validator->validateAndTransform(
            ['decision' => true, 'context' => ['reason' => 'owner']],
            EvaluationResult::class,
        ))->toEqual(new EvaluationResult(true, ['reason' => 'owner']));
        expect($validator->validateAndTransform(['decision' => false], EvaluationResult::class))
            ->toEqual(new EvaluationResult(false));
        expect($validator->validateAndTransform([], EvaluationResult::class))
            ->toEqual(new EvaluationResult(false));
    });
});
