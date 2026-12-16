<?php

declare(strict_types=1);

namespace OpenFGA\Tests\Unit\Dsl;

use OpenFGA\Dsl\ConditionSyntax;
use OpenFGA\Exceptions\ClientThrowable;
use OpenFGA\{Messages, Transformer};
use OpenFGA\Models\Collections\{ConditionParameters, Conditions};
use OpenFGA\Models\{Condition, ConditionParameter};
use OpenFGA\Models\Enums\TypeName;
use OpenFGA\Schemas\{AuthorizationModelSchemas, SchemaValidator};
use OpenFGA\Translation\Translator;
use RuntimeException;

use function strlen;

function conditionSyntaxExpression(string $section, string $name = 'c'): string
{
    return ConditionSyntax::read($section)[$name]['expression'];
}

function conditionSyntaxError(callable $read): string
{
    try {
        $read();
    } catch (ClientThrowable $exception) {
        return $exception->context()['message'];
    }

    throw new RuntimeException('the condition section was read without an error');
}

function conditionSyntaxRefusal(string $section): string
{
    return conditionSyntaxError(static fn (): array => ConditionSyntax::read($section));
}

function conditionSyntaxInvalid(string $line): string
{
    return Translator::trans(Messages::DSL_INVALID_CONDITION, ['condition' => $line]);
}

function conditionSyntaxCpuSeconds(callable $callback): float
{
    $seconds = static function (): float {
        $usage = getrusage();

        return $usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec']
            + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1e6;
    };
    $start = $seconds();
    $callback();

    return $seconds() - $start;
}

test(
    'startsSection() is true for a line that begins with the word condition',
    function (string $line, bool $starts): void {
        expect(ConditionSyntax::startsSection($line))->toBe($starts);
    },
)->with([
    'a header' => ['condition c(x: int) {', true],
    'an indented header' => ["  \tcondition c(x: int) {", true],
    'the keyword before a tab' => ["condition\tc", true],
    'the keyword before a parenthesis' => ['condition(', true],
    'the keyword alone' => ['condition', true],
    'a capitalised keyword' => ['Condition c(x: int) {', false],
    'a longer word' => ['conditions', false],
    'a type line' => ['type user', false],
    'the keyword after a form feed' => ["\fcondition c", true],
    'the keyword after a vertical tab' => ["\x0Bcondition c", false],
    'the keyword before a vertical tab' => ["condition\x0Bc", false],
]);

test('reads a closing brace inside a string literal', function (string $block, string $expression): void {
    expect(conditionSyntaxExpression($block))->toBe($expression);
})->with([
    'in double quotes' => ['condition c(x: string) { x == "}" }', 'x == "}"'],
    'in single quotes' => ["condition c(x: string) { x == '}' }", "x == '}'"],
    'after an escaped quote' => ['condition c(x: string) { x == "\\"}" }', 'x == "\\"}"'],
    'in a raw string, whose backslash does not escape the quote' => [
        'condition c(x: string) { x == r"\\" }',
        'x == r"\\"',
    ],
    'after a name that ends in r, whose backslash escapes the quote' => [
        'condition c(x: string) { x == xr"\\"}" }',
        'x == xr"\\"}"',
    ],
]);

test('a triple-quoted string spans lines and holds braces, comments and condition headers', function (): void {
    $expression = implode("\n", ['x == """', '}', '# not a comment', 'condition c(x: int) {', '"""']);

    expect(conditionSyntaxExpression("condition c(x: string) {\n  " . $expression . "\n}"))->toBe($expression);
});

test('a comment after the closing brace is dropped when a string before it holds "}#"', function (): void {
    expect(conditionSyntaxExpression('condition c(x: string) { x == "}#" } # note'))->toBe('x == "}#"');
});

test('the first closing brace ends the block when a comment that holds a brace follows it', function (): void {
    expect(conditionSyntaxExpression('condition c(x: int) { x > 1 } # note }'))->toBe('x > 1');
});

test('a closing brace that closes a nested opening brace is part of the expression', function (): void {
    expect(conditionSyntaxExpression("condition c(x: map<int>) {\n  x == {\"a\": {\"b\": 1} } }"))
        ->toBe('x == {"a": {"b": 1} }');
});

test('a comment line between two expression lines is dropped', function (): void {
    expect(conditionSyntaxExpression("condition c(x: int) {\n  x > 1 &&\n  # why\n  x < 5\n}"))
        ->toBe("x > 1 &&\n  x < 5");
});

