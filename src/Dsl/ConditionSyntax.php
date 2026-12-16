<?php

declare(strict_types=1);

namespace OpenFGA\Dsl;

use InvalidArgumentException;
use OpenFGA\Exceptions\{ClientThrowable, SerializationError};
use OpenFGA\Messages;
use OpenFGA\Models\Collections\ConditionsInterface;
use OpenFGA\Models\{ConditionInterface, ConditionParameterInterface};
use OpenFGA\Translation\Translator;
use ReflectionException;

use function strlen;

/**
 * Reads and writes the condition blocks of the OpenFGA DSL, the section that follows the type definitions.
 *
 * A block is `condition name(parameter: type, ...) { expression }`. The reader scans the section once, left to
 * right, and knows the CEL string literals and `//` comments an expression may hold, so a brace, a "#" or the word
 * `condition` inside one never ends a block or starts a comment. The transformer hands it everything from the first
 * line that begins a section, and appends what it writes after the type definitions.
 *
 * @internal
 *
 * @see https://openfga.dev/docs/modeling/conditions Conditions in the OpenFGA DSL
 */
final class ConditionSyntax
{
    /**
     * The bytes that separate words on a line, as the grammar's WHITESPACE does: space, tab and form feed.
     */
    public const string BLANK = " \t\f";

    /**
     * A condition or parameter name: a letter or "_", then letters, digits, "_" or "-", in ASCII ranges.
     */
    public const string IDENTIFIER = '[A-Za-z_]' . self::IDENTIFIER_BYTE . '*';

    /**
     * A byte that continues an identifier, a letter, a digit, "_" or "-", as the grammar's IDENTIFIER reads one; a
     * keyword followed by one of these is part of a longer name.
     */
    public const string IDENTIFIER_BYTE = '[A-Za-z0-9_-]';

    /**
     * A line break, as the grammar's NEWLINE reads one: a carriage return then a line feed, or either of them alone.
     */
    public const string LINE_BREAK_PATTERN = '/' . self::LINE_BREAKS . '|[' . self::LINE_BREAKS . ']/';

    /**
     * The bytes that end a line, as the grammar's NEWLINE does: a carriage return, a line feed, or both.
     */
    public const string LINE_BREAKS = "\r\n";

    /**
     * A condition or parameter name as the grammar's CONDITION_DEF lexer mode reads one: an IDENTIFIER that is not a
     * parameter type word, such as `int` or `map`, which that mode reads as a type.
     */
    private const string DEFINITION_NAME = '(?!(?:list|map|' . self::PARAMETER_TYPES . ')(?!' . self::IDENTIFIER_BYTE
        . '))' . self::IDENTIFIER;

    /**
     * A block's header from its first byte: the keyword, blanks, the name, which group 1 captures, and "(".
     */
    private const string HEADER_PATTERN = '/condition[' . self::BLANK . ']+(' . self::DEFINITION_NAME . ')['
        . self::BLANK . ']*\(/A';

    /**
     * A line, trimmed, that starts the condition section: the keyword, then a space, a tab, a form feed, a "(" or its
     * end.
     */
    private const string KEYWORD_PATTERN = '/^condition(?:[' . self::BLANK . '(]|$)/D';

    /**
     * A condition parameter: its name, which group 1 captures and which is not a parameter type word, then its type,
     * a list or map of a type or a type.
     */
    private const string PARAMETER_PATTERN = '/^(' . self::DEFINITION_NAME . ')[' . self::WHITESPACE . ']*:['
        . self::WHITESPACE . ']*((?:list|map)<(?:' . self::PARAMETER_TYPES . ')>|(?:'
        . self::PARAMETER_TYPES . '))$/D';

    /**
     * The types a condition parameter, or the elements of its list or map, can have in the DSL.
     */
    private const string PARAMETER_TYPES = 'bool|string|int|uint|double|duration|timestamp|ipaddress';

    /**
     * The bytes an expression's scan stops at: braces, quotes and the first byte of each kind of comment.
     */
    private const string SIGNIFICANT = '{}"\'#/';

    /**
     * The prefix of every TypeName value, which the DSL leaves out (TYPE_NAME_STRING is written string).
     */
    private const string TYPE_NAME_PREFIX = 'TYPE_NAME_';

    /**
     * Whitespace as the grammar reads it between and inside blocks: its blanks and its line breaks.
     */
    private const string WHITESPACE = self::BLANK . self::LINE_BREAKS;

