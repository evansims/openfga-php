# ObjectRelationInterface

Represents an object-relation pair in OpenFGA authorization models.

Object-relation pairs are fundamental components that specify a relationship between a specific object and a relation type. They are commonly used in:

- Tuple definitions to specify what relationship exists
- Userset references to point to related objects
- Permission lookups to identify target resources

The pair consists of:

- Object: The target resource (for example, "document:readme," "folder:private")
- Relation: The type of relationship (for example, "viewer," "editor," "owner")

Examples:

- {object: "document:readme," relation: "viewer"}
- {object: "folder:private," relation: "owner"}
- {relation: "member"} (object can be omitted in some contexts)

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getObject()`](#getobject)
  - [`getRelation()`](#getrelation)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelationInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [ObjectRelation](../Models/ObjectRelation.md) (implementation)

## Methods

### getObject

```php
public function getObject(): ?string
```

Get the object identifier in an object-relation pair.

The object represents the resource or entity being referenced, typically formatted as "type:id" where type describes the kind of resource.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelationInterface.php#L40)

#### Returns

`string` &#124; `null` — The object identifier, or null if not specified

### getRelation

```php
public function getRelation(): string
```

Get the relation name that defines the type of relationship to the object.

The relation describes what kind of permission or relationship exists. Common examples include "owner," "viewer," "editor," "member."

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelationInterface.php#L50)

#### Returns

`string` — The non-empty relation name

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ObjectRelationInterface.php#L56)

#### Returns

`array{object?: string, relation?: string}`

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
