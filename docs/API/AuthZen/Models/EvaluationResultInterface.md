# EvaluationResultInterface

Represents the answer to one AuthZEN evaluation: whether the subject may perform the action on the resource. An evaluation returns one result, and a batch returns one for each item, in the order of the items.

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

Get the context the server returned with the decision. The server may return details here, such as why an evaluation in a batch failed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationResultInterface.php#L31)

#### Returns

`array&lt;`string`, `mixed`&gt;` &#124; `null` — The context, or null when the server returned none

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

Serialize the result for JSON encoding. The result is written as its decision and, when one is set, its context, which is always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/EvaluationResultInterface.php#L53)

#### Returns

`array&lt;`string`, `mixed`&gt;` — The serialized result, for example `[&#039;decision&#039; =&gt; true]`