test('a comment at the end of an expression line is stripped', function (): void {
    expect(conditionSyntaxExpression("condition c(x: int) {\n  x > 1 # note\n}"))->toBe('x > 1');
    expect(conditionSyntaxExpression("condition c(x: int) {\n  x > 1 &&  \t# note\n  x < 5\n}"))
        ->toBe("x > 1 &&\n  x < 5");
});

test('a // comment is kept as part of the expression', function (): void {
    expect(conditionSyntaxExpression("condition c(x: int) {\n  x > 1 // note } 'quoted\n  && x < 5\n}"))
        ->toBe("x > 1 // note } 'quoted\n  && x < 5");
});

test('an expression line that begins with the word condition stays part of the expression', function (): void {
    expect(conditionSyntaxExpression("condition c(condition: int) {\n  condition > 0\n}"))->toBe('condition > 0');
});

test('a comment line between the parameter list and the opening brace is allowed', function (): void {
    $condition = ConditionSyntax::read("condition c(x: int)\n  # why\n{\n  x > 1\n}")['c'];

    expect($condition['expression'])->toBe('x > 1');
    expect($condition['parameters'])->toBe(['x' => ['type_name' => 'TYPE_NAME_INT']]);
});

test('two blocks on one line are read as two conditions', function (): void {
    $conditions = ConditionSyntax::read('condition a(x: int) { x > 1 } condition b(y: int) { y < 5 }');

    expect(array_keys($conditions))->toBe(['a', 'b']);
    expect($conditions['a']['expression'])->toBe('x > 1');
    expect($conditions['b']['expression'])->toBe('y < 5');
    expect($conditions['b']['parameters'])->toBe(['y' => ['type_name' => 'TYPE_NAME_INT']]);
});

test('reads a condition with an empty parameter list', function (): void {
    expect(ConditionSyntax::read('condition c() { true }'))
        ->toBe(['c' => ['name' => 'c', 'expression' => 'true', 'parameters' => []]]);
});

test('reads nothing from an empty section or one of only comments', function (): void {
    expect(ConditionSyntax::read(''))->toBe([]);
    expect(ConditionSyntax::read("\n  # only a comment\n\n"))->toBe([]);
});

test('refuses an unterminated string or brace', function (string $block, string $line): void {
    expect(conditionSyntaxRefusal($block))->toBe(conditionSyntaxInvalid($line));
})->with([
    'a double-quoted string' => ["condition c(x: string) {\n  x == \"a }\n}", 'condition c(x: string) {'],
    'a single-quoted string' => ["condition c(x: string) { x == 'a }\n}", "condition c(x: string) { x == 'a }"],
    'a triple-quoted string' => ["condition c(x: string) {\n  x == \"\"\"a }\n}", 'condition c(x: string) {'],
    'an escaped line break in a string' => [
        "condition c(x: string) {\n  x == \"a\\\n\"\n}",
        'condition c(x: string) {',
    ],
    'a brace' => ["condition c(x: map<int>) {\n  x == {\"a\": 1\n}", 'condition c(x: map<int>) {'],
    'a brace after a // comment' => ["condition c(x: int) {\n  x > 1 // }", 'condition c(x: int) {'],
    'a brace after a # comment' => ["condition c(x: int) {\n  x > 1 # }", 'condition c(x: int) {'],
    'a parameter list' => ["condition c(x: int {\n  x > 1\n}", 'condition c(x: int {'],
]);

test('refuses text after the closing brace', function (): void {
    expect(conditionSyntaxRefusal("condition c(x: int) {\n  x > 1\n} x > 2"))->toBe(conditionSyntaxInvalid('} x > 2'));
});

test('refuses a type line after a block', function (): void {
    expect(conditionSyntaxRefusal("condition c(x: int) {\n  x > 1\n}\n\ntype user\n"))
        ->toBe(conditionSyntaxInvalid('type user'));
});

test('refuses two condition blocks before the type definitions', function (): void {
    $dsl = implode("\n", [
        'model',
        '  schema 1.1',
        '',
        'condition c(x: int) {',
        '  x > 1',
        '}',
        '',
        'condition d(y: string) { y == "a" }',
        '',
        'type user',
        '',
        'type document',
        '  relations',
        '    define viewer: [user with c]',
    ]);

    expect(conditionSyntaxError(static fn () => Transformer::fromDsl(
        $dsl,
        AuthorizationModelSchemas::register(new SchemaValidator),
    )))->toBe(conditionSyntaxInvalid('type user'));
});

