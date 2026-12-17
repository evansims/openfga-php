# Resource

The object an AuthZEN request asks about, such as a document, folder or repository. Create one with the type and id of an object in your authorization model, such as `new Resource(&#039;document&#039;, &#039;roadmap&#039;)`, to ask whether a subject may act on it. A resource search returns its results as resources too.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)

- [`getId()`](#getid)
  - [`getProperties()`](#getproperties)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Resource.php)

## Implements

- [`ResourceInterface`](ResourceInterface.md)
- `JsonSerializable`
- [`ModelInterface`](../../Models/ModelInterface.md)

## Related Classes

- [ResourceInterface](../../AuthZen/Models/ResourceInterface.md) (interface)

## Constants

| Name            | Value      | Description |
| --------------- | ---------- | ----------- |
| `OPENAPI_MODEL` | `Resource` |             |

## Methods

### getId

```php
public function getId(): string

```

Get the identifier of the resource within its type.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Resource.php#L69)

#### Returns

`string` — The identifier, for example `&#039;roadmap&#039;`

### getProperties

```php
public function getProperties(): ?array

```

Get the attributes sent with the resource. Properties carry extra facts about the resource, such as `[&#039;owner&#039; =&gt; &#039;anne&#039;]`. They are always sent as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Resource.php#L80)

#### Returns

`array` &#124; `null` — The properties, or null when none were given

### getType

```php
public function getType(): string

```

Get the type of the resource. The type is one of the types in your authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Resource.php#L91)

#### Returns

`string` — The type, for example `&#039;document&#039;`

### jsonSerialize

```php
public function jsonSerialize(): array

```

Serialize the resource for JSON encoding. The resource is written as its type and id and, when they are set, its properties, which are always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Resource.php#L102)

#### Returns

`array` — The serialized resource, for example `[&#039;type&#039; =&gt; &#039;document&#039;, &#039;id&#039; =&gt; &#039;roadmap&#039;]`

### schema

*<small>Implements AuthZen\Models\ResourceInterface</small>*

```php
public function schema(): SchemaInterface

```

Get the schema definition for this model. This method returns the schema that defines the structure, validation rules, and serialization behavior for this model class. The schema is used for data validation, transformation, and ensuring consistency across API operations with the OpenFGA service. Each model&#039;s schema defines: - Required and optional properties - Data types and format constraints - Nested object relationships - Validation rules and business logic constraints The schema system enables the SDK to automatically validate incoming data, transform between different representations, and ensure compliance with the OpenFGA API specification.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ModelInterface.php#L52)

#### Returns

`SchemaInterface` — The schema definition containing validation rules and property specifications for this model
