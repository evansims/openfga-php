# User

Represents a user or user specification in authorization contexts.

A User can represent different types of entities in your authorization system: a specific user object, a userset (group of users), a wildcard (all users of a type), or a complex difference operation between user groups.

This flexible model allows OpenFGA to handle various user identification patterns, from simple "user:alice" references to complex computed user groups based on relationships and rules.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getDifference()`](#getdifference)
  - [`getObject()`](#getobject)
  - [`getUserset()`](#getuserset)
  - [`getWildcard()`](#getwildcard)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/User.php)

## Implements

- [`UserInterface`](UserInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [UserInterface](../Models/UserInterface.md) (interface)

## Constants

| Name            | Value  | Description |
| --------------- | ------ | ----------- |
| `OPENAPI_MODEL` | `User` |             |

## Methods

### Constructor

```php
public function __construct(
    mixed $object = null,
    UsersetUserInterface|null $userset = null,
    TypedWildcardInterface|null $wildcard = null,
    DifferenceV1Interface|null $difference = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/User.php#L38)

#### Parameters

| Name          | Type                                                                | Description                                                   |
| ------------- | ------------------------------------------------------------------- | ------------------------------------------------------------- |
| `$object`     | `mixed`                                                             | The user object (string, UserObjectInterface, or other types) |
| `$userset`    | [`UsersetUserInterface`](UsersetUserInterface.md) &#124; `null`     | Optional userset user specification                           |
| `$wildcard`   | [`TypedWildcardInterface`](TypedWildcardInterface.md) &#124; `null` | Optional wildcard type specification                          |
| `$difference` | [`DifferenceV1Interface`](DifferenceV1Interface.md) &#124; `null`   | Optional difference operation                                 |

### getDifference

```php
public function getDifference(): ?OpenFGA\Models\DifferenceV1Interface
```

Get the difference operation for this user.

Difference operations enable sophisticated access control by subtracting one set of users from another, creating complex user definitions that include some users while explicitly excluding others. For example, "all editors except contractors" or "all organization members except suspended users."

This pattern is particularly useful for:

- Implementing exception-based access policies
- Temporary access restrictions without modifying base permissions
- Complex organizational hierarchies with exclusion rules
- Compliance scenarios requiring explicit user exclusions

When a difference operation is present, the authorization system evaluates both the base user set and the excluded user set, granting access only to users who match the base set but not the exclusion set.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/User.php#L67)

#### Returns

[`DifferenceV1Interface`](DifferenceV1Interface.md) &#124; `null` — The difference operation defining included and excluded user sets, or null if this is not a difference-based user

### getObject

```php
public function getObject(): OpenFGA\Models\UserObjectInterface|string|null
```

Get the user object representation.

User objects represent direct, concrete user identifiers within the authorization system. These can be structured objects with explicit type and ID properties, or simple string identifiers following the "type:id" convention for backward compatibility and convenience.

Examples of user object representations:

- Structured: UserObject with type="user" and id="alice"
- String format: "user:alice," "service:backup-agent," "bot:notification-service"

Direct user objects are the most straightforward way to assign permissions to specific, known entities in your system. They provide clear, unambiguous identification and are efficient for authorization queries.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/User.php#L76)

#### Returns

`string` &#124; [`UserObjectInterface`](UserObjectInterface.md) &#124; `null` — The direct user identifier as a structured object or string, or null if this is not a direct user reference

### getUserset

```php
public function getUserset(): ?OpenFGA\Models\UsersetUserInterface
```

Get the userset reference for this user.

Usersets define dynamic user groups through relationships to other objects, enabling permissions that automatically adapt as relationships change in your system. A userset specifies users indirectly by describing a relationship pattern, such as "all editors of document:readme" or "all members of group:engineering."

Usersets are powerful because they:

- Automatically include/exclude users as relationships change
- Reduce the need for explicit permission management
- Enable permission inheritance and delegation patterns
- Support complex organizational structures and role hierarchies

When authorization checks encounter usersets, OpenFGA recursively evaluates the referenced relationships to determine the actual set of users that have access through this indirect relationship.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/User.php#L132)

#### Returns

[`UsersetUserInterface`](UsersetUserInterface.md) &#124; `null` — The userset definition specifying users through relationships, or null if this is not a userset-based user

### getWildcard

```php
public function getWildcard(): ?OpenFGA\Models\TypedWildcardInterface
```

Get the wildcard definition for this user.

Wildcards represent all users of a specific type, enabling broad, type-based permissions without enumerating individual users. This pattern is particularly useful for organization-wide permissions, public access scenarios, or when you want to grant access to all users matching certain criteria.

Common wildcard use cases:

- "All employees can access the company directory"
- "All authenticated users can read public documents"
- "All service accounts can write to audit logs"
- "All users in the organization can view the org chart"

Wildcards are efficient for authorization because they don't require maintaining explicit relationships for every user, while still providing type-safe access control based on user categorization.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/User.php#L141)

#### Returns

[`TypedWildcardInterface`](TypedWildcardInterface.md) &#124; `null` — The wildcard definition specifying the user type, or null if this is not a wildcard user

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

Serialize the user for JSON encoding.

This method prepares the user data for API communication with the OpenFGA service, converting the user representation into the format expected by the OpenFGA API. The serialization handles all user types (direct objects, usersets, wildcards, and difference operations) and ensures the resulting structure matches the OpenFGA API specification.

Only the appropriate user type fields are included in the output:

- Direct users include object field with type:id or structured object
- Usersets include userset field with type, id, and relation
- Wildcards include wildcard field with type specification
- Difference operations include difference field with base and subtract sets

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/User.php#L152)

#### Returns

`array`&lt;`string`, `mixed`&gt; — User data formatted for JSON encoding with the appropriate user type representation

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/User.php#L50)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
