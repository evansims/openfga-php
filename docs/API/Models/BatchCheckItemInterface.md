# BatchCheckItemInterface

Represents a single item in a batch check request.

Each batch check item contains a tuple key to check, an optional context, optional contextual tuples, and a correlation ID to map the result back to this specific check.

The correlation ID must be unique within the batch and follow the pattern: alphanumeric characters or hyphens, maximum 36 characters.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getContext()`](#getcontext)
  - [`getContextualTuples()`](#getcontextualtuples)
  - [`getCorrelationId()`](#getcorrelationid)
  - [`getTupleKey()`](#gettuplekey)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItemInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [BatchCheckItem](../Models/BatchCheckItem.md) (implementation)

## Methods

### getContext

```php
public function getContext(): ?object
```

Get the context object for this check.

This provides additional context data that can be used by conditions in the authorization model during evaluation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItemInterface.php#L31)

#### Returns

`object` &#124; `null` — The context object or null

### getContextualTuples

```php
public function getContextualTuples(): ?OpenFGA\Models\Collections\TupleKeysInterface
```

Get the contextual tuples for this check.

These are additional tuples that are evaluated only for this specific check and are not persisted in the store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItemInterface.php#L41)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — The contextual tuples or null

### getCorrelationId

```php
public function getCorrelationId(): string
```

Get the correlation ID for this batch check item.

This unique identifier maps the result back to this specific check. Must be alphanumeric characters or hyphens, maximum 36 characters.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItemInterface.php#L51)

#### Returns

`string` — The correlation ID

### getTupleKey

```php
public function getTupleKey(): TupleKeyInterface
```

Get the tuple key to be checked.

This defines the user, relation, and object for the authorization check. The tuple is sent by its user, relation and object; a condition on it is not sent, because the API does not take one. Pass the values a condition needs as the context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckItemInterface.php#L62)

#### Returns

[`TupleKeyInterface`](TupleKeyInterface.md) — The tuple key for this check

### jsonSerialize

```php
public function jsonSerialize()
```

### schema

```php
public static function schema(): SchemaInterface
```

Get the schema definition for this model.

This method returns the schema that defines the structure, validation rules, and serialization behavior for this model class. The schema is used for data validation, transformation, and ensuring consistency across API operations with the OpenFGA service.

Each model's schema defines:

- Required and optional properties
- Data types and format constraints
- Nested object relationships
- Validation rules and business logic constraints

The schema system enables the SDK to automatically validate incoming data, transform between different representations, and ensure compliance with the OpenFGA API specification.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ModelInterface.php#L52)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
