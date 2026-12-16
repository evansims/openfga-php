<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models\Collections;

use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\{Language, Messages};
use OpenFGA\Models\Collections\{ConditionGenericTypes, ConditionParameters, ConditionParametersInterface};
use OpenFGA\Models\ConditionParameter;
use OpenFGA\Models\Enums\TypeName;
use OpenFGA\Schemas\CollectionSchemaInterface;
use stdClass;

use function OpenFGA\trans;

describe('ConditionParameters Collection', function (): void {
    test('implements interface', function (): void {
        $collection = new ConditionParameters([]);

        expect($collection)->toBeInstanceOf(ConditionParametersInterface::class);
    });

    test('creates empty', function (): void {
        $collection = new ConditionParameters([]);

        expect($collection->count())->toBe(0);
        expect($collection->isEmpty())->toBe(true);
        expect($collection->toArray())->toBe([]);
    });

    test('creates with single parameter', function (): void {
        $param = new ConditionParameter(typeName: TypeName::STRING);
        $collection = new ConditionParameters(['region' => $param]);

        expect($collection->count())->toBe(1);
        expect($collection->isEmpty())->toBe(false);
        expect($collection->get('region'))->toBe($param);
    });

    test('creates with multiple parameters', function (): void {
        $param1 = new ConditionParameter(typeName: TypeName::STRING);
        $param2 = new ConditionParameter(typeName: TypeName::INT);
        $param3 = new ConditionParameter(typeName: TypeName::BOOL);

        $collection = new ConditionParameters(['region' => $param1, 'age' => $param2, 'verified' => $param3]);

        expect($collection->count())->toBe(3);
        expect($collection->get('region'))->toBe($param1);
        expect($collection->get('age'))->toBe($param2);
        expect($collection->get('verified'))->toBe($param3);
    });

    test('adds parameters to collection', function (): void {
        $collection = new ConditionParameters([]);

        $param1 = new ConditionParameter(typeName: TypeName::STRING);
        $collection->add('region', $param1);

        expect($collection->count())->toBe(1);
        expect($collection->get('region'))->toBe($param1);

        $param2 = new ConditionParameter(typeName: TypeName::INT);
        $collection->add('age', $param2);

        expect($collection->count())->toBe(2);
        expect($collection->get('age'))->toBe($param2);
    });

    test('iterates over collection', function (): void {
        $param1 = new ConditionParameter(typeName: TypeName::STRING);
        $param2 = new ConditionParameter(typeName: TypeName::INT);
        $collection = new ConditionParameters(['region' => $param1, 'age' => $param2]);

        $items = [];

        foreach ($collection as $name => $param) {
            $items[$name] = $param;
        }

        expect($items)->toBe(['region' => $param1, 'age' => $param2]);
    });

    test('accesses parameters by array notation', function (): void {
        $param1 = new ConditionParameter(typeName: TypeName::STRING);
        $param2 = new ConditionParameter(typeName: TypeName::INT);
        $collection = new ConditionParameters(['region' => $param1, 'age' => $param2]);

        expect($collection['region'])->toBe($param1);
        expect($collection['age'])->toBe($param2);
        expect(isset($collection['region']))->toBe(true);
        expect(isset($collection['country']))->toBe(false);
    });

    test('returns null for an unknown name', function (): void {
        $param = new ConditionParameter(typeName: TypeName::STRING);
        $collection = new ConditionParameters(['region' => $param]);

        expect($collection->get('country'))->toBeNull();
        expect($collection['country'])->toBeNull();
    });

    test('jsonSerialize', function (): void {
        $param1 = new ConditionParameter(typeName: TypeName::STRING);
        $param2 = new ConditionParameter(typeName: TypeName::INT);
        $collection = new ConditionParameters(['region' => $param1, 'age' => $param2]);

        $json = $collection->jsonSerialize();

        expect($json)->toBe([
            'region' => ['type_name' => 'TYPE_NAME_STRING'],
            'age' => ['type_name' => 'TYPE_NAME_INT'],
        ]);
    });

    test('serializes empty collection to empty array', function (): void {
        $collection = new ConditionParameters([]);

        expect($collection->jsonSerialize())->toBe([]);
    });

    test('handles parameters with generic types', function (): void {
        $innerParam = new ConditionParameter(typeName: TypeName::STRING);
        $innerCollection = new ConditionGenericTypes([$innerParam]);

        $listParam = new ConditionParameter(
            typeName: TypeName::LIST,
            genericTypes: $innerCollection,
        );

        $collection = new ConditionParameters(['allowed' => $listParam]);

        expect($collection->count())->toBe(1);
        expect($collection->get('allowed')->getTypeName())->toBe(TypeName::LIST);
        expect($collection->get('allowed')->getGenericTypes())->toBe($innerCollection);
    });

    test('schema', function (): void {
        $schema = ConditionParameters::schema();

        expect($schema)->toBeInstanceOf(CollectionSchemaInterface::class);
        expect($schema->getClassName())->toBe(ConditionParameters::class);
        expect($schema->getItemType())->toBe(ConditionParameter::class);
    });

    test('preserves parameter order', function (): void {
        $types = [
            'name' => TypeName::STRING,
            'age' => TypeName::INT,
            'verified' => TypeName::BOOL,
            'score' => TypeName::DOUBLE,
            'joined' => TypeName::TIMESTAMP,
        ];

        $params = [];

        foreach ($types as $name => $type) {
            $params[$name] = new ConditionParameter(typeName: $type);
        }

        $collection = new ConditionParameters($params);

        expect(array_keys($collection->toArray()))->toBe(array_keys($types));

        foreach ($types as $name => $type) {
            expect($collection->get($name)->getTypeName())->toBe($type);
        }
    });

    test('toArray', function (): void {
        $param1 = new ConditionParameter(typeName: TypeName::STRING);
        $param2 = new ConditionParameter(typeName: TypeName::INT);
        $collection = new ConditionParameters(['region' => $param1, 'age' => $param2]);

        $array = $collection->toArray();

        expect($array)->toBe(['region' => $param1, 'age' => $param2]);
        expect($array)->toBeArray();
        expect($array)->toHaveCount(2);
    });

    test('throws on invalid type', function (): void {
        $collection = new ConditionParameters([]);

        $collection['region'] = new stdClass;
    })->throws(ClientException::class);

    test('iteration starts at the first parameter given', function (): void {
        $param1 = new ConditionParameter(typeName: TypeName::STRING);
        $param2 = new ConditionParameter(typeName: TypeName::INT);
        $param3 = new ConditionParameter(typeName: TypeName::BOOL);

        $collection = new ConditionParameters(['region' => $param1, 'age' => $param2, 'verified' => $param3]);
        $collection->rewind();

        expect($collection->key())->toBe('region');
        expect($collection->current())->toBe($param1);
    });

    test('an empty collection has no first parameter', function (): void {
        $collection = new ConditionParameters([]);
        $collection->rewind();

        expect($collection->valid())->toBeFalse();
    });

    test('a list of parameters is refused because a parameter needs a name', function (): void {
        $thrown = null;

        try {
            new ConditionParameters([new ConditionParameter(TypeName::STRING)]);
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->kind())->toBe(ClientError::Validation);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
        expect(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED, [], Language::English))
            ->toContain('needs a name');
        expect(fn () => new ConditionParameters([]))->not->toThrow(ClientException::class);
    });

    test('a numeric parameter name is refused', function (): void {
        $thrown = null;

        try {
            new ConditionParameters([
                'region' => new ConditionParameter(TypeName::STRING),
                '1' => new ConditionParameter(TypeName::INT),
            ]);
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
    });

    test('add() refuses a numeric parameter name', function (string $name): void {
        $collection = new ConditionParameters([]);
        $thrown = null;

        try {
            $collection->add($name, new ConditionParameter(TypeName::STRING));
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->kind())->toBe(ClientError::Validation);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
        expect($collection->isEmpty())->toBeTrue();
    })->with(['1', '0']);

    test('setting a parameter under a numeric name is refused', function (string $name): void {
        $collection = new ConditionParameters([]);
        $thrown = null;

        try {
            $collection[$name] = new ConditionParameter(TypeName::STRING);
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->kind())->toBe(ClientError::Validation);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
        expect($collection->isEmpty())->toBeTrue();
    })->with(['1', '0']);

    test('setting a parameter under an integer offset is refused', function (): void {
        $collection = new ConditionParameters([]);
        $thrown = null;

        try {
            $collection[1] = new ConditionParameter(TypeName::STRING);
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->kind())->toBe(ClientError::Validation);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
        expect($collection->isEmpty())->toBeTrue();
    });

    test('appending a parameter without a name is refused', function (): void {
        $collection = new ConditionParameters([]);
        $thrown = null;

        try {
            $collection[] = new ConditionParameter(TypeName::STRING);
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->kind())->toBe(ClientError::Validation);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
        expect($collection->isEmpty())->toBeTrue();
    });

    test('an empty parameter name is refused', function (): void {
        $thrown = null;

        try {
            new ConditionParameters(['' => new ConditionParameter(TypeName::STRING)]);
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->kind())->toBe(ClientError::Validation);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
    });

    test('add() refuses an empty parameter name', function (): void {
        $collection = new ConditionParameters([]);
        $thrown = null;

        try {
            $collection->add('', new ConditionParameter(TypeName::STRING));
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->kind())->toBe(ClientError::Validation);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
        expect($collection->isEmpty())->toBeTrue();
    });

    test('setting a parameter under an empty name is refused', function (): void {
        $collection = new ConditionParameters([]);
        $thrown = null;

        try {
            $collection[''] = new ConditionParameter(TypeName::STRING);
        } catch (ClientException $exception) {
            $thrown = $exception;
        }

        expect($thrown)->toBeInstanceOf(ClientException::class);
        expect($thrown->kind())->toBe(ClientError::Validation);
        expect($thrown->context()['message'])->toBe(trans(Messages::MODEL_CONDITION_PARAMETER_NAME_REQUIRED));
        expect($collection->isEmpty())->toBeTrue();
    });

    test('a parameter name that only looks numeric is kept', function (): void {
        $parameter = new ConditionParameter(TypeName::STRING);
        $collection = new ConditionParameters([]);
        $collection->add('01', $parameter);
        $collection['1.5'] = $parameter;

        expect(array_keys($collection->jsonSerialize()))->toBe(['01', '1.5']);
    });
});
