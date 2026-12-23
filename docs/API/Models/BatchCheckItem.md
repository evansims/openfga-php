# BatchCheckItem

Represents a single item in a batch check request.

Each batch check item contains a tuple key to check, an optional context, optional contextual tuples, and a correlation ID to map the result back to this specific check.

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
  - [`getCorrelationId()`](#getcorrelationid)
  - [`getTupleKey()`](#gettuplekey)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)
  - [`toArray()`](#toarray)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php)

## Implements

- [`BatchCheckItemInterface`](BatchCheckItemInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [BatchCheckItemInterface](../Models/BatchCheckItemInterface.md) (interface)
- [BatchCheckItems](../Models/Collections/BatchCheckItems.md) (collection)

## Constants

| Name            | Value            | Description |
| --------------- | ---------------- | ----------- |
| `OPENAPI_MODEL` | `BatchCheckItem` |             |

## Methods

### Constructor

```php
public function __construct(
    TupleKeyInterface $tupleKey,
    string $correlationId,
    ?OpenFGA\Models\Collections\TupleKeysInterface $contextualTuples = null,
    ?object $context = null,
)
```

Create a new batch check item.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L49)

#### Parameters

| Name                | Type                                                                              | Description                                                                        |
| ------------------- | --------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------- |
| `$tupleKey`         | [`TupleKeyInterface`](TupleKeyInterface.md)                                       | The tuple key to check                                                             |
| `$correlationId`    | `string`                                                                          | Unique identifier for this check (1 to 36 letters, digits, underscores or hyphens) |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` | Optional contextual tuples for this check                                          |
| `$context`          | `object` &#124; `null`                                                            | Optional context object for this check                                             |

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the correlation ID is invalid
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### fromArray

```php
public static function fromArray(array<string, mixed> $data): static
```

Read an item from an array, such as one `toArray()` or `jsonSerialize()` writes.

It reads both shapes an item is written in. `toArray()` is the in-process round trip: it keeps the checked tuple's condition, and `fromArray($item->toArray())` gives back the same item. `jsonSerialize()` is the wire shape the API takes: the checked tuple's condition is not in it, so it is read back without one. A context is read as an object, or as an array such as `json_decode($json, true)` gives, which becomes an object holding the same keys. Only that top level becomes an object: nested values are kept as given, so a nested `{}` that `json_decode($json, true)` read as `[]` stays an empty array and is sent as `[]`.

The checked tuple's condition is never sent, so a condition on it that cannot be read, such as one without a name, is ignored and the tuple is read without it; a readable one is kept. A contextual tuple whose user, relation, object or condition cannot be read is skipped.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L83)

#### Parameters

| Name    | Type                             | Description                                                        |
| ------- | -------------------------------- | ------------------------------------------------------------------ |
| `$data` | `array`&lt;`string`, `mixed`&gt; | The item, such as `$item->toArray()` or a decoded batch check item |

#### Returns

`static` — The batch check item the data describes

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the batch check item creation fails
- `InvalidArgumentException` — If the provided data structure is invalid
- `ReflectionException` — If schema reflection fails

### getContext

```php
public function getContext(): ?object
```

Get the context object for this check.

This provides additional context data that can be used by conditions in the authorization model during evaluation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L194)

#### Returns

`object` &#124; `null` — The context object or null

### getContextualTuples

```php
public function getContextualTuples(): ?OpenFGA\Models\Collections\TupleKeysInterface
```

Get the contextual tuples for this check.

These are additional tuples that are evaluated only for this specific check and are not persisted in the store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L203)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — The contextual tuples or null

### getCorrelationId

```php
public function getCorrelationId(): string
```

Get the correlation ID for this batch check item.

This unique identifier maps the result back to this specific check. Must be alphanumeric characters or hyphens, maximum 36 characters.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L212)

#### Returns

`string` — The correlation ID

### getTupleKey

```php
public function getTupleKey(): OpenFGA\Models\TupleKeyInterface
```

Get the tuple key to be checked.

This defines the user, relation, and object for the authorization check. The tuple is sent by its user, relation and object; a condition on it is not sent, because the API does not take one. Pass the values a condition needs as the context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L221)

#### Returns

[`TupleKeyInterface`](TupleKeyInterface.md) — The tuple key for this check

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L236)

#### Returns

`array`&lt;`string`, `mixed`&gt;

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L177)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model

#### Throws

- `ReflectionException` — If schema reflection fails

### toArray

```php
public function toArray(): array<string, mixed>
```

Write the item as an array that `fromArray()` reads back as the same item.

This is the in-process round trip, such as for caching an item or queueing a check: `tuple_key` holds the checked tuple with its condition, `contextual_tuples` a list of tuple arrays with their conditions, and `context` the context object as it is. It is not what the API takes; `jsonSerialize()` writes that shape.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItem.php#L259)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The item, such as `['tuple_key' => [...], 'correlation_id' => 'check-1']`
