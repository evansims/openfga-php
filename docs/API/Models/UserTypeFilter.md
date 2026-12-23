# UserTypeFilter

Represents a filter for limiting users by type and optional relation.

UserTypeFilter allows you to constrain authorization queries to specific user types, optionally including only users that have a particular relation. This is useful for filtering results when listing users or performing authorization checks on specific user categories.

Use this when you need to limit authorization operations to specific types of users in your system.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getRelation()`](#getrelation)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilter.php)

## Implements

- [`UserTypeFilterInterface`](UserTypeFilterInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [UserTypeFilterInterface](../Models/UserTypeFilterInterface.md) (interface)

## Constants

| Name            | Value            | Description |
| --------------- | ---------------- | ----------- |
| `OPENAPI_MODEL` | `UserTypeFilter` |             |

## Methods

### Constructor

```php
public function __construct(string $type, string|null $relation = null)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilter.php#L31)

#### Parameters

| Name        | Type                   | Description                            |
| ----------- | ---------------------- | -------------------------------------- |
| `$type`     | `string`               | The type name for the user type filter |
| `$relation` | `string` &#124; `null` | Optional relation name for the filter  |

### getRelation

```php
public function getRelation(): ?string
```

Get the relation of the usersets to return.

When set, the request returns usersets such as 'group:engineering#member', for the type 'group' and the relation 'member', instead of single users.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilter.php#L56)

#### Returns

`string` &#124; `null` — The relation (for example 'member'), or null to return users of the type

### getType

```php
public function getType(): string
```

Get the type of user to return.

This is the type of the users in the answer, not of the object whose users are listed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilter.php#L65)

#### Returns

`string` — The user type (for example 'user' or 'group')

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilter.php#L74)

#### Returns

`array`&lt;`'relation'` &#124; `'type'`, `string`&gt;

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilter.php#L41)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
