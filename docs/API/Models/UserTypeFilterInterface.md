# UserTypeFilterInterface

Represents the type of user a list users request returns.

OpenFGA lists the users of one type at a time, so a listUsers() call needs a filter that says which. Without a relation, the filter returns the users of that type, including those who have access through a group. With a relation, it returns the usersets of that type and relation that have access, such as 'group:engineering#member', instead of the people in them.

Examples:

- Type "user" returns users such as "user:anne"
- Type "group" with relation "member" returns usersets such as "group:engineering#member"

OpenFGA v1.23.1 accepts exactly one filter per request, so make one call for each type of user.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getRelation()`](#getrelation)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilterInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [UserTypeFilter](../Models/UserTypeFilter.md) (implementation)

## Methods

### getRelation

```php
public function getRelation(): ?string
```

Get the relation of the usersets to return.

When set, the request returns usersets such as 'group:engineering#member', for the type 'group' and the relation 'member', instead of single users.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilterInterface.php#L35)

#### Returns

`string` &#124; `null` — The relation (for example 'member'), or null to return users of the type

### getType

```php
public function getType(): string
```

Get the type of user to return.

This is the type of the users in the answer, not of the object whose users are listed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilterInterface.php#L44)

#### Returns

`string` — The user type (for example 'user' or 'group')

### jsonSerialize

```php
public function jsonSerialize(): array<'relation'|'type', string>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UserTypeFilterInterface.php#L50)

#### Returns

`array`&lt;`'relation'` &#124; `'type'`, `string`&gt;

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
