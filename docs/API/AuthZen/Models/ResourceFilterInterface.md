# ResourceFilterInterface

Represents the resource side of an AuthZEN resource search: the type of resource you want back.

A resource search asks which resources of a type a subject may perform an action on, so the filter needs only that type. An id may be sent, but the search ignores it.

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
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilterInterface.php)

## Implements

- [`ModelInterface`](../../Models/ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [ResourceFilter](../../AuthZen/Models/ResourceFilter.md) (implementation)

## Methods

### getId

```php
public function getId(): string|null
```

Get the resource identifier sent with the filter.

The AuthZEN search ignores it; the filter matches every resource of its type.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilterInterface.php#L32)

#### Returns

`string` &#124; `null` — The identifier, for example `'roadmap'`, or null when none was given

### getProperties

```php
public function getProperties(): array<string, mixed>|null
```

Get the attributes sent with the filter.

Properties carry extra facts about the filter, such as `['owner' => 'anne']`. They are always sent as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilterInterface.php#L44)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The properties, or null when none were given

### getType

```php
public function getType(): string
```

Get the type of resource the search returns.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilterInterface.php#L53)

#### Returns

`string` — The type, for example `'document'`

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

Serialize the filter for JSON encoding.

The filter is written as its type and, when they are set, its id and properties; properties are always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilterInterface.php#L66)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized filter, for example `['type' => 'document']`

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
