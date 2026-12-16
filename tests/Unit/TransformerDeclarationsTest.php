<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit;

use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\{Language, Messages, Transformer};
use OpenFGA\Models\AuthorizationModelInterface;
use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator};
use OpenFGA\Translation\Translator;
use RuntimeException;

use function sprintf;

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

test('refuses a keyword the grammar reads as its own token as a type or relation name', function (
    string $keyword,
    string $line,
    Messages $message,
    string $quoted,
): void {
    $dsl = "model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n    define r: [user]\n"
        . sprintf($line, $keyword);
    $parameter = Messages::DSL_UNRECOGNIZED_LINE === $message ? 'line' : 'term';

    expect(declarationsDslError($dsl))
        ->toBe(Translator::trans($message, [$parameter => sprintf($quoted, $keyword)]));
})->with(['and', 'or', 'from', 'with', 'define', 'relations', 'condition', 'in', 'true', 'false', 'null'])->with([
    'a type name' => ['type %s', Messages::DSL_UNRECOGNIZED_LINE, 'type %s'],
    'a relation name' => ['    define %s: [user]', Messages::DSL_UNRECOGNIZED_LINE, 'define %s: [user]'],
    'a rewrite term' => ['    define v: %s', Messages::DSL_UNRECOGNIZED_TERM, '%s'],
    'a tupleset' => ['    define v: r from %s', Messages::DSL_UNRECOGNIZED_TERM, 'r from %s'],
    'a relation read through a tupleset' => ['    define v: %s from r', Messages::DSL_UNRECOGNIZED_TERM, '%s from r'],
    'a restriction type' => ['    define v: [%s]', Messages::DSL_UNRECOGNIZED_TERM, '%s'],
    'a restriction relation' => ['    define v: [user#%s]', Messages::DSL_UNRECOGNIZED_TERM, 'user#%s'],
    'a restriction wildcard' => ['    define v: [%s:*]', Messages::DSL_UNRECOGNIZED_TERM, '%s:*'],
]);

test('reads a keyword the grammar admits as an identifier as a type or relation name', function (
    string $keyword,
): void {
    $model = declarationsDslRead(implode("\n", [
        'model',
        '  schema 1.1',
        '',
        'type user',
        '',
        "type {$keyword}",
        '  relations',
        "    define {$keyword}: [user, {$keyword}#{$keyword}, {$keyword}:*]",
        "    define v: {$keyword} or {$keyword} from {$keyword}",
    ]));
    $type = $model->getTypeDefinitions()->get(1);

    expect($type->getType())->toBe($keyword);
    expect($type->getRelations()->has($keyword))->toBeTrue();
    expect(Transformer::toDsl($model))->toContain("define v: {$keyword} or {$keyword} from {$keyword}");
})->with(['model', 'schema', 'type', 'relation', 'module', 'extend', 'and-x', 'or.team', 'within', 'nullable']);

test('refuses a keyword as the condition name after with', function (string $keyword): void {
    $dsl = "model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n    define v: [user with {$keyword}]";

    expect(declarationsDslError($dsl))
        ->toBe(Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => "user with {$keyword}"]));
})->with([
    'and', 'or', 'from', 'with', 'define', 'relations', 'condition', 'in', 'true', 'false', 'null',
    'model', 'schema', 'type', 'relation', 'module', 'extend',
]);

test('reads a parameter type word as the condition name after with, as the grammar does', function (): void {
    $model = declarationsDslRead("model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n"
        . '    define v: [user with int, user:* with map]');
    $types = $model->getTypeDefinitions()->get(1)->getMetadata()->getRelations()->get('v')
        ->getDirectlyRelatedUserTypes();

    expect([$types->get(0)->getCondition(), $types->get(1)->getCondition()])->toBe(['int', 'map']);
});

test('ignores a leading UTF-8 byte order mark', function (): void {
    $dsl = "model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n    define viewer: [user]";

    expect(declarationsDslSerialized(declarationsDslRead("\xEF\xBB\xBF" . $dsl)))
        ->toEqual(declarationsDslSerialized(declarationsDslRead($dsl)));
});

