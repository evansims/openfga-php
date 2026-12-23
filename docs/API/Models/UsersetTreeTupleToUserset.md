# UsersetTreeTupleToUserset

Represents a tuple-to-userset operation node in authorization evaluation trees.

UsersetTreeTupleToUserset defines how to resolve users through tuple-to-userset mappings during authorization evaluation. It specifies which tuples to examine and how to compute the resulting usersets, enabling complex authorization patterns based on indirect relationships.

Use this when working with authorization evaluation trees that involve tuple-to-userset relationship resolution.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getComputed()`](#getcomputed)
  - [`getTupleset()`](#gettupleset)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeTupleToUserset.php)

## Implements

- [`UsersetTreeTupleToUsersetInterface`](UsersetTreeTupleToUsersetInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [UsersetTreeTupleToUsersetInterface](../Models/UsersetTreeTupleToUsersetInterface.md) (interface)

## Constants

| Name            | Value                        | Description |
| --------------- | ---------------------------- | ----------- |
| `OPENAPI_MODEL` | `UsersetTree.TupleToUserset` |             |

## Methods

### Constructor

```php
public function __construct(string $tupleset, array<int, ComputedInterface> $computed)
```

Create a tuple-to-userset node of an expanded tree.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeTupleToUserset.php#L35)

#### Parameters

| Name        | Type                                                              | Description                                                                                            |
| ----------- | ----------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------ |
| `$tupleset` | `string`                                                          | The object and relation whose tuples name the related objects, for example `'document:roadmap#parent'` |
| `$computed` | `array`&lt;`int`, [`ComputedInterface`](ComputedInterface.md)&gt; | The usersets of those objects, for example `[new Computed('folder:product#viewer')]`                   |

### getComputed

```php
public function getComputed(): array<int, ComputedInterface>
```

Get the array of computed usersets for the tuple-to-userset operation.

This returns a collection of computed userset references that define how to resolve the users from the tuple-to-userset mapping in the tree expansion.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeTupleToUserset.php#L62)

#### Returns

`array`&lt;`int`, [`ComputedInterface`](ComputedInterface.md)&gt; — Array of computed userset references

### getTupleset

```php
public function getTupleset(): string
```

Get the tupleset string identifying which tuples to use for computation.

This string identifies the specific tupleset that should be used to resolve users through the tuple-to-userset operation during tree expansion.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeTupleToUserset.php#L71)

#### Returns

`string` — The tupleset identifier string

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeTupleToUserset.php#L80)

#### Returns

`array{tupleset: string, computed: array<int, array{userset: string}>}`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/UsersetTreeTupleToUserset.php#L45)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
