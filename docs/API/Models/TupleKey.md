# TupleKey

Represents a relationship tuple key defining a connection between user, relation, and object.

A TupleKey is the fundamental unit of authorization in OpenFGA, representing a specific relationship like "user:anne is reader of document:budget." It consists of three parts: user (who), relation (what type of access), and object (what resource), optionally with a condition for attribute-based access.

Use this when creating, querying, or managing specific relationships in your authorization system.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getCondition()`](#getcondition)
  - [`getObject()`](#getobject)
  - [`getRelation()`](#getrelation)
  - [`getUser()`](#getuser)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKey.php)

## Implements

- [`TupleKeyInterface`](TupleKeyInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [TupleKeyInterface](../Models/TupleKeyInterface.md) (interface)
- [TupleKeys](../Models/Collections/TupleKeys.md) (collection)

## Constants

| Name            | Value      | Description |
| --------------- | ---------- | ----------- |
| `OPENAPI_MODEL` | `TupleKey` |             |

## Methods

### Constructor

```php
public function __construct(
    string $user,
    string $relation,
    string $object,
    RelationshipConditionInterface|null $condition = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKey.php#L43)

#### Parameters

| Name         | Type                                                                                | Description                                                                            |
| ------------ | ----------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------- |
| `$user`      | `string`                                                                            | The user associated with the tuple key                                                 |
| `$relation`  | `string`                                                                            | The relation associated with the tuple key                                             |
| `$object`    | `string`                                                                            | The object associated with the tuple key                                               |
| `$condition` | [`RelationshipConditionInterface`](RelationshipConditionInterface.md) &#124; `null` | Optional condition for the tuple key, such as `new RelationshipCondition('in_region')` |

#### Throws

- [`ClientException`](../Exceptions/ClientException.md) — If the user or object has whitespace between other characters
- `InvalidArgumentException` — If translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getCondition

```php
public function getCondition(): ?OpenFGA\Models\RelationshipConditionInterface
```

Get the condition that constrains this relationship.

Conditions enable dynamic authorization by allowing relationships to be conditional based on runtime context, such as time of day, resource attributes, or other factors. When a condition is present, the relationship is only valid when the condition evaluates to true.

Write a tuple's condition as a `RelationshipCondition`, such as `new RelationshipCondition('in_region', ['allowed' => ['us']])`: the name of a condition in the authorization model and the context stored with the tuple. A tuple read from the server holds a `RelationshipCondition`; a tuple you built returns the condition you gave it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKey.php#L86)

#### Returns

[`RelationshipConditionInterface`](RelationshipConditionInterface.md) &#124; `null` — The condition the relationship is written with, or null if it has none

### getObject

```php
public function getObject(): string
```

Get the object in this relationship tuple.

The object represents the resource or entity that the permission or relationship applies to. For example, in "user:alice can view document:readme," the object would be "document:readme." Objects are typically formatted as "type:id" where type describes the kind of resource.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKey.php#L95)

#### Returns

`string` — The object identifier

### getRelation

```php
public function getRelation(): string
```

Get the relation that defines the type of relationship.

The relation describes what kind of permission or relationship exists between the user and object. For example, common relations include "owner," "viewer," "editor," "can_read," "can_write." Relations are defined in your authorization model and determine what actions are permitted.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKey.php#L104)

#### Returns

`string` — The relation name defining the type of relationship

### getUser

```php
public function getUser(): string
```

Get the user (subject) in this relationship tuple.

The user represents the entity that has the relationship to the object. This can be an individual user, a group, a role, or any other subject defined in your authorization model. For example, in "user:alice can view document:readme," the user would be "user:alice."

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKey.php#L113)

#### Returns

`string` — The user identifier

### jsonSerialize

```php
public function jsonSerialize(): array
```

Serialize the tuple key for JSON encoding.

This method prepares the tuple key data for API requests or storage, ensuring all components (user, relation, object, and optional condition) are properly formatted according to the OpenFGA API specification. The condition is written as its name and, when it has one, its context as a JSON object, whatever class it is, so a `Condition` is sent without its expression or parameters.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKey.php#L122)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized tuple key data ready for JSON encoding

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKey.php#L64)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
