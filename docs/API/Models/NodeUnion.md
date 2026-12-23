# NodeUnion

Represents a union of multiple nodes in an authorization model tree.

When OpenFGA evaluates complex authorization rules, it often needs to combine results from multiple authorization paths. A NodeUnion contains a collection of nodes that should be evaluated together, typically representing an OR relationship where access is granted if any of the contained nodes grants access.

This is commonly used in authorization model structures where a user can have access through multiple different permission paths.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getNodes()`](#getnodes)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeUnion.php)

## Implements

- [`NodeUnionInterface`](NodeUnionInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [NodeUnionInterface](../Models/NodeUnionInterface.md) (interface)

## Constants

| Name            | Value       | Description |
| --------------- | ----------- | ----------- |
| `OPENAPI_MODEL` | `NodeUnion` |             |

## Methods

### Constructor

```php
public function __construct(array<int, NodeInterface> $nodes)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeUnion.php#L30)

#### Parameters

| Name     | Type                                                      | Description                            |
| -------- | --------------------------------------------------------- | -------------------------------------- |
| `$nodes` | `array`&lt;`int`, [`NodeInterface`](NodeInterface.md)&gt; | Array of node interfaces for the union |

### getNodes

```php
public function getNodes(): array<int, NodeInterface>
```

Get the collection of nodes that participate in this union.

Returns all the nodes that are combined in this union operation. The union result includes users from any of these nodes.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeUnion.php#L55)

#### Returns

`array`&lt;`int`, [`NodeInterface`](NodeInterface.md)&gt; — The array of nodes in the union

### jsonSerialize

```php
public function jsonSerialize(): array
```

Serialize the node union to its JSON representation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeUnion.php#L64)

#### Returns

`array{nodes: array<int, mixed>}` — The serialized node union data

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/NodeUnion.php#L39)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
