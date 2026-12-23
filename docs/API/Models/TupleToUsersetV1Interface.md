# TupleToUsersetV1Interface

Defines a tuple-to-userset operation in authorization models.

TupleToUsersetV1 represents an authorization operation that computes usersets by following relationships from one object type to usersets on related objects. This enables complex authorization patterns like "users who can view a document are the editors of the parent folder" or "viewers of a resource are the members of the associated organization".

Use this interface when implementing authorization models that involve indirect relationships through tuple-to-userset operations.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getComputedUserset()`](#getcomputeduserset)
  - [`getTupleset()`](#gettupleset)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleToUsersetV1Interface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [TupleToUsersetV1](../Models/TupleToUsersetV1.md) (implementation)

## Methods

### getComputedUserset

```php
public function getComputedUserset(): ObjectRelationInterface
```

Get the userset that will be computed based on the tupleset.

This represents the object-relation pair that defines which userset should be computed for each tuple found in the tupleset. The computed userset determines the final set of users resulting from the tuple-to-userset operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleToUsersetV1Interface.php#L32)

#### Returns

[`ObjectRelationInterface`](ObjectRelationInterface.md) — The object-relation pair defining the computed userset

### getTupleset

```php
public function getTupleset(): ObjectRelationInterface
```

Get the tupleset (object-relation pair) that defines which tuples to use for computation.

This represents the object-relation pair that identifies which tuples should be examined to compute the final userset. For each matching tuple, the computed userset will be evaluated to determine the resulting users.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleToUsersetV1Interface.php#L43)

#### Returns

[`ObjectRelationInterface`](ObjectRelationInterface.md) — The object-relation pair defining the tupleset

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/TupleToUsersetV1Interface.php#L49)

#### Returns

`array{tupleset: array{object?: string, relation?: string}, computedUserset: array{object?: string, relation?: string}}`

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
