# RelationshipConditionInterface

Represents the condition a relationship tuple is written with. A conditional relationship holds only while a condition of the authorization model evaluates to true. The tuple names that condition and may store part of its context, such as the regions a grant allows, which OpenFGA combines with the context of each check. Use it to write a conditional tuple: it is the shape the API takes for a tuple&#039;s condition when you write the tuple, and returns when you read it.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`getContext()`](#getcontext)
  - [`getName()`](#getname)
  - [`jsonSerialize()`](#jsonserialize)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipConditionInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [RelationshipCondition](../Models/RelationshipCondition.md) (implementation)

## Methods

### getContext

```php
public function getContext(): array<array-key, mixed>|null

```

Get the context stored with the relationship. These values are evaluated together with the context given at check time, so a tuple can carry the values that belong to the grant itself, such as `[&#039;allowed&#039; =&gt; [&#039;us&#039;, &#039;ca&#039;]]`. A context read from the server may have integer keys when the stored JSON object has only numeric keys.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipConditionInterface.php#L31)

#### Returns

`array`&lt;`array-key`, `mixed`&gt; &#124; `null` — The stored context, or null if none was given

### getName

```php
public function getName(): string

```

Get the name of the condition the relationship is written with. The name refers to a condition defined in the authorization model, such as `in_region`.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipConditionInterface.php#L40)

#### Returns

`string` — The name of a condition in the authorization model

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>

```

Serialize the condition for JSON encoding. The condition is written as its name and, when one is set, its context, which is always written as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationshipConditionInterface.php#L51)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized condition, for example `[&#039;name&#039; =&gt; &#039;in_region&#039;]`