    /**
     * The bytes a CEL identifier may hold; a string prefix after one of them is part of that identifier.
     */
    private const string WORD_BYTES = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789_';

    /**
     * Show the control bytes of DSL input that a refusal quotes, so that no message hides one.
     *
     * Each byte below 0x20, and 0x7F, is written as a C escape: a tab as `\t`, a line feed as `\n`, a NUL as `\000`.
     * Every refusal of the transformer and of this reader that quotes a line or a term of its input quotes it through
     * this method; every other byte is shown as it is.
     *
     * @param  string $input The line or term to quote (for example "type a\0")
     * @return string The input with its control bytes escaped (for example 'type a\000')
     */
    public static function printable(string $input): string
    {
        return addcslashes($input, "\0..\37\177");
    }

    /**
     * Read the condition section of a DSL document into the conditions the API takes, keyed by name.
     *
     * A line ends at a carriage return, a line feed or both. Between blocks only whitespace and "#" comments, which run
     * to the end of the line, may appear. Each block is `condition`, spaces, tabs or form feeds, a name (a letter or
     * "_", then letters, digits, "_" or "-", other than a parameter type word such as `int` or `map`), "(", the
     * parameter list up to the first ")" outside a "#" comment, whose parameter names are not parameter type words
     * either, then "{", the expression and the "}" that closes it; whitespace and "#" comments may come between ")"
     * and "{", and another block may follow on the same line. In the parameter list, a line that starts with "#" is
     * dropped, and so is a trailing comment, a blank then "#" and the rest of the line; a "#" with no blank before it
     * is part of the parameter, which is then refused. The expression's braces are counted outside CEL string
     * literals and `//` comments. Outside a string or a `//` comment, "#" starts a comment to the end of the line,
     * which is dropped with the spaces before it, and a line of only a comment is dropped whole; `//` comments, which
     * run to the end of the line, are kept for the server. The expression is the rest, trimmed. The scan takes time in
     * proportion to the length of the section.
     *
     * @param string $section The DSL from the first line that starts the section (for example
     *                        `condition in_region(region: string) {\n  region == "us"\n}`)
     *
     * @throws ClientThrowable          If a block cannot be read, a parameter is invalid, or a name is used twice
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array<string, array{name: string, expression: string, parameters: array<string, array<string, mixed>>}>
     */
    public static function read(string $section): array
    {
        $conditions = [];
        $length = strlen($section);
        $offset = self::skipComments($section, 0);

        while ($offset < $length) {
            [$condition, $offset] = self::readBlock($section, $offset);

            if (isset($conditions[$condition['name']])) {
                $message = Translator::trans(Messages::DSL_DUPLICATE_CONDITION, ['condition' => $condition['name']]);

                throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
            }

            $conditions[$condition['name']] = $condition;
            $offset = self::skipComments($section, $offset);
        }

        return $conditions;
    }

    /**
     * Check whether a line of DSL starts the condition section.
     *
     * The section starts at the first line that, trimmed of spaces, tabs and form feeds, begins with `condition`
     * followed by one of those, "(" or the end of the line. A line such as `Condition`, `conditions` or one that
     * starts with a vertical tab does not start it.
     *
     * @param  string $line One line of DSL (for example 'condition in_region(region: string) {')
     * @return bool   True if the line starts the condition section
     */
    public static function startsSection(string $line): bool
    {
        return 1 === preg_match(self::KEYWORD_PATTERN, trim($line, self::BLANK));
    }

    /**
     * Write a model's conditions as DSL condition blocks, ordered by name and separated by a blank line.
     *
     * Each block is `condition name(parameter: type, ...) {`, the expression after two spaces, then `}`, with the
     * parameters ordered by name.
     *
     * @param ConditionsInterface|null $conditions The model's conditions, if it has any
     *
     * @throws ClientThrowable If reading a condition's parameters fails
     *
     * @return string The blocks, or '' for a model without conditions
     */
    public static function write(?ConditionsInterface $conditions): string
    {
        if (! $conditions instanceof ConditionsInterface) {
            return '';
        }

        $sorted = array_values($conditions->toArray());
        usort(
            $sorted,
            static fn (ConditionInterface $a, ConditionInterface $b): int => strcmp($a->getName(), $b->getName()),
        );

        $blocks = [];

        foreach ($sorted as $condition) {
            $parameters = [];

            foreach ($condition->getParameters() ?? [] as $name => $parameter) {
                $parameters[$name] = $name . ': ' . self::writeParameterType($parameter);
            }

            ksort($parameters, SORT_STRING);

            $blocks[] = 'condition ' . $condition->getName() . '(' . implode(', ', $parameters) . ") {\n  "
                . $condition->getExpression() . "\n}";
        }

        return implode("\n\n", $blocks);
    }

