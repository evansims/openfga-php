# SubjectInterface

Represents the subject of an AuthZEN request: the user, service or other principal asking for access.

A subject is identified by its type and id, such as `user` and `anne`, which OpenFGA reads as the user `user:anne`. Pass one to an evaluation to ask whether it may act on a resource, or read one back from a subject search.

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectInterface.php)

## Implements

- [`ModelInterface`](../../Models/ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [Subject](../../AuthZen/Models/Subject.md) (implementation)

## Methods

### getId

```php
public function getId(): string
```

Get the identifier of the subject within its type.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectInterface.php#L31)

#### Returns

`string` — The identifier, for example `'anne'`

### getProperties

```php
public function getProperties(): array<string, mixed>|null
```

Get the attributes sent with the subject.

Properties carry extra facts about the subject, such as `['department' => 'sales']`. They are always sent as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectInterface.php#L43)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The properties, or null when none were given

### getType

```php
public function getType(): string
```

Get the type of the subject.

The type is one of the types in your authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectInterface.php#L54)

#### Returns

`string` — The type, for example `'user'`

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

Serialize the subject for JSON encoding.

The subject is written as its type and id and, when they are set, its properties, which are always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/SubjectInterface.php#L67)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized subject, for example `['type' => 'user', 'id' => 'anne']`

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
