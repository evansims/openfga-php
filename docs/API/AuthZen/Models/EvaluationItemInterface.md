# EvaluationItemInterface

Represents one evaluation in an AuthZEN batch request.

A batch request can set a subject, action, resource and context once for every evaluation, and each item sets only what differs, such as the action. Whatever an item leaves unset is taken from the request.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getAction()`](#getaction)
  - [`getContext()`](#getcontext)
  - [`getResource()`](#getresource)
  - [`getSubject()`](#getsubject)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItemInterface.php)

## Implements

- [`ModelInterface`](../../Models/ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [EvaluationItem](../../AuthZen/Models/EvaluationItem.md) (implementation)

## Methods

### getAction

```php
public function getAction(): ActionInterface|null
```

Get the action this evaluation asks about.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItemInterface.php#L31)

#### Returns

[`ActionInterface`](ActionInterface.md) &#124; `null` — The action, or null to use the one the request sets

### getContext

```php
public function getContext(): object|null
```

Get the context this evaluation is made with.

The context supplies values that conditions in your authorization model read, such as the caller's IP address.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItemInterface.php#L43)

#### Returns

`object` &#124; `null` — The context, or null to use the one the request sets

### getResource

```php
public function getResource(): ResourceInterface|null
```

Get the resource this evaluation asks about.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItemInterface.php#L52)

#### Returns

[`ResourceInterface`](ResourceInterface.md) &#124; `null` — The resource, or null to use the one the request sets

### getSubject

```php
public function getSubject(): SubjectInterface|null
```

Get the subject this evaluation asks about.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItemInterface.php#L61)

#### Returns

[`SubjectInterface`](SubjectInterface.md) &#124; `null` — The subject, or null to use the one the request sets

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>|stdClass
```

Serialize the evaluation for JSON encoding.

Only the fields the item sets are written, and an item that sets nothing is written as `{}`. The context is passed to `json_encode()` as it is, as `check()` sends its context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItemInterface.php#L75)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `stdClass` — The serialized evaluation, for example `['action' => ['name' => 'can_write']]`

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