test('refuses a block with a bad header', function (string $block, string $line): void {
    expect(conditionSyntaxRefusal($block))->toBe(conditionSyntaxInvalid($line));
})->with([
    'without a parameter list' => ['condition c { true }', 'condition c { true }'],
    'with its parameter list on the next line' => ["condition c\n(x: int) { x > 1 }", 'condition c'],
    'with a name that starts with a digit' => ['condition 1c(x: int) { x > 1 }', 'condition 1c(x: int) { x > 1 }'],
    'with a dotted name' => ['condition my.c(x: int) { x > 1 }', 'condition my.c(x: int) { x > 1 }'],
    'without a name' => ['condition (x: int) { x > 1 }', 'condition (x: int) { x > 1 }'],
    'without a space after the keyword' => ['conditionc(x: int) { x > 1 }', 'conditionc(x: int) { x > 1 }'],
    'without an opening brace' => ["condition c(x: int)\n  x > 1\n", 'condition c(x: int)'],
    'with text between the parameter list and the opening brace' => [
        'condition c(x: int) -> bool { x > 1 }',
        'condition c(x: int) -> bool { x > 1 }',
    ],
]);

test('refuses a parameter type word as the name in a block header', function (string $name): void {
    expect(conditionSyntaxRefusal("condition {$name}(x: int) { x > 1 }"))
        ->toBe(conditionSyntaxInvalid("condition {$name}(x: int) { x > 1 }"));
})->with(['bool', 'string', 'int', 'uint', 'double', 'duration', 'timestamp', 'ipaddress', 'list', 'map']);

test('a keyword or a longer word may name a condition in a block header', function (string $name): void {
    expect(ConditionSyntax::read("condition {$name}(x: int) { x > 1 }"))->toHaveKey($name);
})->with(['and', 'with', 'model', 'type', 'integer', 'map-x', 'list_of']);

test('a form feed may separate a block header\'s keyword and name', function (): void {
    expect(ConditionSyntax::startsSection("condition\fc(x: int) {"))->toBeTrue();
    expect(ConditionSyntax::read("condition\fc\f(x: int) { x > 1 }"))->toHaveKey('c');
});

test('a carriage return, alone or before a line feed, ends a line and a comment', function (string $break): void {
    $section = implode($break, [
        'condition c(',
        '  # see (a)',
        '  x: int',
        ') {',
        '  x > 1 # why',
        '  # note',
        '  // keep {',
        '  && x < 5',
        '}',
        '# after',
        'condition d() { true }',
    ]);
    $conditions = ConditionSyntax::read($section);

    expect($conditions['c']['expression'])->toBe("x > 1{$break}  // keep {{$break}  && x < 5");
    expect($conditions['c']['parameters'])->toBe(['x' => ['type_name' => 'TYPE_NAME_INT']]);
    expect($conditions)->toHaveKey('d');
})->with(['a carriage return' => ["\r"], 'a carriage return and line feed' => ["\r\n"]]);

test('a refusal quotes the line up to a carriage return', function (): void {
    expect(conditionSyntaxRefusal("condition c(x: int) {\r  x > 1\r} x > 2\rcondition d() { true }"))
        ->toBe(conditionSyntaxInvalid('} x > 2'));
    expect(conditionSyntaxRefusal("condition c(x: string) {\r  x == \"a\r}"))
        ->toBe(conditionSyntaxInvalid('condition c(x: string) {'));
});

test('refuses a parameter type word as a parameter name', function (string $name): void {
    expect(conditionSyntaxRefusal("condition c({$name}: string) { true }"))
        ->toBe(Translator::trans(Messages::DSL_INVALID_CONDITION_PARAMETER, [
            'condition' => 'c',
            'parameter' => "{$name}: string",
        ]));
})->with(['bool', 'string', 'int', 'uint', 'double', 'duration', 'timestamp', 'ipaddress', 'list', 'map']);

test('a keyword or a longer word may name a parameter', function (): void {
    $conditions = ConditionSyntax::read('condition c(and: int, integer: int, map_x: string, list-y: bool) { true }');

    expect(array_keys($conditions['c']['parameters']))->toBe(['and', 'integer', 'map_x', 'list-y']);
});

