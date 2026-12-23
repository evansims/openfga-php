# UsersListUserInterface

Represents a user in a list context for authorization operations.

UsersListUser provides a simple wrapper around user identifiers, ensuring they conform to the expected format and can be properly serialized for API operations. This is commonly used in list operations where user identifiers need to be processed in bulk.

Use this interface when working with lists of users in authorization contexts, such as batch operations or user enumeration.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getUser()`](#getuser)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersListUserInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `Stringable`
- `JsonSerializable`

## Related Classes

- [UsersListUser](../Models/UsersListUser.md) (implementation)

## Methods

### getUser

```php
public function getUser(): string
```

Get the user identifier string.

This returns the user identifier in the format expected by OpenFGA, typically "type:id" where type describes the kind of user and id is the unique identifier for that user.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersListUserInterface.php#L42)

#### Returns

`string` — The user identifier string

### jsonSerialize

```php
public function jsonSerialize(): string
```

Serialize the user to its JSON representation.

Returns the user identifier as a string for API serialization. This differs from most models which serialize to arrays.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersListUserInterface.php#L53)

#### Returns

`string` — The user identifier string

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
