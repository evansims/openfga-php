# Subject

The user, service or other principal an AuthZEN request asks about.

Create one with the type and id of a user in your authorization model, such as `new Subject('user', 'anne')`, to ask whether that user may perform an action on a resource. A subject search returns its results as subjects too.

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Subject.php)

## Implements

- [`SubjectInterface`](SubjectInterface.md)
- `JsonSerializable`
- [`ModelInterface`](../../Models/ModelInterface.md)

## Related Classes

- [Subjects](../../AuthZen/Models/Collections/Subjects.md) (collection)
- [SubjectInterface](../../AuthZen/Models/SubjectInterface.md) (interface)

## Constants

| Name            | Value     | Description |
| --------------- | --------- | ----------- |
| `OPENAPI_MODEL` | `Subject` |             |

## Methods

### Constructor

```php
public function __construct(string $type, string $id, array<string, mixed>|null $properties = null)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Subject.php#L38)

#### Parameters

| Name          | Type                                           | Description                                                                                               |
| ------------- | ---------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| `$type`       | `string`                                       | The subject's type in your authorization model, for example `'user'`                                      |
| `$id`         | `string`                                       | The subject's identifier within its type, for example `'anne'`                                            |
| `$properties` | `array`&lt;`string`, `mixed`&gt; &#124; `null` | Optional attributes of the subject, for example `['department' => 'sales']`; always sent as a JSON object |

### getId

```php
public function getId(): string
```

Get the identifier of the subject within its type.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Subject.php#L69)

#### Returns

`string` — The identifier, for example `'anne'`

### getProperties

```php
public function getProperties(): ?array
```

Get the attributes sent with the subject.

Properties carry extra facts about the subject, such as `['department' => 'sales']`. They are always sent as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Subject.php#L80)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The properties, or null when none were given

### getType

```php
public function getType(): string
```

Get the type of the subject.

The type is one of the types in your authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Subject.php#L91)

#### Returns

`string` — The type, for example `'user'`

### jsonSerialize

```php
public function jsonSerialize(): array
```

Serialize the subject for JSON encoding.

The subject is written as its type and id and, when they are set, its properties, which are always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Subject.php#L102)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized subject, for example `['type' => 'user', 'id' => 'anne']`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/Subject.php#L51)

#### Returns

[`SchemaInterface`](../../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
