<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Models\Collections;

use OpenFGA\Exceptions\{ClientError, ClientException};
use OpenFGA\{Language, Messages, Transformer};
use OpenFGA\Models\{AuthorizationModel, Condition, ConditionMetadata, ConditionParameter, SourceInfo};
use OpenFGA\Models\Collections\{ConditionGenericTypes, ConditionParameters, Conditions, ConditionsInterface};
use OpenFGA\Models\Enums\TypeName;
use OpenFGA\Schemas\{AuthorizationModelSchemas, CollectionSchemaInterface, SchemaInterface, SchemaValidator};
use RuntimeException;
use stdClass;

use function OpenFGA\trans;

describe('Conditions Collection', function (): void {
    test('implements interface', function (): void {
        $collection = new Conditions;

        expect($collection)->toBeInstanceOf(ConditionsInterface::class);
    });

    test('creates empty', function (): void {
        $collection = new Conditions;

        expect($collection->count())->toBe(0);
        expect($collection->isEmpty())->toBeTrue();
    });

    test('creates with array of conditions', function (): void {
        $condition1 = new Condition(
            name: 'condition1',
            expression: 'user.id == params.allowed_user',
            parameters: new ConditionParameters([
                'allowed_user' => new ConditionParameter(
                    typeName: TypeName::STRING,
                    genericTypes: new ConditionGenericTypes,
                ),
            ]),
        );

        $condition2 = new Condition(
            name: 'condition2',
            expression: 'user.department == params.department',
            parameters: new ConditionParameters([
                'department' => new ConditionParameter(typeName: TypeName::STRING),
            ]),
        );

        $collection = new Conditions([$condition1, $condition2]);

        expect($collection->count())->toBe(2);
        expect($collection->isEmpty())->toBeFalse();
    });

    test('adds conditions', function (): void {
        $collection = new Conditions;

        $condition = new Condition(
            name: 'is_owner',
            expression: 'user.id == resource.owner_id',
        );

        $collection->add($condition);

        expect($collection->count())->toBe(1);
        expect($collection->get(0))->toBe($condition);
    });

    test('checks if condition exists at index', function (): void {
        $condition = new Condition(
            name: 'time_based',
            expression: 'request.timestamp < params.expiry',
            parameters: new ConditionParameters([
                'expiry' => new ConditionParameter(typeName: TypeName::TIMESTAMP),
            ]),
        );

        $collection = new Conditions([$condition]);

        expect(isset($collection[0]))->toBeTrue();
        expect(isset($collection[1]))->toBeFalse();
    });

    test('iterates over conditions', function (): void {
        $condition1 = new Condition(name: 'cond1', expression: 'expr1');
        $condition2 = new Condition(name: 'cond2', expression: 'expr2');
        $condition3 = new Condition(name: 'cond3', expression: 'expr3');

        $collection = new Conditions([$condition1, $condition2, $condition3]);

        $names = [];
        $indices = [];

        foreach ($collection as $index => $condition) {
            $indices[] = $index;
            $names[] = $condition->getName();
        }

        expect($indices)->toBe([0, 1, 2]);
        expect($names)->toBe(['cond1', 'cond2', 'cond3']);
    });

    test('toArray', function (): void {
        $condition1 = new Condition(name: 'cond1', expression: 'expr1');
        $condition2 = new Condition(name: 'cond2', expression: 'expr2');

        $collection = new Conditions([$condition1, $condition2]);

        $array = $collection->toArray();

        expect($array)->toBeArray();
        expect($array)->toHaveCount(2);
        expect($array[0])->toBe($condition1);
        expect($array[1])->toBe($condition2);
    });

    test('jsonSerialize', function (): void {
        $condition = new Condition(
            name: 'ip_check',
            expression: 'user.ip_address in params.allowed_ips',
            parameters: new ConditionParameters([
                'allowed_ips' => new ConditionParameter(
                    typeName: TypeName::LIST,
                    genericTypes: new ConditionGenericTypes([
                        new ConditionParameter(typeName: TypeName::STRING),
                    ]),
                ),
            ]),
        );

        $collection = new Conditions([$condition]);
        $json = $collection->jsonSerialize();

        expect($json)->toBeArray();
        expect($json)->toHaveCount(1);
        expect($json['ip_check'])->toHaveKey('name');
        expect($json['ip_check']['name'])->toBe('ip_check');
    });

    test('schema', function (): void {
        $schema = Conditions::schema();

        expect($schema)->toBeInstanceOf(SchemaInterface::class);
        expect($schema)->toBeInstanceOf(CollectionSchemaInterface::class);
        expect($schema->getClassName())->toBe(Conditions::class);
    });

    test('schema is cached', function (): void {
        $schema1 = Conditions::schema();
        $schema2 = Conditions::schema();

        expect($schema1)->toBeInstanceOf(CollectionSchemaInterface::class);
        expect($schema2)->toBeInstanceOf(CollectionSchemaInterface::class);
    });

    test('handles complex authorization conditions', function (): void {
        $conditions = new Conditions([
            new Condition(
                name: 'business_hours',
                expression: 'request.hour >= 9 && request.hour < 17',
            ),
            new Condition(
                name: 'geo_restriction',
                expression: 'user.country in params.allowed_countries',
                parameters: new ConditionParameters([
                    'allowed_countries' => new ConditionParameter(
                        typeName: TypeName::LIST,
                        genericTypes: new ConditionGenericTypes([
                            new ConditionParameter(typeName: TypeName::STRING),
                        ]),
                    ),
                ]),
            ),
            new Condition(
                name: 'same_department',
                expression: 'user.department == resource.department',
            ),
            new Condition(
                name: 'admin_or_owner',
                expression: 'user.role == "admin" || user.id == resource.owner_id',
            ),
        ]);

        expect($conditions->count())->toBe(4);

        // Check conditions by name
        $conditionNames = [];

        foreach ($conditions as $condition) {
            $conditionNames[] = $condition->getName();
        }

        expect($conditionNames)->toBe([
            'business_hours',
            'geo_restriction',
            'same_department',
            'admin_or_owner',
        ]);
    });

    test('supports condition metadata', function (): void {
        $sourceInfo = new SourceInfo(file: 'policy.yaml');
        $metadata = new ConditionMetadata(
            module: 'auth_conditions',
            sourceInfo: $sourceInfo,
        );

        $condition = new Condition(
            name: 'premium_feature',
            expression: 'user.subscription_level == "premium"',
            metadata: $metadata,
        );

        $collection = new Conditions([$condition]);

        $retrieved = $collection->get(0);
        expect($retrieved->getMetadata())->toBe($metadata);
        expect($retrieved->getMetadata()->getModule())->toBe('auth_conditions');
    });

    test('filters conditions by parameter types', function (): void {
        $collection = new Conditions([
            new Condition(
                name: 'string_check',
                expression: 'user.name == params.expected_name',
                parameters: new ConditionParameters([
                    'expected_name' => new ConditionParameter(typeName: TypeName::STRING),
                ]),
            ),
            new Condition(
                name: 'age_check',
                expression: 'user.age >= params.min_age',
                parameters: new ConditionParameters([
                    'min_age' => new ConditionParameter(typeName: TypeName::INT),
                ]),
            ),
            new Condition(
                name: 'always_true',
                expression: 'true',
            ),
        ]);

        // Find conditions with string parameters
        $withStringParams = [];

        foreach ($collection as $index => $condition) {
            if (null !== $condition->getParameters()) {
                foreach ($condition->getParameters() as $param) {
                    if (TypeName::STRING === $param->getTypeName()) {
                        $withStringParams[] = $index;

                        break;
                    }
                }
            }
        }

        expect($withStringParams)->toBe([0]);
    });

    test('handles empty collection edge cases', function (): void {
        $collection = new Conditions;

        expect($collection->isEmpty())->toBeTrue();
        expect($collection->toArray())->toBe([]);
        expect($collection->jsonSerialize())->toBe([]);

        // Test iteration on empty collection
        $count = 0;

        foreach ($collection as $item) {
            ++$count;
        }
        expect($count)->toBe(0);

        // Test get on empty collection
        expect($collection->get(0))->toBeNull();
    });

    test('sends a model\'s conditions as a map keyed by condition name', function (): void {
        $conditions = new Conditions([
            new Condition(name: 'in_region', expression: 'region in allowed', parameters: new ConditionParameters([
                'region' => new ConditionParameter(TypeName::STRING),
                'allowed' => new ConditionParameter(TypeName::LIST, new ConditionGenericTypes([
                    new ConditionParameter(TypeName::STRING),
                ])),
            ])),
        ]);

        expect(json_encode($conditions))->toBe(
            '{"in_region":{"name":"in_region","expression":"region in allowed","parameters":{'
            . '"region":{"type_name":"TYPE_NAME_STRING"},'
            . '"allowed":{"type_name":"TYPE_NAME_LIST","generic_types":[{"type_name":"TYPE_NAME_STRING"}]}}}}',
        );
    });

    describe('condition names', function (): void {
        beforeEach(function (): void {
            $this->refusalOf = static function (callable $change): ClientException {
                try {
                    $change();
                } catch (ClientException $exception) {
                    expect($exception->kind())->toBe(ClientError::Validation);

                    return $exception;
                }

                throw new RuntimeException('The condition was not refused.');
            };

            $this->duplicateMessage = trans(Messages::MODEL_DUPLICATE_CONDITION, ['condition' => 'in_region']);
        });

        test('refuses two conditions with the same name', function (): void {
            $exception = ($this->refusalOf)(static fn () => new Conditions([
                new Condition(name: 'in_region', expression: 'region == "us"'),
                new Condition(name: 'in_allowed_ip_range', expression: 'user_ip.in_cidr(cidr)'),
                new Condition(name: 'in_region', expression: 'region in allowed'),
            ]));

            expect($exception->getMessage())->toBe($this->duplicateMessage);
            expect(trans(Messages::MODEL_DUPLICATE_CONDITION, ['condition' => 'in_region'], Language::English))
                ->toBe('A model cannot define the condition in_region more than once.');
        });

        test('add() refuses a condition whose name it already holds', function (): void {
            $conditions = new Conditions([new Condition(name: 'in_region', expression: 'region == "us"')]);

            $exception = ($this->refusalOf)(
                static fn () => $conditions->add(new Condition(name: 'in_region', expression: 'region in allowed')),
            );

            expect($exception->getMessage())->toBe($this->duplicateMessage);
            expect($conditions->count())->toBe(1);
            expect($conditions->first()->getExpression())->toBe('region == "us"');
        });

        test('withItems() refuses a condition whose name it already holds', function (): void {
            $conditions = new Conditions([new Condition(name: 'in_region', expression: 'region == "us"')]);

            $exception = ($this->refusalOf)(static fn () => $conditions->withItems(
                new Condition(name: 'in_region', expression: 'region in allowed'),
            ));

            expect($exception->getMessage())->toBe($this->duplicateMessage);
            expect($conditions->count())->toBe(1);
        });

        test('appending a condition whose name it already holds is refused', function (): void {
            $conditions = new Conditions([new Condition(name: 'in_region', expression: 'region == "us"')]);

            $exception = ($this->refusalOf)(static function () use ($conditions): void {
                $conditions[] = new Condition(name: 'in_region', expression: 'region in allowed');
            });

            expect($exception->getMessage())->toBe($this->duplicateMessage);
            expect($conditions->count())->toBe(1);
        });

        test('setting a condition at another index with a name it already holds is refused', function (): void {
            $conditions = new Conditions([
                new Condition(name: 'in_region', expression: 'region == "us"'),
                new Condition(name: 'in_allowed_ip_range', expression: 'user_ip.in_cidr(cidr)'),
            ]);

            $exception = ($this->refusalOf)(static function () use ($conditions): void {
                $conditions[1] = new Condition(name: 'in_region', expression: 'region in allowed');
            });

            expect($exception->getMessage())->toBe($this->duplicateMessage);
            expect($conditions->get(1)->getName())->toBe('in_allowed_ip_range');
        });

        test('replacing a condition at its own index with one of the same name is allowed', function (): void {
            $conditions = new Conditions([
                new Condition(name: 'in_region', expression: 'region == "us"'),
                new Condition(name: 'in_allowed_ip_range', expression: 'user_ip.in_cidr(cidr)'),
            ]);

            $conditions[0] = new Condition(name: 'in_region', expression: 'region in allowed');

            expect($conditions->count())->toBe(2);
            expect($conditions->get(0)->getExpression())->toBe('region in allowed');
            expect(array_keys($conditions->jsonSerialize()))->toBe(['in_region', 'in_allowed_ip_range']);
        });

        test('a name is free again once its condition is gone', function (callable $change): void {
            $conditions = new Conditions([
                new Condition(name: 'in_region', expression: 'region == "us"'),
                new Condition(name: 'in_allowed_ip_range', expression: 'user_ip.in_cidr(cidr)'),
            ]);

            $change($conditions);
            $conditions->add(new Condition(name: 'in_region', expression: 'region in allowed'));

            expect($conditions->jsonSerialize()['in_region']['expression'])->toBe('region in allowed');
        })->with([
            'unset by index' => [static function (Conditions $conditions): void {
                unset($conditions[0]);
            }],
            'unset by an index given as a string' => [static function (Conditions $conditions): void {
                unset($conditions['0']);
            }],
            'replaced by another name' => [static function (Conditions $conditions): void {
                $conditions[0] = new Condition(name: 'in_office_hours', expression: 'hour < 18');
            }],
            'replaced through an index PHP casts to an integer' => [static function (Conditions $conditions): void {
                $conditions[false] = new Condition(name: 'in_office_hours', expression: 'hour < 18');
            }],
            'cleared' => [static fn (Conditions $conditions) => $conditions->clear()],
            'cleared before an unset' => [static function (Conditions $conditions): void {
                $conditions->clear();
                unset($conditions[0]);
            }],
        ]);

        test('a name still held is refused after the conditions around it change', function (callable $change): void {
            $conditions = new Conditions([
                new Condition(name: 'in_office_hours', expression: 'hour < 18'),
                new Condition(name: 'in_region', expression: 'region == "us"'),
            ]);

            $change($conditions);

            $exception = ($this->refusalOf)(
                static fn () => $conditions->add(new Condition(name: 'in_region', expression: 'region in allowed')),
            );

            expect($exception->getMessage())->toBe($this->duplicateMessage);
        })->with([
            'nothing' => [static fn () => null],
            'another unset' => [static function (Conditions $conditions): void {
                unset($conditions[0]);
            }],
            'an unset of an index it does not hold' => [static function (Conditions $conditions): void {
                unset($conditions[9]);
            }],
            'another replaced' => [static function (Conditions $conditions): void {
                $conditions[0] = new Condition(name: 'in_allowed_ip_range', expression: 'user_ip.in_cidr(cidr)');
            }],
            'replaced by one of its own name' => [static function (Conditions $conditions): void {
                $conditions[1] = new Condition(name: 'in_region', expression: 'region == "fr"');
            }],
            'a replacement that is refused for its type' => [static function (Conditions $conditions): void {
                try {
                    $conditions[1] = new stdClass;
                } catch (ClientException) {
                }
            }],
        ]);

        test('a copy made by withItems() keeps its own names', function (): void {
            $conditions = new Conditions([new Condition(name: 'in_region', expression: 'region == "us"')]);
            $copy = $conditions->withItems(new Condition(name: 'in_office_hours', expression: 'hour < 18'));

            $conditions->add(new Condition(name: 'in_office_hours', expression: 'hour < 12'));
            unset($copy[0]);
            $copy->add(new Condition(name: 'in_region', expression: 'region in allowed'));

            expect(array_keys($conditions->jsonSerialize()))->toBe(['in_region', 'in_office_hours']);
            expect(array_keys($copy->jsonSerialize()))->toBe(['in_office_hours', 'in_region']);
        });

        test('names made only of digits are told apart', function (): void {
            $conditions = new Conditions([new Condition(name: '42', expression: 'true')]);
            $conditions->add(new Condition(name: '042', expression: 'true'));

            $exception = ($this->refusalOf)(
                static fn () => $conditions->add(new Condition(name: '42', expression: 'false')),
            );

            expect($exception->getMessage())->toBe(trans(Messages::MODEL_DUPLICATE_CONDITION, ['condition' => '42']));
            expect($conditions->count())->toBe(2);
        });

        test('a model read from the server keeps each of its conditions', function (): void {
            $data = json_decode(<<<'JSON'
                {
                    "id": "01JCONDITIONS0000000000000",
                    "schema_version": "1.1",
                    "type_definitions": [{"type": "user", "relations": {}}],
                    "conditions": {
                        "in_region": {
                            "name": "in_region",
                            "expression": "region == \"us\"",
                            "parameters": {"region": {"type_name": "TYPE_NAME_STRING"}}
                        },
                        "is_open": {
                            "name": "is_open",
                            "expression": "open",
                            "parameters": {"open": {"type_name": "TYPE_NAME_BOOL"}}
                        }
                    }
                }
                JSON, true);

            $model = AuthorizationModelSchemas::register(new SchemaValidator)
                ->validateAndTransform($data, AuthorizationModel::class);
            $names = array_map(static fn (Condition $condition): string => $condition->getName(), [
                ...$model->getConditions(),
            ]);

            expect($names)->toBe(['in_region', 'is_open']);
        });

        test('a model read from the DSL keeps each of its conditions', function (): void {
            $model = Transformer::fromDsl(<<<'DSL'
                model
                  schema 1.1

                type user

                type document
                  relations
                    define viewer: [user with in_region, user with is_open]

                condition in_region(region: string) {
                  region == "us"
                }

                condition is_open(open: bool) {
                  open
                }
                DSL, new SchemaValidator);
            $names = array_map(static fn (Condition $condition): string => $condition->getName(), [
                ...$model->getConditions(),
            ]);

            expect($names)->toBe(['in_region', 'is_open']);
        });
    });
});