    /**
     * Find the ")" that ends a block's parameter list, skipping its "#" comments: each line whose text starts with "#",
     * and each trailing comment, a blank then "#" and the rest of the line.
     *
     * @param string $section The condition section
     * @param int    $block   The byte offset of the block's `condition` keyword, for error messages
     * @param int    $open    The byte offset after the parameter list's "("
     *
     * @throws ClientThrowable          If the parameter list is not closed
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return int The byte offset of the ")"
     */
    private static function findParametersEnd(string $section, int $block, int $open): int
    {
        $length = strlen($section);
        $offset = $open;

        while ($offset < $length) {
            $text = $offset + strspn($section, self::BLANK, $offset);

            if ('#' === ($section[$text] ?? '')) {
                $offset = $text + strcspn($section, self::LINE_BREAKS, $text);

                continue;
            }

            $lineEnd = $offset + strcspn($section, self::LINE_BREAKS, $offset);
            $line = self::withoutTrailingComment(substr($section, $offset, $lineEnd - $offset));
            $close = strpos($line, ')');

            if (false !== $close) {
                return $offset + $close;
            }

            $offset = $lineEnd + 1;
        }

        self::refuse($section, $block);
    }

    /**
     * Check whether the bytes before a quote make it a raw string, whose backslashes escape nothing.
     *
     * A raw string's prefix is "r" or "R", optionally after a bytes prefix "b" or "B", and counts only when it starts
     * a token: the byte before it is not a letter, a digit or "_".
     *
     * @param string $section The condition section
     * @param int    $quote   The byte offset of the string's opening quote
     */
    private static function isRaw(string $section, int $quote): bool
    {
        $prefix = $section[$quote - 1] ?? '';

        if ('r' !== $prefix && 'R' !== $prefix) {
            return false;
        }

        $before = $quote - 2;

        if (0 <= $before && ('b' === $section[$before] || 'B' === $section[$before])) {
            --$before;
        }

        return 0 > $before || 1 !== strspn($section[$before], self::WORD_BYTES);
    }

    /**
     * Parse a condition's parameter list into the map of parameter types the API takes, keyed by parameter name.
     *
     * Parameters are separated by commas, each written `name: type`, where the name is an identifier that is not a
     * parameter type word, where the type is one of bool, string, int, uint, double, duration, timestamp and ipaddress,
     * or a list or map of one of them (for example list<string>). Text of only whitespace is a condition without
     * parameters; an empty declaration, such as the one a leading or trailing comma leaves, is refused.
     *
     * @param string $condition The condition's name, for error messages (for example 'in_region')
     * @param string $text      The text between the parentheses (for example 'allowed: list<string>, region: string')
     *
     * @throws ClientThrowable          If a parameter is not written as a name and a type, or a name is used twice
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array<string, array<string, mixed>>
     */
    private static function parseParameters(string $condition, string $text): array
    {
        $parameters = [];

        if ('' === trim($text, self::WHITESPACE)) {
            return $parameters;
        }

        foreach (explode(',', $text) as $declaration) {
            $declaration = trim($declaration, self::WHITESPACE);

            if (1 !== preg_match(self::PARAMETER_PATTERN, $declaration, $m)) {
                $message = Translator::trans(
                    Messages::DSL_INVALID_CONDITION_PARAMETER,
                    ['condition' => $condition, 'parameter' => self::printable($declaration)],
                );

                throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
            }

            [, $name, $type] = $m;

            if (isset($parameters[$name])) {
                $message = Translator::trans(
                    Messages::DSL_DUPLICATE_CONDITION_PARAMETER,
                    ['condition' => $condition, 'parameter' => $name],
                );

                throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
            }

            $generic = strpos($type, '<');

            $parameters[$name] = false === $generic
                ? ['type_name' => self::TYPE_NAME_PREFIX . strtoupper($type)]
                : [
                    'type_name' => self::TYPE_NAME_PREFIX . strtoupper(substr($type, 0, $generic)),
                    'generic_types' => [
                        ['type_name' => self::TYPE_NAME_PREFIX . strtoupper(substr($type, $generic + 1, -1))],
                    ],
                ];
        }

        return $parameters;
    }

