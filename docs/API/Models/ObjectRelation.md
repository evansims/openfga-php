# ObjectRelation

Represents a reference to a specific relation on an object.

In authorization models, you often need to reference relationships between objects. An ObjectRelation identifies both the target object and the specific relation you're interested in, like "the owner of document:budget" or "editors of folder:reports."

This is commonly used in authorization rules where permissions depend on relationships with other objects in your system.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getObject()`](#getobject)
  - [`getRelation()`](#getrelation)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelation.php)

## Implements

- [`ObjectRelationInterface`](ObjectRelationInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [ObjectRelationInterface](../Models/ObjectRelationInterface.md) (interface)

## Constants

| Name            | Value            | Description |
| --------------- | ---------------- | ----------- |
| `OPENAPI_MODEL` | `ObjectRelation` |             |

## Methods

### Constructor

```php
public function __construct(?string $object = null, string $relation = '')
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelation.php#L34)

#### Parameters

| Name        | Type                   | Description                   |
| ----------- | ---------------------- | ----------------------------- |
| `$object`   | `string` &#124; `null` | The object identifier or null |
| `$relation` | `string`               | The non-empty relation name   |

#### Throws

- `InvalidArgumentException` — If relation is empty

### getObject

```php
public function getObject(): ?string
```

Get the object identifier in an object-relation pair.

The object represents the resource or entity being referenced, typically formatted as "type:id" where type describes the kind of resource.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelation.php#L62)

#### Returns

`string` &#124; `null` — The object identifier, or null if not specified

### getRelation

```php
public function getRelation(): string
```

Get the relation name that defines the type of relationship to the object.

The relation describes what kind of permission or relationship exists. Common examples include "owner," "viewer," "editor," "member."

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelation.php#L71)

#### Returns

`string` — The non-empty relation name

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelation.php#L80)

#### Returns

`array{object?: string, relation?: string}`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelation.php#L47)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
