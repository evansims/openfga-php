# UsersListUser

Represents a user entry in a users list response.

UsersListUser provides a simple wrapper around user identifiers returned from list operations. It ensures consistent representation of users in lists while providing convenient access to the user identifier string.

Use this when working with user lists returned from OpenFGA queries or when you need a structured representation of user identifiers.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getUser()`](#getuser)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersListUser.php)

## Implements

- [`UsersListUserInterface`](UsersListUserInterface.md)
- `Stringable`
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [UsersListUserInterface](../Models/UsersListUserInterface.md) (interface)

## Constants

| Name            | Value           | Description |
| --------------- | --------------- | ----------- |
| `OPENAPI_MODEL` | `UsersListUser` |             |

## Methods

### Constructor

```php
public function __construct(string $user)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersListUser.php#L29)

#### Parameters

| Name    | Type     | Description                                 |
| ------- | -------- | ------------------------------------------- |
| `$user` | `string` | The user identifier for the users list user |

### getUser

```php
public function getUser(): string
```

Get the user identifier string.

This returns the user identifier in the format expected by OpenFGA, typically "type:id" where type describes the kind of user and id is the unique identifier for that user.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersListUser.php#L65)

#### Returns

`string` — The user identifier string

### jsonSerialize

```php
public function jsonSerialize(): string
```

Serialize the user to its JSON representation.

Returns the user identifier as a string for API serialization. This differs from most models which serialize to arrays.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersListUser.php#L74)

#### Returns

`string` — The user identifier string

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersListUser.php#L51)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