test('a carriage return, a line feed or both end a line', function (string $break): void {
    $lines = ['model', '  schema 1.1', '', 'type user', '', 'type document', '  relations'];
    $lines[] = '    define viewer: [user]';
    $condition = ['', 'condition c(x: int) {', '  x > 1', '}'];

    expect(declarationsDslSerialized(declarationsDslRead(implode($break, [...$lines, ...$condition]))))
        ->toEqual(declarationsDslSerialized(declarationsDslRead(implode("\n", [...$lines, ...$condition]))));
    expect(declarationsDslError(implode($break, ['model', 'typ user', 'type document'])))
        ->toBe(declarationsDslLine('typ user'));
})->with(['a carriage return' => ["\r"], 'both' => ["\r\n"], 'a mix' => ["\r\n\r"]]);

test('a form feed separates words as a space does', function (): void {
    $fed = declarationsDslRead(implode("\n", [
        "model\f",
        "  schema\f1.1",
        '',
        "type\fuser",
        '',
        "type\fdocument\f# files",
        '  relations',
        "    define\fparent\f:\f[document]",
        "    define\fviewer:\f[user\fwith\fc]\for\fviewer\ffrom\fparent",
        "\fcondition c(x: int) { x > 1 }",
    ]));
    $spaced = declarationsDslRead(implode("\n", [
        'model',
        '  schema 1.1',
        '',
        'type user',
        '',
        'type document',
        '  relations',
        '    define parent: [document]',
        '    define viewer: [user with c] or viewer from parent',
        'condition c(x: int) { x > 1 }',
    ]));

    expect(declarationsDslSerialized($fed))->toEqual(declarationsDslSerialized($spaced));
});

test('refuses a control byte other than a tab or a form feed in a name', function (
    string $line,
    Messages $message,
    string $quoted,
): void {
    $dsl = "model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n    define r: [user]\n" . $line;
    $parameter = Messages::DSL_UNRECOGNIZED_LINE === $message ? 'line' : 'term';

    expect(declarationsDslError($dsl))->toBe(Translator::trans($message, [$parameter => $quoted]));
})->with([
    'a NUL after a type name' => ["type a\0", Messages::DSL_UNRECOGNIZED_LINE, "type a\u{2400}"],
    'a vertical tab after a type name' => ["type a\x0B", Messages::DSL_UNRECOGNIZED_LINE, "type a\u{240B}"],
    'a vertical tab before a type line' => ["\x0Btype a", Messages::DSL_UNRECOGNIZED_LINE, "\u{240B}type a"],
    'a NUL in a type restriction' => ["    define v: [a\0]", Messages::DSL_UNRECOGNIZED_TERM, "a\u{2400}"],
    'a NUL after a rewrite term' => ["    define v: r\0", Messages::DSL_UNRECOGNIZED_TERM, "r\u{2400}"],
    'a vertical tab before a rewrite term' => ["    define v: (\x0Br)", Messages::DSL_UNRECOGNIZED_TERM, "\u{240B}r"],
]);

test('refuses a model or schema line after the first type', function (string $line): void {
    expect(declarationsDslError("model\n  schema 1.1\n\ntype user\n  {$line}\n\ntype document"))
        ->toBe(declarationsDslLine($line));
})->with(['model', 'schema 1.0', 'schema 1.1']);

test('a carriage return inside a triple-quoted condition string reaches the condition unchanged', function (
    string $break,
): void {
    $lines = ['model', '  schema 1.1', '', 'type user', '', 'type document', '  relations'];
    $lines = [...$lines, '    define viewer: [user with c]', '', 'condition c(x: string) {'];
    $lines = [...$lines, "  x == \"\"\"a\rb\"\"\"", '}'];
    $model = declarationsDslRead(implode($break, $lines));

    expect($model->getConditions()->get(0)->getExpression())->toBe("x == \"\"\"a\rb\"\"\"");
})->with(['a line feed' => ["\n"], 'a carriage return and line feed' => ["\r\n"]]);

test('refuses a second model or schema line before the first type', function (string $dsl, string $line): void {
    expect(declarationsDslError($dsl))->toBe(declarationsDslLine($line));
})->with([
    'model' => ["model\nmodel\n  schema 1.1\n\ntype user", 'model'],
    'schema' => ["model\n  schema 1.1\n  schema 1.0\n\ntype user", 'schema 1.0'],
]);