test('a trailing comment in the parameter list is dropped', function (string $block, array $parameters): void {
    expect(ConditionSyntax::read($block)['c']['parameters'])->toBe($parameters);
})->with([
    'after a parameter' => [
        "condition c(\n  x: int # c\n) {\n  x > 1\n}",
        ['x' => ['type_name' => 'TYPE_NAME_INT']],
    ],
    'after the last parameter, before the closing parenthesis' => [
        "condition c(\n  x: int,\n  y: string # last\n) { x > 1 }",
        ['x' => ['type_name' => 'TYPE_NAME_INT'], 'y' => ['type_name' => 'TYPE_NAME_STRING']],
    ],
    'after the closing parenthesis' => [
        "condition c(x: int, y: string) # after the list\n{ x > 1 }",
        ['x' => ['type_name' => 'TYPE_NAME_INT'], 'y' => ['type_name' => 'TYPE_NAME_STRING']],
    ],
    'holding a closing parenthesis' => [
        "condition c(\n  x: int # see (a)\n) { x > 1 }",
        ['x' => ['type_name' => 'TYPE_NAME_INT']],
    ],
    'after a tab' => ["condition c(\n  x: int\t# c\n) { x > 1 }", ['x' => ['type_name' => 'TYPE_NAME_INT']]],
    'after a form feed' => ["condition c(\n  x: int\f# c\n) { x > 1 }", ['x' => ['type_name' => 'TYPE_NAME_INT']]],
    'after a carriage return line' => [
        "condition c(\r  x: int, # c\r  y: int\r) { x > y }",
        ['x' => ['type_name' => 'TYPE_NAME_INT'], 'y' => ['type_name' => 'TYPE_NAME_INT']],
    ],
    'after a carriage return and line feed line' => [
        "condition c(\r\n  # why\r\n  x: int, # c\r\n  y: int\r\n) { x > y }",
        ['x' => ['type_name' => 'TYPE_NAME_INT'], 'y' => ['type_name' => 'TYPE_NAME_INT']],
    ],
]);

test('refuses a "#" with no blank before it in the parameter list', function (): void {
    expect(conditionSyntaxRefusal("condition c(\n  x: int#c\n) {\n  x > 1\n}"))
        ->toBe(Translator::trans(Messages::DSL_INVALID_CONDITION_PARAMETER, [
            'condition' => 'c',
            'parameter' => 'x: int#c',
        ]));
});

test('a closing parenthesis in a comment line of the parameter list does not end it', function (): void {
    expect(ConditionSyntax::read("condition c(\n  # see (a)\n  x: string\n) { x == 'a' }")['c'])
        ->toBe([
            'name' => 'c',
            'expression' => "x == 'a'",
            'parameters' => ['x' => ['type_name' => 'TYPE_NAME_STRING']],
        ]);
});

test('a bare carriage return ends a single-line string, which is then unterminated', function (string $block): void {
    expect(conditionSyntaxRefusal($block))->toBe(conditionSyntaxInvalid('condition c(x: string) {'));
})->with([
    'in double quotes' => ["condition c(x: string) {\n  x == \"a\rb\"\n}"],
    'in single quotes' => ["condition c(x: string) {\n  x == 'a\rb'\n}"],
    'in a raw string' => ["condition c(x: string) {\n  x == r\"a\rb\"\n}"],
    'after a backslash' => ["condition c(x: string) {\n  x == \"a\\\rb\"\n}"],
]);

test('a carriage return inside a triple-quoted string is part of it', function (): void {
    expect(conditionSyntaxExpression("condition c(x: string) {\n  x == \"\"\"a\rb\"\"\"\n}"))
        ->toBe("x == \"\"\"a\rb\"\"\"");
});

test('a comment line inside the parameter list is dropped', function (): void {
    expect(ConditionSyntax::read("condition c(\n  # the region\n  region: string\n) { region == \"us\" }")['c'])
        ->toBe([
            'name' => 'c',
            'expression' => 'region == "us"',
            'parameters' => ['region' => ['type_name' => 'TYPE_NAME_STRING']],
        ]);
});

test('a comment line in an expression is dropped with the line break that ends it', function (
    string $block,
    string $expression,
): void {
    expect(conditionSyntaxExpression($block))->toBe($expression);
})->with([
    'a line feed' => ["condition c(x: int) {\n  x > 1 &&\n  # why\n  x < 5\n}", "x > 1 &&\n  x < 5"],
    'a carriage return' => ["condition c(x: int) {\r  x > 1 &&\r  # why\r  x < 5\r}", "x > 1 &&\r  x < 5"],
    'both' => ["condition c(x: int) {\r\n  x > 1 &&\r\n  # why\r\n  x < 5\r\n}", "x > 1 &&\r\n  x < 5"],
]);

