# ResourceInterface

Represents the resource of an AuthZEN request: the object a subject wants to act on. A resource is identified by its type and id, such as `document` and `roadmap`, which OpenFGA reads as the object `document:roadmap`. Pass one to an evaluation, or read one back from a resource search.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getId()`](#getid)
  - [`getProperties()`](#getproperties)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)

</details>

## Namespace

`OpenFGA\AuthZen\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceInterface.php)

## Implements

- [`ModelInterface`](../../Models/ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [Resource](../../AuthZen/Models/Resource.md) (implementation)

## Methods

### getId

```php
public function getId(): string
```

Get the identifier of the resource within its type.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceInterface.php#L30)

#### Returns

`string` — The identifier, for example `'roadmap'`

### getProperties

```php
public function getProperties(): array<string, mixed>|null
```

Get the attributes sent with the resource. Properties carry extra facts about the resource, such as `['owner' => 'anne']`. They are always sent as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceInterface.php#L42)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The properties, or null when none were given

### getType

```php
public function getType(): string
```

Get the type of the resource. The type is one of the types in your authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceInterface.php#L53)

#### Returns

`string` — The type, for example `'document'`

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

Serialize the resource for JSON encoding. The resource is written as its type and id and, when they are set, its properties, which are always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceInterface.php#L66)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized resource, for example `['type' => 'document', 'id' => 'roadmap']`
