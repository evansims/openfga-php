<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\{Language, Messages, Transformer};
use OpenFGA\Models\AuthorizationModelInterface;
use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator};
use OpenFGA\Translation\Translator;
use RuntimeException;

function declarationsDslRead(string $dsl): AuthorizationModelInterface
{
    return Transformer::fromDsl($dsl, AuthorizationModelSchemas::register(new SchemaValidator));
}

function declarationsDslError(string $dsl): string
{
    try {
        declarationsDslRead($dsl);
    } catch (ClientThrowable $exception) {
        return $exception->context()['message'];
    }

    throw new RuntimeException('the DSL was read without an error');
}

function declarationsDslSerialized(AuthorizationModelInterface $model): array
{
    $serialized = $model->jsonSerialize();
    unset($serialized['id']);

    return $serialized;
}

function declarationsDslLine(string $line): string
{
    return Translator::trans(Messages::DSL_UNRECOGNIZED_LINE, ['line' => $line]);
}

test('a type line declares a name with a hyphen, a dot or a slash', function (string $name): void {
    $model = declarationsDslRead("model\n  schema 1.1\n\ntype user\n\ntype {$name}");

    expect($model->getTypeDefinitions()->get(1)->getType())->toBe($name);
})->with(['my-group', 'org.team', 'a/b']);

test('a type line declares a name the OpenFGA CLI reads as one identifier', function (string $name): void {
    $model = declarationsDslRead("model\n  schema 1.1\n\ntype user\n\ntype {$name}");

    expect($model->getTypeDefinitions()->get(1)->getType())->toBe($name);
})->with(['my--group', 'user-', '_team', 'a-b.c/d_e']);

test('a define line defines the relation it names', function (string $line, string $relation): void {
    $model = declarationsDslRead("model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n    {$line}");
    $relations = $model->getTypeDefinitions()->get(1)->getRelations();

    expect($relations->has($relation))->toBeTrue();
    expect($relations)->toHaveCount(1);
})->with([
    'with a hyphen' => ['define can-view: [user]', 'can-view'],
    'with a space before the colon' => ['define can_view : [user]', 'can_view'],
    'with tabs around the colon' => ["define\tcan.view\t:\t[user]", 'can.view'],
    'without a space after the colon' => ['define can/view:[user]', 'can/view'],
]);

test('rewrite terms and type restrictions read the whole name', function (): void {
    $model = declarationsDslRead(implode("\n", [
        'model',
        '  schema 1.1',
        '',
        'type user',
        '',
        'type my-group',
        '  relations',
        '    define member: [user]',
        '',
        'type org.team',
        '  relations',
        '    define member: [user]',
        '',
        'type document',
        '  relations',
        '    define parent-org: [org.team]',
        '    define viewer: [user]',
        '    define reader: viewer from parent-org',
        '    define grouped: my-group#member',
        '    define member: [org.team#member with in_region]',
        '',
        'condition in_region(region: string) {',
        '  region == "us"',
        '}',
    ]));
    $document = $model->getTypeDefinitions()->get(3);
    $relations = $document->getRelations();
    $reader = $relations->get('reader')->getTupleToUserset();
    $grouped = $relations->get('grouped')->getComputedUserset();
    $restriction = $document->getMetadata()->getRelations()->get('member')->getDirectlyRelatedUserTypes()->get(0);

    expect([$reader->getComputedUserset()->getRelation(), $reader->getTupleset()->getRelation()])
        ->toBe(['viewer', 'parent-org']);
    expect([$grouped->getObject(), $grouped->getRelation()])->toBe(['my-group', 'member']);
    expect([$restriction->getType(), $restriction->getRelation(), $restriction->getCondition()])
        ->toBe(['org.team', 'member', 'in_region']);
});

test('a public access restriction reads a dotted type name', function (): void {
    $model = declarationsDslRead("model\n  schema 1.1\n\ntype org.team\n\ntype document\n  relations\n"
        . '    define viewer: [org.team:*]');
    $restriction = $model->getTypeDefinitions()->get(1)->getMetadata()->getRelations()->get('viewer')
        ->getDirectlyRelatedUserTypes()->get(0);

    expect($restriction->getType())->toBe('org.team');
    expect($restriction->getWildcard())->not->toBeNull();
});