test('a refused parameter shows the line breaks in it as they were written', function (
    string $block,
    string $parameter,
): void {
    expect(conditionSyntaxRefusal($block))->toBe(Translator::trans(
        Messages::DSL_INVALID_CONDITION_PARAMETER,
        ['condition' => 'c', 'parameter' => $parameter],
    ));
})->with([
    'a line feed' => ["condition c(x:\n  in t) { x > 1 }", "x:\u{240A}  in t"],
    'a carriage return' => ["condition c(x:\r  in t) { x > 1 }", "x:\u{240D}  in t"],
    'both' => ["condition c(x:\r\n  in t) { x > 1 }", "x:\u{240D}\u{240A}  in t"],
    'after a comment line' => ["condition c(x:\r\n  # why\r\n  in t) { x > 1 }", "x:\u{240D}\u{240A}  in t"],
]);

test('printable() shows each control byte as its Unicode control picture and every other byte as it is', function (
    string $input,
    string $shown,
): void {
    expect(ConditionSyntax::printable($input))->toBe($shown);
})->with([
    'a NUL' => ["type a\0", "type a\u{2400}"],
    'a tab' => ["a\tb", "a\u{2409}b"],
    'a line feed' => ["a\nb", "a\u{240A}b"],
    'a carriage return' => ["a\rb", "a\u{240D}b"],
    'an escape' => ["a\eb", "a\u{241B}b"],
    'a unit separator' => ["a\x1Fb", "a\u{241F}b"],
    'a delete' => ["a\x7Fb", "a\u{2421}b"],
    'a CEL escape typed as text' => ['x == "a\tb"', 'x == "a\tb"'],
    'a regular expression' => ['x.matches("^\\d+$")', 'x.matches("^\\d+$")'],
    'a typed backslash and digits' => ['a\000', 'a\000'],
    'a space and printable bytes' => ['define viewer: [user] or editor', 'define viewer: [user] or editor'],
    'bytes above 0x7F' => ["caf\xC3\xA9 \xFF", "caf\xC3\xA9 \xFF"],
]);

test('refuses a condition named twice', function (): void {
    expect(conditionSyntaxRefusal('condition c() { true } condition c() { false }'))
        ->toBe(Translator::trans(Messages::DSL_DUPLICATE_CONDITION, ['condition' => 'c']));
});

test('writes nothing for a model without conditions', function (): void {
    expect(ConditionSyntax::write(null))->toBe('');
    expect(ConditionSyntax::write(new Conditions([])))->toBe('');
});

test(
    'expressions with braces, comments, quotes, escapes and line breaks in strings are written and read back '
    . 'the same',
    function (): void {
        $expressions = [
            'a' => 'x == "}" || x == \'{\' || x == "# not a comment" || x == "// not a comment"',
            'b' => 'x == "\\"}" || x == \'\\\'{\' || x == r"\\" || x == b"\\x7d" || x == br\'\\\'',
            'c' => "x == \"\"\"\n}\n# kept\ncondition c(x: int) {\n\"\"\" || x == '''\n{'''",
            'd' => "x in {\"a\": {\"b\": 1}} // a comment with \" and }\n  || x == \"#\"",
        ];
        $conditions = [];

        foreach ($expressions as $name => $expression) {
            $conditions[] = new Condition(
                name: $name,
                expression: $expression,
                parameters: new ConditionParameters(['x' => new ConditionParameter(TypeName::STRING)]),
            );
        }

        $read = ConditionSyntax::read(ConditionSyntax::write(new Conditions($conditions)));

        expect(array_map(static fn (array $condition): string => $condition['expression'], $read))->toBe($expressions);
    },
);

test('scans a 256 KiB section of nested strings and braces in under one second', function (): void {
    $header = "condition c(x: map<string>) {\n";
    $open = "  {\"}{\": '{\\'}', r\"\\\": \"\"\"\n}\"\"\", '#': {} // }\n";
    $comment = "  # {\"\n";
    $close = "}\n";
    $count = intdiv(262_144 - strlen($header) - strlen($close), strlen($open) + strlen($comment) + strlen('}'));
    $section = $header . str_repeat($open . $comment, $count) . str_repeat('}', $count) . $close;
    $section .= str_repeat(' ', 262_144 - strlen($section));
    $expected = rtrim(str_repeat($open, $count)) . "\n" . str_repeat('}', $count);
    $conditions = [];

    $seconds = conditionSyntaxCpuSeconds(static function () use ($section, &$conditions): void {
        $conditions = ConditionSyntax::read($section);
    });

    expect(strlen($section))->toBe(262_144);
    expect($conditions['c']['expression'])->toBe(trim($expected));
    expect($seconds)->toBeLessThan(1.0);
});
