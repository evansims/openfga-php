# Transformer

OpenFGA DSL Transformer implementation for authorization model conversions. This class provides complete implementation for converting between OpenFGA&#039;s Domain Specific Language (DSL) format and structured authorization model objects. It supports complex relationship definitions including unions, intersections, exclusions, and computed usersets with proper precedence handling. The transformer parses DSL syntax including: - Type definitions with relations - Direct user assignments [user, organization#member] - Computed usersets (owner, administrator) - Tuple-to-userset relations (owner from parent) - Boolean operations (and, or, but not) - Parenthetical grouping for precedence - Conditions on type restrictions [user with in_region] - Condition blocks: condition in_region(region: string) { region == &quot;us&quot; }

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`fromDsl()`](#fromdsl)
  - [`toDsl()`](#todsl)

</details>

## Namespace

`OpenFGA`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Transformer.php)

## Implements

- [`TransformerInterface`](TransformerInterface.md)

## Related Classes

- [TransformerInterface](TransformerInterface.md) (interface)

## Methods

### fromDsl

*<small>Implements TransformerInterface</small>*

```php
public function fromDsl(string $dsl, SchemaValidatorInterface $validator): AuthorizationModelInterface

```

Parse a DSL string into an authorization model. This method converts a human-readable DSL (Domain Specific Language) string into a structured authorization model object that can be used with the OpenFGA API. The DSL provides an intuitive way to define authorization relationships and permissions using familiar syntax. A leading UTF-8 byte order mark is ignored, and a line ends at a carriage return, a line feed or both. Each line before the condition blocks is blank, a comment (its text starts with &quot;#&quot;), `model` or `schema 1.1` (or `schema 1.0`), each at most once, before the first `type` line and with `model` before `schema` when both are given, `type name`, or, after a `type` line, `relations` or `define name: expression`. Words are separated by blanks (spaces, tabs or form feeds, on every PHP version), which are optional around the &quot;:&quot; of a `define` line. A line is trimmed of blanks only, so another control byte in a name is refused. A trailing comment, a blank then &quot;#&quot; and the rest of the line, is dropped; a &quot;#&quot; with no blank before it, as in `group#member`, is not a comment. Any other line, such as `typ user`, `module m` or `extend type user`, is refused with an error that quotes it. A type or relation name, on a `type` or `define` line, in a rewrite term (`viewer`, `viewer from parent`, `group#member`) or in a type restriction, is a name as the OpenFGA CLI reads one: a letter or &quot;_&quot;, then letters, digits, &quot;_&quot; or &quot;-&quot; (`can-view`), or then runs of letters, digits and &quot;_&quot; joined by single &quot;.&quot;, &quot;/&quot; or &quot;-&quot; (`org.team`, `a/b`). It is not a word the CLI reads as a keyword of its own (and, condition, define, false, from, in, null, or, relations, true, with); model, relation, schema, type, module and extend are names. A type restriction is `type`, `type:*` or `type#relation` and may name a condition: `[user with in_region]`. The condition name after `with` is none of those words, and not model, relation, schema, type, module or extend either. A type is declared once and a relation defined once in its type: a second `type` line for one name, or a second `define` of one relation in one type, is refused. `condition` blocks define the conditions, such as `condition in_region(region: string) { region == &quot;us&quot; }`. They start at the first line that begins with the word `condition` and come after every type definition: between and after them only whitespace and &quot;#&quot; comments may appear, so a type definition after a block is refused. A block&#039;s name and its parameters&#039; names are not parameter type words, such as `int` or `map`. The blocks are read from the bytes of the input as they are, so a carriage return inside a triple-quoted string stays in the expression. A block may span lines, and the next may start on the line where one ends. A parameter&#039;s type is bool, string, int, uint, double, duration, timestamp, ipaddress, or a list or map of one of them (`list&lt;string&gt;`), and a condition may have no parameters (`condition c() { true }`). A comment line inside the parameter list or between it and &quot;{&quot;, and a trailing comment in the parameter list, a blank then &quot;#&quot;, are dropped. The expression runs to the &quot;}&quot; that closes its &quot;{&quot;, counting braces outside CEL string literals and `//` comments, so a brace, a &quot;#&quot; or the word `condition` inside a string stays part of it. Outside a string or a `//` comment, &quot;#&quot; starts a comment to the end of the line, which is dropped; `//` comments are sent to the server. An unterminated string or brace, and a restriction or a `condition` header of any other form, are refused. The condition expressions are not checked here; the server checks them when you create the model. In an expression `but not` binds tighter than `and`, and `and` tighter than `or`, and a run of `but not` is read from the left, so `a but not b but not c` is `(a but not b) but not c`. Parentheses group a term only when the &quot;(&quot; at its start is closed by the &quot;)&quot; at its end: `(a) or (b)` is two terms, and `(a) (b)` and `()` are refused. A direct assignment is read wherever it stands, as in `viewer or [user]`, though the OpenFGA CLI reads one only as the first term of a relation. The operators are read in lower case only, as the OpenFGA CLI reads them, so `a OR b` and `a But Not b` are refused, and so is a type restriction list with an empty item, such as `[user, ]`. DSL over 262,144 bytes, or with more than 100 nested parentheses on a line, is rejected. An error for a line, a term or an expression the transformer cannot read quotes it, with each byte below 0x20, and 0x7F, written as its Unicode control picture (&quot;␉&quot; for a tab, &quot;␋&quot; for a vertical tab, &quot;␀&quot; for a NUL), so a control byte in the input is never hidden, and with every other byte, a backslash included, as it was written. The validator reads the parsed model. This method first registers on it every schema a model needs, so a validator of your own, even a bare `new SchemaValidator`, reads conditions and every kind of relation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/TransformerInterface.php#L96)

#### Parameters

| Name         | Type                       | Description                                                       |
| ------------ | -------------------------- | ----------------------------------------------------------------- |
| `$dsl`       | `string`                   | The DSL string containing the authorization model definition      |
| `$validator` | `SchemaValidatorInterface` | Schema validator that reads the parsed model; the schemas a model |

#### Returns

[`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) — The parsed authorization model ready for API operations

### toDsl

*<small>Implements TransformerInterface</small>*

```php
public function toDsl(AuthorizationModelInterface $model): string

```

Convert an authorization model to its DSL string representation. This method transforms a structured authorization model object back into its human-readable DSL format, making it easy to review, edit, or share authorization model definitions. The output can be saved to files, version controlled, or used for documentation purposes. An operand that is itself a union, intersection or difference is written in parentheses, so each parenthesis level holds one kind of operator and a `but not` at most once, as the OpenFGA CLI reads: `a but not (b but not c)`, `(a or b) and c`, `a or (b or c)`. A direct assignment is written where it occurs, so one that is not the first term of a relation is written as in `viewer or [user]`: fromDsl() reads it back, but the OpenFGA CLI requires a direct assignment to come first. The model&#039;s conditions follow the type definitions as `condition` blocks, ordered by name, each with its parameters ordered by name. Some models are written by the same rules as any other but have no DSL that fromDsl() reads back as the same model. fromDsl() refuses the text for a type or relation name that is not a name as the OpenFGA CLI reads one, such as `-x` or `a..b`, or that is a keyword, such as `and` or `in`, all of which the server accepts; for a parameter type the DSL cannot express, such as TypeName::ANY or a list without a generic type (`any`, `list`); for a parameter name, or a condition name in a block or after `with`, that is not an identifier (a letter or &quot;_&quot;, then letters, digits, &quot;_&quot; or &quot;-&quot;); for a parameter name, or a condition name in a block, that is a parameter type word, such as `int`; and for a condition name after `with` that is a keyword, such as `with` or `model`. fromDsl() also trims an expression&#039;s leading and trailing whitespace, so an expression written with any reads back without it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/TransformerInterface.php#L129)

#### Parameters

| Name     | Type                                                                   | Description                                      |
| -------- | ---------------------------------------------------------------------- | ------------------------------------------------ |
| `$model` | [`AuthorizationModelInterface`](Models/AuthorizationModelInterface.md) | The authorization model to convert to DSL format |

#### Returns

`string` — The DSL string representation of the authorization model
