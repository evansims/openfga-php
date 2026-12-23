# RelationshipCondition

The condition a relationship tuple is written with: a condition's name and the context stored with it.

Pass one to `tuple()` or `TupleKey` to make a relationship conditional, such as `new RelationshipCondition('in_region', ['allowed' => ['us', 'ca']])`, and read one back from every tuple the server returns with a condition. The condition itself, its expression and parameters, belongs to the authorization model; see `Condition`.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getContext()`](#getcontext)
  - [`getName()`](#getname)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipCondition.php)

## Implements

- [`RelationshipConditionInterface`](RelationshipConditionInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [RelationshipConditionInterface](../Models/RelationshipConditionInterface.md) (interface)

## Constants

| Name            | Value                   | Description |
| --------------- | ----------------------- | ----------- |
| `OPENAPI_MODEL` | `RelationshipCondition` |             |

## Methods

### Constructor

```php
public function __construct(string $name, array<array-key, mixed>|null $context = null)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipCondition.php#L32)

#### Parameters

| Name       | Type                                              | Description                                                                                                           |
| ---------- | ------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| `$name`    | `string`                                          | The name of a condition in the authorization model, for example `'in_region'`                                         |
| `$context` | `array`&lt;`array-key`, `mixed`&gt; &#124; `null` | Optional values stored with the relationship, for example `['allowed' => ['us', 'ca']]`; always sent as a JSON object |

### getContext

```php
public function getContext(): ?array
```

Get the context stored with the relationship.

These values are evaluated together with the context given at check time, so a tuple can carry the values that belong to the grant itself, such as `['allowed' => ['us', 'ca']]`. A context read from the server may have integer keys when the stored JSON object has only numeric keys.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipCondition.php#L57)

#### Returns

`array`&lt;`array-key`, `mixed`&gt; &#124; `null` — The stored context, or null if none was given

### getName

```php
public function getName(): string
```

Get the name of the condition the relationship is written with.

The name refers to a condition defined in the authorization model, such as `in_region`.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipCondition.php#L66)

#### Returns

`string` — The name of a condition in the authorization model

### jsonSerialize

```php
public function jsonSerialize(): array
```

Serialize the condition for JSON encoding.

The condition is written as its name and, when one is set, its context, which is always written as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipCondition.php#L75)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized condition, for example `['name' => 'in_region']`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipCondition.php#L42)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
