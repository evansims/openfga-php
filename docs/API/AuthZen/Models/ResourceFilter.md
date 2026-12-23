# ResourceFilter

The type of resource an AuthZEN resource search returns.

Use one to ask, for example, which documents a user may read: `new ResourceFilter('document')`. The search returns every matching resource of that type.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getId()`](#getid)
  - [`getProperties()`](#getproperties)
  - [`getType()`](#gettype)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilter.php)

## Implements

- [`ResourceFilterInterface`](ResourceFilterInterface.md)
- `JsonSerializable`
- [`ModelInterface`](../../Models/ModelInterface.md)

## Related Classes

- [ResourceFilterInterface](../../AuthZen/Models/ResourceFilterInterface.md) (interface)

## Constants

| Name            | Value            | Description |
| --------------- | ---------------- | ----------- |
| `OPENAPI_MODEL` | `ResourceFilter` |             |

## Methods

### Constructor

```php
public function __construct(string $type, string|null $id = null, array<string, mixed>|null $properties = null)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilter.php#L36)

#### Parameters

| Name          | Type                                           | Description                                                                                        |
| ------------- | ---------------------------------------------- | -------------------------------------------------------------------------------------------------- |
| `$type`       | `string`                                       | The type of resource to search for, for example `'document'`                                       |
| `$id`         | `string` &#124; `null`                         | An optional resource identifier, which the search ignores                                          |
| `$properties` | `array`&lt;`string`, `mixed`&gt; &#124; `null` | Optional attributes of the filter, for example `['owner' => 'anne']`; always sent as a JSON object |

### getId

```php
public function getId(): ?string
```

Get the resource identifier sent with the filter.

The AuthZEN search ignores it; the filter matches every resource of its type.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilter.php#L67)

#### Returns

`string` &#124; `null` — The identifier, for example `'roadmap'`, or null when none was given

### getProperties

```php
public function getProperties(): ?array
```

Get the attributes sent with the filter.

Properties carry extra facts about the filter, such as `['owner' => 'anne']`. They are always sent as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilter.php#L78)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The properties, or null when none were given

### getType

```php
public function getType(): string
```

Get the type of resource the search returns.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilter.php#L89)

#### Returns

`string` — The type, for example `'document'`

### jsonSerialize

```php
public function jsonSerialize(): array
```

Serialize the filter for JSON encoding.

The filter is written as its type and, when they are set, its id and properties; properties are always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilter.php#L100)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized filter, for example `['type' => 'document']`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ResourceFilter.php#L49)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
