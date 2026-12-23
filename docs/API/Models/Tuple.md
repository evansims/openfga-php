# Tuple

Represents a stored relationship tuple in your authorization system.

A Tuple is a relationship record that exists in your OpenFGA store, representing a specific connection between a user, relation, and object (like "user:anne is reader of document:budget"). Unlike TupleKey which just describes the relationship, Tuple includes the timestamp when the relationship was established.

Use this when working with actual stored relationships in your system, particularly when you need to know when relationships were created.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getKey()`](#getkey)
  - [`getTimestamp()`](#gettimestamp)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/Tuple.php)

## Implements

- [`TupleInterface`](TupleInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [TupleInterface](../Models/TupleInterface.md) (interface)
- [Tuples](../Models/Collections/Tuples.md) (collection)

## Constants

| Name            | Value   | Description |
| --------------- | ------- | ----------- |
| `OPENAPI_MODEL` | `Tuple` |             |

## Methods

### Constructor

```php
public function __construct(TupleKeyInterface $key, DateTimeImmutable $timestamp)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Tuple.php#L35)

#### Parameters

| Name         | Type                                        | Description                                         |
| ------------ | ------------------------------------------- | --------------------------------------------------- |
| `$key`       | [`TupleKeyInterface`](TupleKeyInterface.md) | The tuple key containing user, relation, and object |
| `$timestamp` | `DateTimeImmutable`                         | The timestamp when the tuple was created            |

### getKey

```php
public function getKey(): OpenFGA\Models\TupleKeyInterface
```

Get the tuple key that identifies the relationship.

The tuple key contains the essential components that define a relationship within the OpenFGA authorization system. It includes the user (subject), relation (permission type), object (resource), and optional condition that together uniquely identify this specific authorization relationship.

The tuple key serves as the primary identifier for relationship operations and is used in authorization queries to match against permission requests. All authorization decisions ultimately trace back to evaluating these relationship keys against the authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Tuple.php#L60)

#### Returns

[`TupleKeyInterface`](TupleKeyInterface.md) — The tuple key defining this relationship with user, relation, object, and optional condition

### getTimestamp

```php
public function getTimestamp(): DateTimeImmutable
```

Get the timestamp when this tuple was created or last modified.

Timestamps provide essential audit information for relationship tracking, enabling debugging, compliance reporting, and temporal analysis of authorization changes. The timestamp is set by the OpenFGA service when the tuple is written and reflects the precise moment the relationship was established or updated.

These timestamps are particularly valuable for:

- Audit trails and compliance reporting
- Debugging authorization issues
- Understanding the evolution of permissions over time
- Implementing time-based access controls

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Tuple.php#L69)

#### Returns

`DateTimeImmutable` — The creation or last modification timestamp in UTC timezone

### jsonSerialize

```php
public function jsonSerialize(): array
```

Serialize the tuple for JSON encoding.

This method prepares the tuple data for API communication with the OpenFGA service, converting the tuple key and timestamp into the format expected by the OpenFGA API. The tuple key is serialized to include all relationship components (user, relation, object, and optional condition), while the timestamp is formatted as an RFC3339 string in UTC timezone.

The resulting structure matches the OpenFGA API specification for tuple objects, ensuring seamless integration with write operations, read queries, and other tuple-related API endpoints.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Tuple.php#L78)

#### Returns

`array`&lt;`string`, `mixed`&gt; — Tuple data formatted for JSON encoding with API-compatible structure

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/Tuple.php#L45)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
