# EvaluationItem

One evaluation in an AuthZEN batch request, setting only what differs from the request's defaults.

Set any of a subject, action, resource and context, such as `new EvaluationItem(action: new Action('can_write'))` to ask the same question as the request with another action. The results come back in the order of the items.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItem.php)

## Implements

- [`EvaluationItemInterface`](EvaluationItemInterface.md)
- `JsonSerializable`
- [`ModelInterface`](../../Models/ModelInterface.md)

## Related Classes

- [EvaluationItemInterface](../../AuthZen/Models/EvaluationItemInterface.md) (interface)
- [EvaluationItems](../../AuthZen/Models/Collections/EvaluationItems.md) (collection)

## Constants

| Name            | Value                    | Description |
| --------------- | ------------------------ | ----------- |
| `OPENAPI_MODEL` | `EvaluationsItemRequest` |             |

## Methods

### Constructor

```php
public function __construct(
    SubjectInterface|null $subject = null,
    ActionInterface|null $action = null,
    ResourceInterface|null $resource = null,
    object|null $context = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItem.php#L38)

#### Parameters

| Name        | Type                                                      | Description                                                                                                                                           |
| ----------- | --------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$subject`  | [`SubjectInterface`](SubjectInterface.md) &#124; `null`   | The subject to ask about, or null to use the request's                                                                                                |
| `$action`   | [`ActionInterface`](ActionInterface.md) &#124; `null`     | The action to ask about, or null to use the request's                                                                                                 |
| `$resource` | [`ResourceInterface`](ResourceInterface.md) &#124; `null` | The resource to ask about, or null to use the request's                                                                                               |
| `$context`  | `object` &#124; `null`                                    | Values for conditions, for example `(object) ['ip' => '10.0.0.1']`, or null to use the request's; sent as `json_encode()` writes it, as for `check()` |

### getAction

```php
public function getAction(): ?OpenFGA\AuthZen\Models\ActionInterface
```

Get the action this evaluation asks about.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItem.php#L71)

#### Returns

[`ActionInterface`](ActionInterface.md) &#124; `null` — The action, or null to use the one the request sets

### getContext

```php
public function getContext(): ?object
```

Get the context this evaluation is made with.

The context supplies values that conditions in your authorization model read, such as the caller's IP address.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItem.php#L82)

#### Returns

`object` &#124; `null` — The context, or null to use the one the request sets

### getResource

```php
public function getResource(): ?OpenFGA\AuthZen\Models\ResourceInterface
```

Get the resource this evaluation asks about.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItem.php#L93)

#### Returns

[`ResourceInterface`](ResourceInterface.md) &#124; `null` — The resource, or null to use the one the request sets

### getSubject

```php
public function getSubject(): ?OpenFGA\AuthZen\Models\SubjectInterface
```

Get the subject this evaluation asks about.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItem.php#L104)

#### Returns

[`SubjectInterface`](SubjectInterface.md) &#124; `null` — The subject, or null to use the one the request sets

### jsonSerialize

```php
public function jsonSerialize(): stdClass|array
```

Serialize the evaluation for JSON encoding.

Only the fields the item sets are written, and an item that sets nothing is written as `{}`. The context is passed to `json_encode()` as it is, as `check()` sends its context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItem.php#L115)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `stdClass` — The serialized evaluation, for example `['action' => ['name' => 'can_write']]`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationItem.php#L52)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
