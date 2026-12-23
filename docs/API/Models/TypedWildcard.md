# TypedWildcard

Represents a wildcard that matches all users of a specific type.

In authorization models, you sometimes want to grant permissions to all users of a certain type rather than specific individuals. TypedWildcard lets you specify "all users of type X" in your authorization rules.

For example, you might want to grant read access to "all employees" or "all customers" without having to list each individual user.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/TypedWildcard.php)

## Implements

- [`TypedWildcardInterface`](TypedWildcardInterface.md)
- `Stringable`
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [TypedWildcardInterface](../Models/TypedWildcardInterface.md) (interface)

## Constants

| Name            | Value           | Description |
| --------------- | --------------- | ----------- |
| `OPENAPI_MODEL` | `TypedWildcard` |             |

## Methods

### Constructor

```php
public function __construct(string $type)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TypedWildcard.php#L38)

#### Parameters

| Name    | Type     | Description                                                      |
| ------- | -------- | ---------------------------------------------------------------- |
| `$type` | `string` | The type name for the wildcard (will be normalized to lowercase) |

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the type is empty after normalization
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getType

```php
public function getType(): string
```

Get the object type that this wildcard represents.

This returns the type name for which the wildcard grants access to all users of that type. For example, "user" would represent all users, "group" would represent all groups, etc.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TypedWildcard.php#L81)

#### Returns

`string` — The object type that this wildcard represents

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TypedWildcard.php#L90)

#### Returns

`array{type: string}`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TypedWildcard.php#L67)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