test('refuses a model line after the schema line, since the header is model then schema', function (): void {
    expect(declarationsDslError("schema 1.1\nmodel\n\ntype user"))->toBe(declarationsDslLine('model'));
    expect(declarationsDslError("  schema 1.0\n# header\nmodel # late\n\ntype user"))
        ->toBe(declarationsDslLine('model # late'));
});

test('reads a schema line without a model line, as before', function (): void {
    $model = declarationsDslRead("  schema 1.0\n\ntype user");

    expect($model->getSchemaVersion()->value)->toBe('1.0');
    expect($model->getTypeDefinitions()->get(0)->getType())->toBe('user');
});

test('a vertical tab is not whitespace', function (): void {
    $header = "model\n  schema 1.1\n\ntype user\n\ntype document\n  relations\n    define a: [user]\n";

    expect(declarationsDslError($header . "    define v: a\x0Bor\x0Ba"))
        ->toBe(Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => "a\u{240B}or\u{240B}a"]));
    expect(declarationsDslError($header . "\x0Bcondition c(x: int) { x > 1 }"))
        ->toBe(declarationsDslLine("\u{240B}condition c(x: int) { x > 1 }"));
});

test('the unrecognised line error names every form a line can take', function (): void {
    expect(Translator::trans(Messages::DSL_UNRECOGNIZED_LINE, ['line' => 'typ user'], Language::English))
        ->toBe('This line is not valid DSL: typ user. Each line must be blank, a comment, "model", "schema 1.1" or '
            . '"schema 1.0", "type name", "relations", "define name: expression", or part of a condition block after '
            . 'the types.');
});

test('the unrecognised line error reads back whole in every language', function (Language $language): void {
    $message = Translator::trans(Messages::DSL_UNRECOGNIZED_LINE, ['line' => 'typ user'], $language);

    expect($message)->toContain('typ user');
    expect($message)->toContain('"define name: expression"');
    expect($message)->toContain('"schema 1.0"');
    expect($message)->not->toContain('%');
    expect($message)->not->toContain("''");
})->with(Language::cases());

test('refuses a relation defined twice in one type, naming the relation and the type', function (string $dsl): void {
    expect(declarationsDslError($dsl))
        ->toBe(Translator::trans(Messages::DSL_DUPLICATE_RELATION, ['relation' => 'viewer', 'type' => 'document']));
})->with([
    'with different expressions' => ["type user\n\ntype doc\n\ntype document\n  relations\n    define viewer: [user]\n"
        . '    define viewer: [doc]'],
    'with the same expression' => ["type user\n\ntype document\n  relations\n    define viewer: [user]\n"
        . '    define viewer: [user]'],
    'apart, with another relation between' => ["type user\n\ntype document\n  relations\n    define viewer: [user]\n"
        . "    define editor: [user]\n    define viewer: editor"],
]);

test('the duplicate relation error names the relation and the type in English', function (): void {
    expect(Translator::trans(
        Messages::DSL_DUPLICATE_RELATION,
        ['relation' => 'viewer', 'type' => 'document'],
        Language::English,
    ))->toBe('Relation viewer is defined more than once in type document.');
});

test('reads one relation name in two types', function (): void {
    $model = declarationsDslRead("type user\n  relations\n    define viewer: [user]\n\ntype document\n  relations\n"
        . '    define viewer: [user]');

    expect($model->getTypeDefinitions()->count())->toBe(2);
});

test('refuses a type declared twice, naming it', function (string $dsl): void {
    expect(declarationsDslError($dsl))->toBe(Translator::trans(Messages::DSL_DUPLICATE_TYPE, ['type' => 'user']));
})->with([
    'one after the other' => ["type user\ntype user"],
    'after another type' => ["type user\n\ntype document\n  relations\n    define viewer: [user]\n\ntype user"],
    'with relations the second time' => ["type user\n\ntype user\n  relations\n    define manager: [user]"],
]);

test('the duplicate type error names the type in English', function (): void {
    expect(Translator::trans(Messages::DSL_DUPLICATE_TYPE, ['type' => 'user'], Language::English))
        ->toBe('Type user is defined more than once.');
});