    /**
     * Read one block, from its `condition` keyword to the "}" that closes its expression.
     *
     * @param string $section The condition section
     * @param int    $start   The byte offset of the block's `condition` keyword
     *
     * @throws ClientThrowable          If the block cannot be read or a parameter is invalid
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array{
     *     0: array{name: string, expression: string, parameters: array<string, array<string, mixed>>},
     *     1: int,
     * } The condition, and the byte offset after its closing brace
     */
    private static function readBlock(string $section, int $start): array
    {
        if (1 !== preg_match(self::HEADER_PATTERN, $section, $m, 0, $start)) {
            self::refuse($section, $start);
        }

        $name = $m[1];
        $open = $start + strlen($m[0]);
        $close = self::findParametersEnd($section, $start, $open);
        $brace = self::skipComments($section, $close + 1);

        if ('{' !== ($section[$brace] ?? '')) {
            self::refuse($section, $start);
        }

        [$expression, $end] = self::readExpression($section, $start, $brace + 1);
        $lines = [];

        $list = str_replace(["\r\n", "\r"], "\n", substr($section, $open, $close - $open));

        foreach (explode("\n", $list) as $line) {
            if (! str_starts_with(trim($line, self::WHITESPACE), '#')) {
                $lines[] = self::withoutTrailingComment($line);
            }
        }

        $parameters = self::parseParameters($name, implode("\n", $lines));

        return [['name' => $name, 'expression' => $expression, 'parameters' => $parameters], $end];
    }

    /**
     * Read an expression from the byte after its "{" to the "}" that closes it.
     *
     * @param string $section The condition section
     * @param int    $block   The byte offset of the block's `condition` keyword, for error messages
     * @param int    $start   The byte offset after the expression's opening brace
     *
     * @throws ClientThrowable          If a string or brace is not closed before the end of the section
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     *
     * @return array{0: string, 1: int} The expression, trimmed and without its "#" comments, and the byte offset
     *                                  after the closing brace
     */
    private static function readExpression(string $section, int $block, int $start): array
    {
        $length = strlen($section);
        $depth = 1;
        $expression = '';
        $kept = $start;
        $offset = $start;

        while (true) {
            $offset += strcspn($section, self::SIGNIFICANT, $offset);

            if ($offset >= $length) {
                self::refuse($section, $block);
            }

            $byte = $section[$offset];

            if ('{' === $byte) {
                ++$depth;
                ++$offset;
            } elseif ('}' === $byte) {
                if (0 === --$depth) {
                    $expression .= substr($section, $kept, $offset - $kept);

                    return [trim($expression, self::WHITESPACE), $offset + 1];
                }

                ++$offset;
            } elseif ('"' === $byte || "'" === $byte) {
                $offset = self::skipString($section, $block, $offset);
            } elseif ('/' === $byte && '/' !== ($section[$offset + 1] ?? '')) {
                ++$offset;
            } else {
                $lineEnd = $offset + strcspn($section, self::LINE_BREAKS, $offset);

                if ($lineEnd >= $length) {
                    self::refuse($section, $block);
                }

                if ('#' === $byte) {
                    $end = $offset;

                    while ($end > $kept && str_contains(self::BLANK, $section[$end - 1])) {
                        --$end;
                    }

                    $expression .= substr($section, $kept, $end - $kept);
                    $kept = str_contains(self::LINE_BREAKS, $section[$end - 1])
                        ? $lineEnd + ("\r\n" === substr($section, $lineEnd, 2) ? 2 : 1)
                        : $lineEnd;
                }

                $offset = $lineEnd;
            }
        }
    }

