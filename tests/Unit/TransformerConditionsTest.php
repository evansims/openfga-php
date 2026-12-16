<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\{Messages, Transformer};
use OpenFGA\Models\{
    AuthorizationModel,
    AuthorizationModelInterface,
    Condition,
    ConditionInterface,
    ConditionMetadata,
    ConditionParameter,
    DifferenceV1,
    Metadata,
    ObjectRelation,
    RelationMetadata,
    RelationReference,
    SourceInfo,
    TupleToUsersetV1,
    TypeDefinition,
    Userset,
};
use OpenFGA\Models\Collections\{
    ConditionGenericTypes,
    ConditionParameters,
    Conditions,
    RelationMetadataCollection,
    RelationReferences,
    TypeDefinitionRelations,
    TypeDefinitions,
    Usersets,
};
use OpenFGA\Models\Enums\{SchemaVersion, TypeName};
use OpenFGA\Schemas\{SchemaValidator, SchemaValidatorInterface};
use OpenFGA\Translation\Translator;
use RuntimeException;
use stdClass;

use function dirname;

function conditionsDslValidator(): SchemaValidatorInterface
{
    $validator = new SchemaValidator;

    foreach ([
        AuthorizationModel::schema(),
        TypeDefinitions::schema(),
        TypeDefinition::schema(),
        TypeDefinitionRelations::schema(),
        Userset::schema(),
        Usersets::schema(),
        ObjectRelation::schema(),
        TupleToUsersetV1::schema(),
        DifferenceV1::schema(),
        Metadata::schema(),
        RelationMetadata::schema(),
        RelationReferences::schema(),
        RelationReference::schema(),
        SourceInfo::schema(),
        Conditions::schema(),
        Condition::schema(),
        ConditionMetadata::schema(),
        ConditionParameters::schema(),
        ConditionParameter::schema(),
        ConditionGenericTypes::schema(),
        RelationMetadataCollection::schema(),
    ] as $schema) {
        $validator->registerSchema($schema);
    }

    return $validator;
}

