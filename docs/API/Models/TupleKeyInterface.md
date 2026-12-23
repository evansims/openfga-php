# TupleKeyInterface

Represents a tuple key that defines the components of a relationship in OpenFGA.

Tuple keys are the core data structure that defines relationships in the OpenFGA authorization system. They specify the essential components that together describe an authorization relationship: who (user), what (relation), and where (object), with optional conditional logic (condition).

The tuple key structure follows the pattern:

- **User**: The subject of the relationship (who has the permission)
- **Relation**: The type of permission or relationship being defined
- **Object**: The resource or entity the permission applies to
- **Condition**: Optional runtime constraints that must be satisfied

Examples of tuple keys:

- `user:alice` has `editor` relation to `document:readme`
- `group:engineering` has `member` relation to `user:bob`
- `user:contractor` has `read` relation to `file:confidential` when `time_constraint` is met

Tuple keys are used throughout OpenFGA operations:

- Writing relationships (creating authorization facts)
- Reading relationships (querying existing permissions)
- Authorization checks (evaluating access requests)
- Relationship expansion (understanding permission inheritance)

The flexible tuple key design enables OpenFGA to represent complex authorization patterns while maintaining efficient query performance and clear relationship semantics.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKeyInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [TupleKey](../Models/TupleKey.md) (implementation)

## Methods

### getCondition

```php
public function getCondition(): RelationshipConditionInterface|null
```

Get the condition that constrains this relationship.

Conditions enable dynamic authorization by allowing relationships to be conditional based on runtime context, such as time of day, resource attributes, or other factors. When a condition is present, the relationship is only valid when the condition evaluates to true.

Write a tuple's condition as a `RelationshipCondition`, such as `new RelationshipCondition('in_region', ['allowed' => ['us']])`: the name of a condition in the authorization model and the context stored with the tuple. A tuple read from the server holds a `RelationshipCondition`; a tuple you built returns the condition you gave it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKeyInterface.php#L58)

#### Returns

[`RelationshipConditionInterface`](RelationshipConditionInterface.md) &#124; `null` — The condition the relationship is written with, or null if it has none

### getObject

```php
public function getObject(): string
```

Get the object in this relationship tuple.

The object represents the resource or entity that the permission or relationship applies to. For example, in "user:alice can view document:readme," the object would be "document:readme." Objects are typically formatted as "type:id" where type describes the kind of resource.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKeyInterface.php#L69)

#### Returns

`string` — The object identifier

### getRelation

```php
public function getRelation(): string
```

Get the relation that defines the type of relationship.

The relation describes what kind of permission or relationship exists between the user and object. For example, common relations include "owner," "viewer," "editor," "can_read," "can_write." Relations are defined in your authorization model and determine what actions are permitted.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKeyInterface.php#L80)

#### Returns

`string` — The relation name defining the type of relationship

### getUser

```php
public function getUser(): string
```

Get the user (subject) in this relationship tuple.

The user represents the entity that has the relationship to the object. This can be an individual user, a group, a role, or any other subject defined in your authorization model. For example, in "user:alice can view document:readme," the user would be "user:alice."

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKeyInterface.php#L91)

#### Returns

`string` — The user identifier

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

Serialize the tuple key for JSON encoding.

This method prepares the tuple key data for API requests or storage, ensuring all components (user, relation, object, and optional condition) are properly formatted according to the OpenFGA API specification. The condition is written as its name and, when it has one, its context as a JSON object, whatever class it is, so a `Condition` is sent without its expression or parameters.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleKeyInterface.php#L105)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized tuple key data ready for JSON encoding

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
