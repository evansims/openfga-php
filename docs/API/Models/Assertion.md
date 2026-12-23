# Assertion

Tests whether your authorization model behaves correctly for specific scenarios.

Assertions are test cases that verify your authorization rules work as expected. Each assertion checks if a specific authorization question (like "can user:anne read document:budget") returns the expected result (true for granted, false for denied).

Use assertions to validate your authorization model during development and catch permission logic errors before they reach production. They're especially valuable when making changes to complex authorization rules.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromArray()`](#fromarray)
  - [`getContext()`](#getcontext)
  - [`getContextualTuples()`](#getcontextualtuples)
  - [`getExpectation()`](#getexpectation)
  - [`getTupleKey()`](#gettuplekey)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php)

## Implements

- [`AssertionInterface`](AssertionInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [AssertionInterface](../Models/AssertionInterface.md) (interface)

## Constants

| Name            | Value       | Description |
| --------------- | ----------- | ----------- |
| `OPENAPI_MODEL` | `Assertion` |             |

## Methods

### Constructor

```php
public function __construct(
    AssertionTupleKeyInterface $tupleKey,
    bool $expectation,
    TupleKeysInterface|null $contextualTuples = null,
    array<array-key, mixed>|null $context = null,
)
```

Create a new assertion to test authorization model correctness.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php#L51)

#### Parameters

| Name                | Type                                                                              | Description                                                                                                                                                                                        |
| ------------------- | --------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$tupleKey`         | [`AssertionTupleKeyInterface`](AssertionTupleKeyInterface.md)                     | The tuple key defining what authorization question to test (user, relation, object)                                                                                                                |
| `$expectation`      | `bool`                                                                            | Whether the authorization check should return true (granted) or false (denied)                                                                                                                     |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` | Optional temporary tuples that exist only for this assertion evaluation                                                                                                                            |
| `$context`          | `array`&lt;`array-key`, `mixed`&gt; &#124; `null`                                 | Optional context data for evaluating ABAC conditions, for example `['region' => 'us']`. It is always sent as a JSON object; an empty object nested inside a context value still reads back as `[]` |

### fromArray

```php
public static function fromArray(array $data): self
```

Create an Assertion from array data.

The context may be an array, the `stdClass` that `jsonSerialize()` writes for an empty or list context, or a JSON string that decodes to an array. A string that does not is kept under a `raw` key, and any other value under a `value` key.

A contextual tuple is a tuple key object or an array with string `user`, `relation` and `object` keys and an optional `condition`: a condition object, or the array `jsonSerialize()` writes for one, such as `['name' => 'in_region', 'context' => ['allowed' => ['us']]]`. A contextual tuple whose user, relation, object or condition cannot be read, such as a condition without a name, is skipped.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php#L84)

#### Parameters

| Name    | Type                                                                                                                                                                                                                   | Description |
| ------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------- |
| `$data` | `array{tuple_key: array{user?: string, relation?: string, object?: string}\|AssertionTupleKeyInterface, expectation: bool, contextual_tuples?: array<array<string, mixed>\|TupleKeyInterface>\|null, context?: mixed}` |             |

#### Returns

`self` — The assertion the data describes

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the tuple_key is not a valid AssertionTupleKeyInterface
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getContext

```php
public function getContext(): ?array
```

Get the context data for evaluating ABAC conditions.

Context provides additional information that can be used when evaluating attribute-based access control (ABAC) conditions. This might include user attributes, resource properties, or environmental factors like time of day.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php#L194)

#### Returns

`array`&lt;`array-key`, `mixed`&gt; &#124; `null` — The context data for condition evaluation, or null if not needed

### getContextualTuples

```php
public function getContextualTuples(): ?OpenFGA\Models\Collections\TupleKeysInterface
```

Get the contextual tuples for this assertion.

Contextual tuples provide additional relationship data that should be considered when evaluating the assertion. These are temporary relationships that exist only for the duration of the authorization check, useful for testing "what-if" scenarios.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php#L203)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — The contextual tuples, or null if not needed

### getExpectation

```php
public function getExpectation(): bool
```

Get the expected result for this assertion.

The expectation defines whether the authorization check should return true (access granted) or false (access denied). This is what the assertion will be tested against.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php#L212)

#### Returns

`bool` — True if access should be granted, false if access should be denied

### getTupleKey

```php
public function getTupleKey(): OpenFGA\Models\AssertionTupleKeyInterface
```

Get the tuple key that defines what to test.

The tuple key specifies the exact authorization question to ask: "Does user X have relation Y on object Z?" This is the core of what the assertion is testing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php#L221)

#### Returns

[`AssertionTupleKeyInterface`](AssertionTupleKeyInterface.md) — The tuple key defining the authorization question

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php#L230)

#### Returns

`array{tuple_key: array{user: string, relation: string, object: string}, expectation: bool, contextual_tuples?: array<array-key, mixed>, context?: array<array-key, mixed>|stdClass}`

### schema

```php
public static function schema(): OpenFGA\Schemas\SchemaInterface
```

Get the schema definition for this model.

This method returns the schema that defines the structure, validation rules, and serialization behavior for this model class. The schema is used for data validation, transformation, and ensuring consistency across API operations with the OpenFGA service.

Each model's schema defines:

- Required and optional properties
- Data types and format constraints
- Nested object relationships
- Validation rules and business logic constraints

The schema system enables the SDK to automatically validate incoming data, transform between different representations, and ensure compliance with the OpenFGA API specification.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Assertion.php#L177)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
