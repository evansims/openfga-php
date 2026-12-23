# TypedWildcardInterface

Defines the contract for typed wildcard specifications.

A typed wildcard represents "all users of a specific type" in authorization rules. Instead of listing individual users, you can grant permissions to all members of a user type (like "all employees" or "all customers").

Use this when you want to create broad permission grants that automatically apply to all users of a particular type without explicit enumeration.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/TypedWildcardInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `Stringable`
- `JsonSerializable`

## Related Classes

- [TypedWildcard](../Models/TypedWildcard.md) (implementation)

## Methods

### getType

```php
public function getType(): string
```

Get the object type that this wildcard represents.

This returns the type name for which the wildcard grants access to all users of that type. For example, "user" would represent all users, "group" would represent all groups, etc.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TypedWildcardInterface.php#L41)

#### Returns

`string` — The object type that this wildcard represents

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TypedWildcardInterface.php#L47)

#### Returns

`array{type: string}`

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
