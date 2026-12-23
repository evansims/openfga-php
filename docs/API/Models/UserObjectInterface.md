# UserObjectInterface

Represents a user object in OpenFGA authorization model.

User objects are typed entities that can be subjects in authorization relationships. They consist of a type (for example 'user', 'group') and a unique identifier within that type.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getId()`](#getid)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UserObjectInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `Stringable`
- `JsonSerializable`

## Related Classes

- [UserObject](../Models/UserObject.md) (implementation)

## Methods

### getId

```php
public function getId(): string
```

Get the unique identifier of the user object.

The ID is unique within the context of the object type and represents the specific instance of the typed object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserObjectInterface.php#L36)

#### Returns

`string` — The object identifier

### getType

```php
public function getType(): string
```

Get the type of the user object.

The type defines the category or class of the object (for example 'user', 'group', 'organization') and must be defined in the authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserObjectInterface.php#L46)

#### Returns

`string` — The object type

### jsonSerialize

```php
public function jsonSerialize(): array
```

Serialize the user object to its JSON representation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserObjectInterface.php#L54)

#### Returns

`array{type: string, id: string}` — The serialized user object data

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