test('refuses a restriction list with an empty item, quoting the whole list', function (
    string $expression,
    string $term,
): void {
    $dsl = "type user\n\ntype group\n\ntype document\n  relations\n    define a: [user]\n    define v: " . $expression;

    expect(declarationsDslError($dsl))->toBe(Translator::trans(Messages::DSL_UNRECOGNIZED_TERM, ['term' => $term]));
})->with([
    'a trailing comma' => ['[user, ]', '[user, ]'],
    'a leading comma' => ['[, user]', '[, user]'],
    'two commas' => ['[user,,group]', '[user,,group]'],
    'only a blank' => ['[ ]', '[ ]'],
    'in an expression' => ['a or [user, ]', '[user, ]'],
]);

test('an unbalanced parenthesis error quotes the expression', function (string $expression, string $message): void {
    $dsl = "type user\n\ntype document\n  relations\n    define a: [user]\n    define v: " . $expression;

    expect(declarationsDslError($dsl))->toBe($message);
})->with([
    'an unclosed parenthesis' => ['(a or a', Translator::trans(
        Messages::DSL_UNBALANCED_PARENTHESES_OPENING,
        ['count' => 1, 'parentheses' => 'parenthesis', 'term' => '(a or a'],
    )],
    'a closing parenthesis too many' => ['a or a)', Translator::trans(
        Messages::DSL_UNBALANCED_PARENTHESES_CLOSING,
        ['position' => 6, 'term' => 'a or a)'],
    )],
]);

test('the unbalanced parenthesis errors quote the expression in English', function (): void {
    expect(Translator::trans(
        Messages::DSL_UNBALANCED_PARENTHESES_OPENING,
        ['count' => 2, 'parentheses' => 'parentheses', 'term' => '((a or b'],
        Language::English,
    ))->toBe('Unbalanced parentheses: 2 unclosed opening parentheses in "((a or b"');
    expect(Translator::trans(
        Messages::DSL_UNBALANCED_PARENTHESES_CLOSING,
        ['position' => 6, 'term' => 'a or b)'],
        Language::English,
    ))->toBe('Unbalanced parentheses: too many closing parentheses at position 6 in "a or b)"');
});

test('a refusal shows the control bytes of the input it quotes as Unicode control pictures', function (
    string $dsl,
    Messages $message,
    array $parameters,
): void {
    expect(declarationsDslError($dsl))->toBe(Translator::trans($message, $parameters));
})->with([
    'a NUL in a line' => ["typ\0e user", Messages::DSL_UNRECOGNIZED_LINE, ['line' => "typ\u{2400}e user"]],
    'a tab inside a line' => ["typ\tuser", Messages::DSL_UNRECOGNIZED_LINE, ['line' => "typ\u{2409}user"]],
    'a delete byte in a type restriction' => [
        "type user\n\ntype document\n  relations\n    define v: [us\x7Fer]",
        Messages::DSL_UNRECOGNIZED_TERM,
        ['term' => "us\u{2421}er"],
    ],
    'a control byte in an unbalanced expression' => [
        "type user\n\ntype document\n  relations\n    define a: [user]\n    define v: (a\x02 or a",
        Messages::DSL_UNBALANCED_PARENTHESES_OPENING,
        ['count' => 1, 'parentheses' => 'parenthesis', 'term' => "(a\u{2402} or a"],
    ],
    'a control byte in a condition block' => [
        "type user\n\ncondition c\x03(x: int) { x > 1 }",
        Messages::DSL_INVALID_CONDITION,
        ['condition' => "condition c\u{2403}(x: int) { x > 1 }"],
    ],
    'a control byte in a condition parameter' => [
        "type user\n\ncondition c(x: in\x04t) { x > 1 }",
        Messages::DSL_INVALID_CONDITION_PARAMETER,
        ['condition' => 'c', 'parameter' => "x: in\u{2404}t"],
    ],
    'a line break in a condition parameter' => [
        "type user\n\ncondition c(x:\n  in t) { x > 1 }",
        Messages::DSL_INVALID_CONDITION_PARAMETER,
        ['condition' => 'c', 'parameter' => "x:\u{240A}  in t"],
    ],
]);
