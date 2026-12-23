# NodeInterface

Represents a node in a userset tree structure.

Nodes are fundamental building blocks in OpenFGA's authorization model that represent different types of relationships and operations within the access control evaluation tree.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getDifference()`](#getdifference)
  - [`getIntersection()`](#getintersection)
  - [`getLeaf()`](#getleaf)
  - [`getName()`](#getname)
  - [`getUnion()`](#getunion)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [Node](../Models/Node.md) (implementation)

## Methods

### getDifference

```php
public function getDifference(): ?OpenFGA\Models\UsersetTreeDifferenceInterface
```

Get the difference operation for this node.

The difference operation represents a set subtraction where users from one set are excluded from another set.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeInterface.php#L26)

#### Returns

[`UsersetTreeDifferenceInterface`](UsersetTreeDifferenceInterface.md) &#124; `null` — The difference operation or null if not applicable

### getIntersection

```php
public function getIntersection(): NodeUnionInterface|self|null
```

Get the intersection operation for this node.

The intersection operation represents the common elements between multiple usersets in the authorization tree.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeInterface.php#L36)

#### Returns

[`NodeUnionInterface`](NodeUnionInterface.md) &#124; `self` &#124; `null` — The intersection node or null if not applicable

### getLeaf

```php
public function getLeaf(): ?OpenFGA\Models\LeafInterface
```

Get the leaf node if this is a terminal node.

Leaf nodes represent the actual users, computed usersets, or tuple-to-userset relationships at the end of the evaluation tree.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeInterface.php#L46)

#### Returns

[`LeafInterface`](LeafInterface.md) &#124; `null` — The leaf node or null if this is not a leaf

### getName

```php
public function getName(): string
```

Get the name identifier for this node.

The name is used to identify the node within the authorization model and corresponds to relation names or other identifiers.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeInterface.php#L56)

#### Returns

`string` — The node name

### getUnion

```php
public function getUnion(): NodeUnionInterface|self|null
```

Get the union operation for this node.

The union operation represents the combination of multiple usersets where users from any of the sets are included in the result.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeInterface.php#L66)

#### Returns

[`NodeUnionInterface`](NodeUnionInterface.md) &#124; `self` &#124; `null` — The union node or null if not applicable

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

Serialize the node to its JSON representation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeInterface.php#L74)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized node data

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