    /**
     * Throw the error for a block that cannot be read, quoting the line, trimmed, that holds the given byte.
     *
     * @param string $section The condition section
     * @param int    $offset  A byte offset on the line to quote
     *
     * @throws ClientThrowable          Always
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private static function refuse(string $section, int $offset): never
    {
        $start = $offset - strcspn(strrev(substr($section, 0, $offset)), self::LINE_BREAKS);
        $end = $offset + strcspn($section, self::LINE_BREAKS, $offset);
        $line = substr($section, $start, $end - $start);
        $condition = self::printable(trim($line, self::WHITESPACE));
        $message = Translator::trans(Messages::DSL_INVALID_CONDITION, ['condition' => $condition]);

        throw SerializationError::InvalidItemType->exception(context: ['message' => $message]);
    }

    /**
     * Skip blanks, line breaks and "#" comments, each of which runs to a carriage return or a line feed.
     *
     * @param  string $section The condition section
     * @param  int    $offset  The byte offset to start from
     * @return int    The byte offset of the next byte that is neither, or the length of the section
     */
    private static function skipComments(string $section, int $offset): int
    {
        $length = strlen($section);

        while ($offset < $length) {
            $offset += strspn($section, self::WHITESPACE, $offset);

            if ('#' !== ($section[$offset] ?? '')) {
                return $offset;
            }

            $offset += strcspn($section, self::LINE_BREAKS, $offset);
        }

        return $offset;
    }

    /**
     * Skip a CEL string literal, from its opening quote to the byte after its closing one.
     *
     * A string in "..." or '...' ends at its line: as in CEL, a line break or a carriage return before its closing
     * quote leaves it unterminated. One in triple quotes may span lines. A backslash escapes the
     * next byte, except in a raw string.
     *
     * @param string $section The condition section
     * @param int    $block   The byte offset of the block's `condition` keyword, for error messages
     * @param int    $quote   The byte offset of the opening quote
     *
     * @throws ClientThrowable          If the string is not closed
     * @throws InvalidArgumentException If translation parameters are invalid
     * @throws ReflectionException      If exception location capture fails
     */
    private static function skipString(string $section, int $block, int $quote): int
    {
        $mark = $section[$quote];
        $raw = self::isRaw($section, $quote);
        $delimiter = str_repeat($mark, 3);
        $triple = $delimiter === substr($section, $quote, 3);
        $stops = $mark . ($raw ? '' : '\\') . ($triple ? '' : self::LINE_BREAKS);
        $offset = $quote + ($triple ? 3 : 1);

        while (true) {
            $offset += strcspn($section, $stops, $offset);
            $byte = $section[$offset] ?? "\n";

            if ("\n" === $byte || "\r" === $byte) {
                self::refuse($section, $block);
            }

            if ('\\' === $byte) {
                $escaped = $section[$offset + 1] ?? "\n";

                if (! $triple && ("\n" === $escaped || "\r" === $escaped)) {
                    self::refuse($section, $block);
                }

                $offset += 2;
            } elseif (! $triple) {
                return $offset + 1;
            } elseif ($delimiter === substr($section, $offset, 3)) {
                return $offset + 3;
            } else {
                ++$offset;
            }
        }
    }

    /**
     * Remove a trailing comment from a line of a parameter list: a blank, then "#" and the rest of the line.
     *
     * A "#" with no blank before it, as in `x: int#c`, does not start a comment, so the parameter is refused.
     *
     * @param  string $line One line of a parameter list, without its line break (for example '  x: int # why')
     * @return string The line up to the blank before its comment (for example '  x: int')
     */
    private static function withoutTrailingComment(string $line): string
    {
        $hash = strpos($line, '#');

        while (false !== $hash) {
            if (0 < $hash && str_contains(self::BLANK, $line[$hash - 1])) {
                return substr($line, 0, $hash - 1);
            }

            $hash = strpos($line, '#', $hash + 1);
        }

        return $line;
    }

    /**
     * Write the type of a condition parameter as the DSL writes it, such as `string` or `list<string>`.
     *
     * The type is its TypeName value without TYPE_NAME_, in lower case; a list or a map is followed by its first
     * generic type in angle brackets. A type the DSL cannot express is written by the same rule, so
     * TypeName::ANY is written `any` and a list without a generic type `list`, which read() refuses.
     *
     * @param ConditionParameterInterface $parameter The parameter's type (for example a TypeName::LIST of STRING)
     */
    private static function writeParameterType(ConditionParameterInterface $parameter): string
    {
        $prefix = strlen(self::TYPE_NAME_PREFIX);
        $typeName = $parameter->getTypeName();
        $type = strtolower(substr($typeName->value, $prefix));
        $genericType = $parameter->getGenericTypes()?->first();

        if (! $typeName->isCollection() || ! $genericType instanceof ConditionParameterInterface) {
            return $type;
        }

        return $type . '<' . strtolower(substr($genericType->getTypeName()->value, $prefix)) . '>';
    }
}
