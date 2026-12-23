# UsersetTreeDifferenceInterface

Defines a difference operation node in authorization evaluation trees.

UsersetTreeDifference represents a node in the userset evaluation tree that computes the difference between two child nodes, effectively calculating "users in base except those in subtract." This enables authorization patterns where access is granted to one group while explicitly excluding another.

Use this interface when working with authorization evaluation trees that contain difference operations, typically returned from expand operations.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getBase()`](#getbase)
  - [`getSubtract()`](#getsubtract)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeDifferenceInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [UsersetTreeDifference](../Models/UsersetTreeDifference.md) (implementation)

## Methods

### getBase

```php
public function getBase(): NodeInterface
```

Get the base node from which the subtract node will be removed.

This represents the initial node in the userset tree from which users will be subtracted to compute the final difference result.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeDifferenceInterface.php#L30)

#### Returns

[`NodeInterface`](NodeInterface.md) — The base node for the difference operation

### getSubtract

```php
public function getSubtract(): NodeInterface
```

Get the node representing users to subtract from the base.

This represents the node in the userset tree whose users should be removed from the base node to compute the final difference result.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeDifferenceInterface.php#L40)

#### Returns

[`NodeInterface`](NodeInterface.md) — The node to subtract from the base

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeDifferenceInterface.php#L46)

#### Returns

`array`&lt;`string`, `mixed`&gt;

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