function conditionsDslCanonical(): string
{
    return <<<'DSL'
        model
          schema 1.1

        type user

        type group
          relations
            define member: [user]

        type document
          relations
            define editor: [user]
            define viewer: [user with in_region, user:* with non_expired_grant, group#member with in_region]

        condition in_region(allowed: list<string>, region: string) {
          region in allowed
        }

        condition non_expired_grant(current_time: timestamp, grant_duration: duration, grant_time: timestamp) {
          current_time < grant_time + grant_duration
        }
        DSL;
}

function conditionsDslHeader(): string
{
    return <<<'DSL'
        model
          schema 1.1

        type user

        type document
          relations
            define viewer: [user with c]

        DSL;
}

function conditionsDslRead(string $dsl): AuthorizationModelInterface
{
    return Transformer::fromDsl($dsl, conditionsDslValidator());
}

function conditionsDslError(string $dsl): string
{
    try {
        Transformer::fromDsl($dsl, conditionsDslValidator());
    } catch (ClientThrowable $exception) {
        return $exception->context()['message'];
    }

    throw new RuntimeException('the DSL was read without an error');
}

function conditionsDslFind(AuthorizationModelInterface $model, string $name): ConditionInterface
{
    foreach ($model->getConditions() ?? [] as $condition) {
        if ($name === $condition->getName()) {
            return $condition;
        }
    }

    throw new RuntimeException('no condition named ' . $name);
}

function conditionsDslDescribe(ConditionInterface $condition): array
{
    $parameters = [];

    foreach ($condition->getParameters() ?? [] as $name => $parameter) {
        $genericTypes = [];

        foreach ($parameter->getGenericTypes() ?? [] as $genericType) {
            $genericTypes[] = $genericType->getTypeName();
        }

        $parameters[$name] = [$parameter->getTypeName(), $genericTypes];
    }

    return ['name' => $condition->getName(), 'parameters' => $parameters];
}

function conditionsDslTypes(AuthorizationModelInterface $model): array
{
    $serialized = $model->jsonSerialize();

    return $serialized['type_definitions'];
}

test('reads a condition on each kind of type restriction', function (): void {
    $model = conditionsDslRead(conditionsDslCanonical());
    $document = $model->getTypeDefinitions()->get(2);
    $relations = $document->getMetadata()->getRelations();

    $viewer = $relations->get('viewer')->getDirectlyRelatedUserTypes();

    expect($viewer)->toHaveCount(3);
    expect($viewer->get(0)->getType())->toBe('user');
    expect($viewer->get(0)->getCondition())->toBe('in_region');
    expect($viewer->get(0)->getWildcard())->toBeNull();
    expect($viewer->get(0)->getRelation())->toBeEmpty();
    expect($viewer->get(1)->getType())->toBe('user');
    expect($viewer->get(1)->getCondition())->toBe('non_expired_grant');
    expect($viewer->get(1)->getWildcard())->not->toBeNull();
    expect($viewer->get(2)->getType())->toBe('group');
    expect($viewer->get(2)->getCondition())->toBe('in_region');
    expect($viewer->get(2)->getRelation())->toBe('member');

    $editor = $relations->get('editor')->getDirectlyRelatedUserTypes();

    expect($editor)->toHaveCount(1);
    expect($editor->get(0)->getType())->toBe('user');
    expect($editor->get(0)->getCondition())->toBeEmpty();
});

test('reads condition blocks', function (): void {
    $model = conditionsDslRead(conditionsDslCanonical());

    expect($model->getConditions())->toHaveCount(2);

    $inRegion = conditionsDslFind($model, 'in_region');

    expect($inRegion->getExpression())->toBe('region in allowed');
    expect(conditionsDslDescribe($inRegion)['parameters'])->toBe([
        'allowed' => [TypeName::LIST, [TypeName::STRING]],
        'region' => [TypeName::STRING, []],
    ]);

    $grant = conditionsDslFind($model, 'non_expired_grant');

    expect($grant->getExpression())->toBe('current_time < grant_time + grant_duration');
    expect(conditionsDslDescribe($grant)['parameters'])->toBe([
        'current_time' => [TypeName::TIMESTAMP, []],
        'grant_duration' => [TypeName::DURATION, []],
        'grant_time' => [TypeName::TIMESTAMP, []],
    ]);
});

test('writes what it read', function (): void {
    $canonical = conditionsDslCanonical();

    expect(Transformer::toDsl(Transformer::fromDsl($canonical, conditionsDslValidator())))->toBe($canonical);
});

test('a block written across several lines reads the same as on one line', function (): void {
    $oneLine = conditionsDslHeader()
        . 'condition in_region(allowed: list<string>, region: string) { region in allowed }';
    $severalLines = conditionsDslHeader() . implode("\n", [
        'condition in_region (',
        '  allowed',
        '    : list<string>,',
        '  region:',
        '    string',
        ') {',
        '  region in',
        '    allowed',
        '}',
    ]);

    $one = conditionsDslFind(conditionsDslRead($oneLine), 'in_region');
    $several = conditionsDslFind(conditionsDslRead($severalLines), 'in_region');

    expect(conditionsDslDescribe($several))->toBe(conditionsDslDescribe($one));
    expect($one->getExpression())->toBe('region in allowed');
    expect($several->getExpression())->toBe("region in\n    allowed");
    expect(preg_replace('/\s+/', ' ', $several->getExpression()))->toBe($one->getExpression());
});

test('a closing brace inside a string literal does not end the expression', function (): void {
    $model = conditionsDslRead(conditionsDslHeader() . "condition c(name: string) {\n  name == \"}\"\n}");

    expect(conditionsDslFind($model, 'c')->getExpression())->toBe('name == "}"');
});

test('comment lines before and after a condition block are skipped', function (): void {
    $plain = conditionsDslRead(conditionsDslCanonical());
    $commented = conditionsDslRead(str_replace(
        ["\ncondition in_region", "\ncondition non_expired_grant", "region in allowed\n}"],
        [
            "\n# who may view from where\ncondition in_region",
            "\n  # grants that expire }\ncondition non_expired_grant",
            "region in allowed\n}\n# end of in_region }\n",
        ],
        conditionsDslCanonical(),
    ) . "\n\n# the last line\n");

    expect(conditionsDslDescribe(conditionsDslFind($commented, 'in_region')))
        ->toBe(conditionsDslDescribe(conditionsDslFind($plain, 'in_region')));
    expect(conditionsDslFind($commented, 'in_region')->getExpression())->toBe('region in allowed');
    expect(conditionsDslFind($commented, 'non_expired_grant')->getExpression())
        ->toBe('current_time < grant_time + grant_duration');
    expect(Transformer::toDsl($commented))->toBe(conditionsDslCanonical());
});

test('a model without conditions is read and written as before', function (): void {
    $dsl = <<<'DSL'
        model
          schema 1.1

        type user

        type organization
          relations
            define member: [user]
            define admin: [user] or member

        type repository
          relations
            define owner: [organization]
            define admin: [user] or admin from owner
            define writer: [user] or admin
            define reader: [user] or writer but not admin
        DSL;

    $model = conditionsDslRead($dsl);

    expect($model->getConditions())->toHaveCount(0);
    expect(Transformer::toDsl($model))->toBe($dsl);
});

test('refuses a parameter of a type the DSL does not know', function (): void {
    expect(conditionsDslError(conditionsDslHeader() . 'condition c(region: text) { region == "us" }'))
        ->toBe(Translator::trans(Messages::DSL_INVALID_CONDITION_PARAMETER, [
            'condition' => 'c',
            'parameter' => 'region: text',
        ]));
});

test('refuses a container of a container', function (): void {
    expect(conditionsDslError(conditionsDslHeader() . 'condition c(allowed: map<list<string>>) { true }'))
        ->toBe(Translator::trans(Messages::DSL_INVALID_CONDITION_PARAMETER, [
            'condition' => 'c',
            'parameter' => 'allowed: map<list<string>>',
        ]));
});

test('refuses a condition without parameters', function (): void {
    expect(conditionsDslError(conditionsDslHeader() . 'condition c() { true }'))
        ->toBe(Translator::trans(Messages::DSL_INVALID_CONDITION_PARAMETER, ['condition' => 'c', 'parameter' => '']));
});

test('refuses a block without a closing brace', function (): void {
    expect(conditionsDslError(conditionsDslHeader() . "condition c(name: string) {\n  name == \"anne\"\n"))
        ->toBe(Translator::trans(Messages::DSL_INVALID_CONDITION, ['condition' => 'condition c(name: string) {']));
});

test('refuses a parameter named twice', function (): void {
    expect(conditionsDslError(conditionsDslHeader() . 'condition c(name: string, name: int) { name == "anne" }'))
        ->toBe(Translator::trans(Messages::DSL_DUPLICATE_CONDITION_PARAMETER, [
            'condition' => 'c',
            'parameter' => 'name',
        ]));
});

test('refuses a condition named twice', function (): void {
    $dsl = conditionsDslHeader() . "condition c(name: string) { name == \"anne\" }\n"
        . 'condition c(name: string) { name == "bob" }';

    expect(conditionsDslError($dsl))
        ->toBe(Translator::trans(Messages::DSL_DUPLICATE_CONDITION, ['condition' => 'c']));
});

test('refuses an inline expression on a type restriction', function (): void {
    $dsl = str_replace('[user with c]', '[user with $expression]', conditionsDslHeader());

    expect(conditionsDslError($dsl))
        ->toBe(Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => 'user with $expression']));
});

