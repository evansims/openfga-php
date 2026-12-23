# EvaluationResultInterface

Represents the answer to one AuthZEN evaluation: whether the subject may perform the action on the resource.

An evaluation returns one result, and a batch returns one for each item, in the order of the items.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getContext()`](#getcontext)
  - [`getDecision()`](#getdecision)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationResultInterface.php)

## Implements

- [`ModelInterface`](../../Models/ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [EvaluationResult](../../AuthZen/Models/EvaluationResult.md) (implementation)

## Methods

### getContext

```php
public function getContext(): array<string, mixed>|null
```

Get the context the server returned with the decision.

The server may return details here, such as why an evaluation in a batch failed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationResultInterface.php#L31)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The context, or null when the server returned none

### getDecision

```php
public function getDecision(): bool
```

Get the decision.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationResultInterface.php#L40)

#### Returns

`bool` — True when the subject may perform the action on the resource, false otherwise

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

Serialize the result for JSON encoding.

The result is written as its decision and, when one is set, its context, which is always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationResultInterface.php#L53)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized result, for example `['decision' => true]`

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

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
