<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models;

use OpenFGA\Exceptions\{ClientException, ErrorText};
use OpenFGA\Models\Collections\ConditionParameters;
use OpenFGA\Models\{Condition, ConditionParameter, RelationshipCondition, TupleKey, TupleKeyInterface};
use OpenFGA\Models\Enums\TypeName;
use OpenFGA\Schemas\SchemaInterface;

use function OpenFGA\tuple;
use function strlen;

describe('TupleKey Model', function (): void {
    test('implements TupleKeyInterface', function (): void {
        $tupleKey = new TupleKey(
            user: 'user:anne',
            relation: 'viewer',
            object: 'document:roadmap',
        );

        expect($tupleKey)->toBeInstanceOf(TupleKeyInterface::class);
    });

    test('constructs with required parameters only', function (): void {
        $tupleKey = new TupleKey(
            user: 'user:anne',
            relation: 'viewer',
            object: 'document:roadmap',
        );

        expect($tupleKey->getUser())->toBe('user:anne');
        expect($tupleKey->getRelation())->toBe('viewer');
        expect($tupleKey->getObject())->toBe('document:roadmap');
        expect($tupleKey->getCondition())->toBeNull();
    });

    test('constructs with condition', function (): void {
        $param = new ConditionParameter(typeName: TypeName::STRING);
        $params = new ConditionParameters(['region' => $param]);
        $condition = new Condition(name: 'inRegion', expression: 'params.region == "us-east"', parameters: $params);

        $tupleKey = new TupleKey(
            user: 'user:anne',
            relation: 'viewer',
            object: 'document:roadmap',
            condition: $condition,
        );

        expect($tupleKey->getUser())->toBe('user:anne');
        expect($tupleKey->getRelation())->toBe('viewer');
        expect($tupleKey->getObject())->toBe('document:roadmap');
        expect($tupleKey->getCondition())->toBe($condition);
    });

    test('serializes to JSON without condition', function (): void {
        $tupleKey = new TupleKey(
            user: 'user:anne',
            relation: 'viewer',
            object: 'document:roadmap',
        );

        $json = $tupleKey->jsonSerialize();

        expect($json)->toBe([
            'user' => 'user:anne',
            'relation' => 'viewer',
            'object' => 'document:roadmap',
        ]);
        expect($json)->not->toHaveKey('condition');
    });

    test('serializes to JSON with condition', function (): void {
        $param = new ConditionParameter(typeName: TypeName::STRING);
        $params = new ConditionParameters(['region' => $param]);
        $condition = new Condition(name: 'inRegion', expression: 'params.region == "us-east"', parameters: $params);

        $tupleKey = new TupleKey(
            user: 'user:anne',
            relation: 'viewer',
            object: 'document:roadmap',
            condition: $condition,
        );

        $json = $tupleKey->jsonSerialize();

        expect($json)->toHaveKeys(['user', 'relation', 'object', 'condition']);
        expect($json['condition'])->toBe(['name' => 'inRegion']);
    });

    test('a Condition written for 1.6.1 still works on a tuple and is sent without an expression', function (): void {
        $key = tuple('user:anne', 'viewer', 'document:1', new Condition(
            name: 'in_region',
            expression: '',
            context: ['allowed' => ['us']],
        ));

        expect($key->jsonSerialize()['condition'])->toBe(['name' => 'in_region', 'context' => ['allowed' => ['us']]]);
    });

    test('constructs with a RelationshipCondition', function (): void {
        $condition = new RelationshipCondition('in_region', ['allowed' => ['us']]);

        expect((new TupleKey('user:anne', 'viewer', 'document:1', $condition))->getCondition())->toBe($condition);
    });

    test('a condition\'s context is always sent as an object', function (array $context, string $json): void {
        $key = new TupleKey('user:anne', 'viewer', 'document:1', new RelationshipCondition('in_region', $context));

        expect(json_encode($key))->toContain('"condition":{"name":"in_region","context":' . $json . '}');
    })->with([
        'empty' => [[], '{}'],
        'numeric keys' => [['us', 'ca'], '{"0":"us","1":"ca"}'],
        'named keys' => [['allowed' => ['us']], '{"allowed":["us"]}'],
    ]);

    test('handles wildcard users', function (): void {
        $tupleKey = new TupleKey(
            user: 'user:*',
            relation: 'viewer',
            object: 'document:public',
        );

        expect($tupleKey->getUser())->toBe('user:*');
    });

    test('handles userset references', function (): void {
        $tupleKey = new TupleKey(
            user: 'group:engineering#member',
            relation: 'viewer',
            object: 'document:roadmap',
        );

        expect($tupleKey->getUser())->toBe('group:engineering#member');
    });

    test('handles complex object identifiers', function (): void {
        $tupleKey = new TupleKey(
            user: 'user:anne',
            relation: 'viewer',
            object: 'document:2023/Q4/financial-report.pdf',
        );

        expect($tupleKey->getObject())->toBe('document:2023/Q4/financial-report.pdf');
    });

    test('returns schema instance', function (): void {
        $schema = TupleKey::schema();

        expect($schema)->toBeInstanceOf(SchemaInterface::class);
        expect($schema->getClassName())->toBe(TupleKey::class);

        $properties = $schema->getProperties();
        expect($properties)->toHaveCount(4);

        $propertyNames = array_keys($properties);
        expect($propertyNames)->toBe(['user', 'relation', 'object', 'condition']);
    });

    test('schema properties have correct types', function (): void {
        $schema = TupleKey::schema();
        $properties = $schema->getProperties();

        $userProp = $properties['user'];
        expect($userProp->name)->toBe('user');
        expect($userProp->type)->toBe('string');
        expect($userProp->required)->toBe(true);

        $relationProp = $properties['relation'];
        expect($relationProp->name)->toBe('relation');
        expect($relationProp->type)->toBe('string');
        expect($relationProp->required)->toBe(true);

        $objectProp = $properties['object'];
        expect($objectProp->name)->toBe('object');
        expect($objectProp->type)->toBe('string');
        expect($objectProp->required)->toBe(true);

        $conditionProp = $properties['condition'];
        expect($conditionProp->name)->toBe('condition');
        expect($conditionProp->type)->toBe('object');
        expect($conditionProp->className)->toBe(RelationshipCondition::class);
        expect($conditionProp->required)->toBe(false);
    });

    test('schema is cached', function (): void {
        $schema1 = TupleKey::schema();
        $schema2 = TupleKey::schema();

        expect($schema1)->toBe($schema2);
    });

    test('handles empty strings', function (): void {
        $tupleKey = new TupleKey(
            user: '',
            relation: '',
            object: '',
        );

        expect($tupleKey->getUser())->toBe('');
        expect($tupleKey->getRelation())->toBe('');
        expect($tupleKey->getObject())->toBe('');
    });

    test('preserves whitespace in values', function (): void {
        $tupleKey = new TupleKey(
            user: '  user:anne  ',
            relation: '  viewer  ',
            object: '  document:roadmap  ',
        );

        expect($tupleKey->getUser())->toBe('  user:anne  ');
        expect($tupleKey->getRelation())->toBe('  viewer  ');
        expect($tupleKey->getObject())->toBe('  document:roadmap  ');
    });

    test('rejects user identifiers with internal whitespace', function (): void {
        expect(fn () => new TupleKey(
            user: 'user:alice smith',
            relation: 'viewer',
            object: 'document:roadmap',
        ))->toThrow(ClientException::class, 'identifiers cannot contain whitespace');
    });

    test('rejects object identifiers with internal whitespace', function (): void {
        expect(fn () => new TupleKey(
            user: 'user:alice',
            relation: 'viewer',
            object: 'document:my document',
        ))->toThrow(ClientException::class, 'identifiers cannot contain whitespace');
    });

    test('quotes an ordinary identifier with whitespace as it is', function (string $user, string $object, string $quoted): void {
        expect(fn () => new TupleKey(user: $user, relation: 'viewer', object: $object))->toThrow(
            ClientException::class,
            'Invalid identifier format: identifiers cannot contain whitespace. Found in ' . $quoted,
        );
    })->with([
        'user' => ['user:alice smith', 'document:roadmap', 'user:alice smith'],
        'object' => ['user:alice', 'document:my résumé', 'document:my résumé'],
    ]);

    test('cuts a long identifier and escapes its control characters in the error', function (string $user, string $object, string $type): void {
        $create = fn () => new TupleKey(user: $user, relation: 'viewer', object: $object);

        expect($create)->toThrow(function (ClientException $exception) use ($type): void {
            $prefix = 'Invalid identifier format: identifiers cannot contain whitespace. Found in ';
            $message = $exception->getMessage();

            expect($message)->toStartWith($prefix . $type . ':a%0Aforged %1B[31mred');
            expect(strlen($message))->toBe(strlen($prefix) + ErrorText::MAX_BYTES);
            expect($message)->not->toMatch('/[\x00-\x1F\x7F]/');
        });
    })->with([
        'user' => ["user:a\nforged \x1B[31mred" . str_repeat('x', 20_000), 'document:roadmap', 'user'],
        'object' => ['user:alice', "document:a\nforged \x1B[31mred" . str_repeat('x', 20_000), 'document'],
    ]);
});
