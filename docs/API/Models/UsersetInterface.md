# UsersetInterface

Defines the contract for userset specifications in authorization models.

A userset represents a collection of users that can be computed through various means: direct assignment, computed relationships, unions, intersections, or complex tuple-to-userset operations. This interface provides the foundation for all userset types used in OpenFGA authorization models.

Use this when defining how groups of users are identified and computed in your authorization system.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getComputedUserset()`](#getcomputeduserset)
  - [`getDifference()`](#getdifference)
  - [`getDirect()`](#getdirect)
  - [`getIntersection()`](#getintersection)
  - [`getTupleToUserset()`](#gettupletouserset)
  - [`getUnion()`](#getunion)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [Userset](../Models/Userset.md) (implementation)

## Methods

### getComputedUserset

```php
public function getComputedUserset(): ObjectRelationInterface|null
```

Get the computed userset specification for this userset.

A computed userset defines relationships that are derived from other relationships, allowing for indirect authorization patterns. When present, this specifies an object-relation pair that should be computed to determine the actual users.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetInterface.php#L32)

#### Returns

[`ObjectRelationInterface`](ObjectRelationInterface.md) &#124; `null` — The computed userset specification, or null if not used

### getDifference

```php
public function getDifference(): DifferenceV1Interface|null
```

Get the difference operation specification for this userset.

A difference operation represents a set subtraction where users are granted access based on one userset but explicitly excluded if they're in another. This enables sophisticated access control patterns like "all managers except those on leave."

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetInterface.php#L43)

#### Returns

[`DifferenceV1Interface`](DifferenceV1Interface.md) &#124; `null` — The difference operation specification, or null if not used

### getDirect

```php
public function getDirect(): object|null
```

Get the direct userset value for this userset.

A direct userset represents an immediate, explicit relationship without complex computation. This is typically used for simple membership patterns where users are directly assigned to a role or permission.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetInterface.php#L54)

#### Returns

`object` &#124; `null` — The direct userset value, or null if not used

### getIntersection

```php
public function getIntersection(): UsersetsInterface|null
```

Get the intersection operation specification for this userset.

An intersection operation represents users who must satisfy ALL of the specified usersets. This creates a logical AND operation where users are granted access only if they're in every userset within the intersection.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetInterface.php#L65)

#### Returns

[`UsersetsInterface`](../Models/Collections/UsersetsInterface.md) &#124; `null` — The collection of usersets to intersect, or null if not used

### getTupleToUserset

```php
public function getTupleToUserset(): TupleToUsersetV1Interface|null
```

Get the tuple-to-userset operation specification for this userset.

A tuple-to-userset operation computes users by examining existing relationships and following them to other usersets. This enables complex authorization patterns where permissions are inherited through relationship chains.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetInterface.php#L76)

#### Returns

[`TupleToUsersetV1Interface`](TupleToUsersetV1Interface.md) &#124; `null` — The tuple-to-userset operation specification, or null if not used

### getUnion

```php
public function getUnion(): UsersetsInterface|null
```

Get the union operation specification for this userset.

A union operation represents users who satisfy ANY of the specified usersets. This creates a logical OR operation where users are granted access if they're in at least one userset within the union.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetInterface.php#L87)

#### Returns

[`UsersetsInterface`](../Models/Collections/UsersetsInterface.md) &#124; `null` — The collection of usersets to unite, or null if not used

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetInterface.php#L100)

#### Returns

`array{computedUserset?: array{object?: string, relation?: string}, tupleToUserset?: array{tupleset: array{object?: string, relation?: string}, computedUserset: array{object?: string, relation?: string}}, union?: array<mixed>, intersection?: array<mixed>, difference?: array{base: array<mixed>, subtract: array<mixed>}, this?: object}`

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
