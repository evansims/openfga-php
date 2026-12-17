# SubjectFilter

The type of subject an AuthZEN subject search returns. Use one to ask, for example, which users may read a document: `new SubjectFilter(&#039;user&#039;)`. The search returns every matching subject of that type.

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectFilter.php)

## Implements

- [`SubjectFilterInterface`](SubjectFilterInterface.md)
- `JsonSerializable`
- [`ModelInterface`](../../Models/ModelInterface.md)

## Related Classes

- [SubjectFilterInterface](../../AuthZen/Models/SubjectFilterInterface.md) (interface)

## Constants

| Name            | Value           | Description |
| --------------- | --------------- | ----------- |
| `OPENAPI_MODEL` | `SubjectFilter` |             |

## Methods

### getId

```php
public function getId(): ?string

```

Get the subject identifier sent with the filter. The AuthZEN search ignores it; the filter matches every subject of its type.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectFilter.php#L67)

#### Returns

`string` &#124; `null` — The identifier, for example `&#039;anne&#039;`, or null when none was given

### getProperties

```php
public function getProperties(): ?array

```

Get the attributes sent with the filter. Properties carry extra facts about the filter, such as `[&#039;department&#039; =&gt; &#039;sales&#039;]`. They are always sent as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectFilter.php#L78)

#### Returns

`array` &#124; `null` — The properties, or null when none were given

### getType

```php
public function getType(): string

```

Get the type of subject the search returns.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectFilter.php#L89)

#### Returns

`string` — The type, for example `&#039;user&#039;`

### jsonSerialize

```php
public function jsonSerialize(): array

```

Serialize the filter for JSON encoding. The filter is written as its type and, when they are set, its id and properties; properties are always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectFilter.php#L100)

#### Returns

`array` — The serialized filter, for example `[&#039;type&#039; =&gt; &#039;user&#039;]`

### schema

*<small>Implements AuthZen\Models\SubjectFilterInterface</small>*

```php
public function schema(): SchemaInterface

```

Get the schema definition for this model. This method returns the schema that defines the structure, validation rules, and serialization behavior for this model class. The schema is used for data validation, transformation, and ensuring consistency across API operations with the OpenFGA service. Each model&#039;s schema defines: - Required and optional properties - Data types and format constraints - Nested object relationships - Validation rules and business logic constraints The schema system enables the SDK to automatically validate incoming data, transform between different representations, and ensure compliance with the OpenFGA API specification.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ModelInterface.php#L52)

#### Returns

`SchemaInterface` — The schema definition containing validation rules and property specifications for this model
