# TupleChangeInterface

Represents a change event for a relationship tuple in OpenFGA.

Tuple changes capture the history of relationship modifications in the authorization store. Each change records whether a tuple was written (created) or deleted, along with the timestamp and the specific tuple that was affected.

These change events are essential for:

- Auditing relationship modifications
- Implementing consistency across distributed systems
- Debugging authorization issues
- Maintaining change history for compliance

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getOperation()`](#getoperation)
  - [`getTimestamp()`](#gettimestamp)
  - [`getTupleKey()`](#gettuplekey)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleChangeInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [TupleChange](../Models/TupleChange.md) (implementation)

## Methods

### getOperation

```php
public function getOperation(): TupleOperation
```

Get the type of operation performed on the tuple.

Operations indicate whether the tuple was written (created) or deleted from the authorization store. This information is crucial for understanding the nature of the change.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleChangeInterface.php#L39)

#### Returns

[`TupleOperation`](../Models/Enums/TupleOperation.md) — The operation type (write or delete)

### getTimestamp

```php
public function getTimestamp(): DateTimeImmutable
```

Get the timestamp when this tuple change occurred.

Timestamps help track the chronological order of changes and provide audit trail capabilities. They are essential for understanding the sequence of relationship modifications.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleChangeInterface.php#L50)

#### Returns

`DateTimeImmutable` — The change timestamp

### getTupleKey

```php
public function getTupleKey(): TupleKeyInterface
```

Get the tuple key that was affected by this change.

The tuple key identifies which specific relationship was created or deleted, containing the user, relation, object, and optional condition information.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleChangeInterface.php#L61)

#### Returns

[`TupleKeyInterface`](TupleKeyInterface.md) — The tuple key that was modified

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleChangeInterface.php#L67)

#### Returns

`array`&lt;`string`, `mixed`&gt;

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