test('a parameter type the DSL cannot express is written by name and refused when read back', function (): void {
    $model = new AuthorizationModel(
        id: 'model',
        schemaVersion: SchemaVersion::V1_1,
        typeDefinitions: new TypeDefinitions([
            new TypeDefinition(type: 'user'),
            new TypeDefinition(
                type: 'document',
                relations: new TypeDefinitionRelations(['viewer' => new Userset(direct: new stdClass)]),
                metadata: new Metadata(relations: new RelationMetadataCollection([
                    'viewer' => new RelationMetadata(
                        directlyRelatedUserTypes: new RelationReferences([
                            new RelationReference(type: 'user', condition: 'c'),
                        ]),
                    ),
                ])),
            ),
        ]),
        conditions: new Conditions([
            new Condition(
                name: 'c',
                expression: 'p != null',
                parameters: new ConditionParameters(['p' => new ConditionParameter(TypeName::ANY)]),
            ),
        ]),
    );

    $dsl = Transformer::toDsl($model);

    expect($dsl)->toEndWith("condition c(p: any) {\n  p != null\n}");
    expect(conditionsDslError($dsl))
        ->toBe(Translator::trans(Messages::DSL_INVALID_CONDITION_PARAMETER, [
            'condition' => 'c',
            'parameter' => 'p: any',
        ]));
});

test('an expression line never reaches the relation parser', function (): void {
    $withoutConditions = conditionsDslRead(conditionsDslHeader());
    $model = conditionsDslRead(conditionsDslHeader() . implode("\n", [
        'condition c(allowed: list<string>, define: string, type: string) {',
        'type in allowed ||',
        'define in allowed',
        '}',
    ]));

    expect(conditionsDslTypes($model))->toEqual(conditionsDslTypes($withoutConditions));
    expect(conditionsDslFind($model, 'c')->getExpression())->toBe("type in allowed ||\ndefine in allowed");
});

test('conditions are read the same in every locale', function (): void {
    $documents = array_map(base64_encode(...), [
        conditionsDslCanonical(),
        str_replace(' with ', "\xA0with ", conditionsDslCanonical()),
        str_replace('region: string', "region:\xA0string", conditionsDslCanonical()),
    ]);

    $command = implode(' ', array_map(escapeshellarg(...), [
        PHP_BINARY,
        dirname(__DIR__) . '/Support/Dsl/parse-in-locales.php',
        json_encode($documents, JSON_THROW_ON_ERROR),
    ]));
    exec($command, $output, $exitCode);

    expect($exitCode)->toBe(0);

    $outcome = json_decode(implode("\n", $output), true, 512, JSON_THROW_ON_ERROR);

    expect($outcome['c'][0]['conditions'])->toHaveKeys(['in_region', 'non_expired_grant']);
    expect($outcome['c'][2])->toBeString();

    if (! $outcome['available']) {
        $this->markTestSkipped('The en_US.UTF-8 locale is not installed');
    }

    expect($outcome['utf8'])->toEqual($outcome['c']);
});