test('refuses a line that is not a declaration, quoting it', function (string $dsl, string $line): void {
    expect(declarationsDslError($dsl))->toBe(declarationsDslLine($line));
})->with([
    'a misspelt keyword' => ["model\n  schema 1.1\n\ntyp user", 'typ user'],
    'a type line with a second word' => ["model\n  schema 1.1\n\ntype user extra", 'type user extra'],
    'a type name the CLI does not read as one name' => ["model\n  schema 1.1\n\ntype my-.group", 'type my-.group'],
    'a type name with two dots in a row' => ["model\n  schema 1.1\n\ntype a..b", 'type a..b'],
    'a type name that starts with a hyphen' => ["model\n  schema 1.1\n\ntype -x", 'type -x'],
    'a type line without a name' => ["model\n  schema 1.1\n\ntype", 'type'],
    'a capitalised condition keyword' => [
        "model\n  schema 1.1\n\ntype user\n\nCondition c(x: int) {\n  x > 1\n}",
        'Condition c(x: int) {',
    ],
    'a conditions line' => ["model\n  schema 1.1\n\ntype user\n\nconditions", 'conditions'],
    'a module header' => ["module m\n\ntype user", 'module m'],
    'an extend line' => ["model\n  schema 1.1\n\nextend type user", 'extend type user'],
    'a define line with a relation name that is not a name' => [
        "model\n  schema 1.1\n\ntype document\n  relations\n    define can..view: [user]",
        'define can..view: [user]',
    ],
    'a define line with a relation name that starts with a digit' => [
        "model\n  schema 1.1\n\ntype document\n  relations\n    define 1view: [user]",
        'define 1view: [user]',
    ],
    'a define line without an expression' => [
        "model\n  schema 1.1\n\ntype document\n  relations\n    define viewer:",
        'define viewer:',
    ],
    'a define line before the first type' => [
        "model\n  schema 1.1\n\n    define viewer: [user]\n\ntype user",
        'define viewer: [user]',
    ],
    'a relations line before the first type' => ["model\n  schema 1.1\n  relations\n\ntype user", 'relations'],
    'a schema version that does not exist' => ["model\n  schema 1.3\n\ntype user", 'schema 1.3'],
    'a schema line without a version' => ["model\n  schema\n\ntype user", 'schema'],
    'a line with a trailing comment' => ["model\n  schema 1.1\n\ntype user extra # why", 'type user extra # why'],
]);

test('refuses a rewrite term or a type restriction whose name is not a name', function (string $expression): void {
    $dsl = "model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n    define viewer: {$expression}";

    expect(declarationsDslError($dsl))
        ->toBe(Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => trim($expression, '[]')]));
})->with([
    'viewer from parent..org',
    'parent.-org',
    'my-group#-member',
    '[org..team]',
    '[org.team#member.]',
]);

test('a trailing comment on a header line is dropped', function (): void {
    $commented = declarationsDslRead(implode("\n", [
        'model # the model',
        "  schema 1.1\t# the version",
        '',
        'type user # people',
        '',
        'type document # files',
        '  relations # what people may do',
        '    define viewer: [user, document#viewer] # who may read',
    ]));
    $plain = declarationsDslRead(implode("\n", [
        'model',
        '  schema 1.1',
        '',
        'type user',
        '',
        'type document',
        '  relations',
        '    define viewer: [user, document#viewer]',
    ]));

    expect(declarationsDslSerialized($commented))->toEqual(declarationsDslSerialized($plain));
    expect($plain->getTypeDefinitions()->get(1)->getMetadata()->getRelations()->get('viewer')
        ->getDirectlyRelatedUserTypes()->get(1)->getRelation())->toBe('viewer');
});

test('a model with hyphens, dots and slashes in its names is written as it was read', function (): void {
    $dsl = <<<'DSL'
        model
          schema 1.1

        type user

        type my-group
          relations
            define member: [user, my-group#member]

        type org.team
          relations
            define can-view: [user, my-group#member, org.team:*]
            define member: [user]
            define parent-org: [org.team]
            define viewer: can-view or member from parent-org

        type a/b
        DSL;

    expect(Transformer::toDsl(declarationsDslRead($dsl)))->toBe($dsl);
});

test('the unrecognised line error names every form a line can take', function (): void {
    expect(Translator::trans(Messages::DSL_UNRECOGNIZED_LINE, ['line' => 'typ user'], Language::English))
        ->toBe('This line is not valid DSL: typ user. Each line must be blank, a comment, "model", "schema 1.1", '
            . '"type name", "relations", "define name: expression", or part of a condition block after the types.');
});

test('the unrecognised line error reads back whole in every language', function (Language $language): void {
    $message = Translator::trans(Messages::DSL_UNRECOGNIZED_LINE, ['line' => 'typ user'], $language);

    expect($message)->toContain('typ user');
    expect($message)->toContain('"define name: expression"');
    expect($message)->not->toContain('%');
    expect($message)->not->toContain("''");
})->with(Language::cases());
