# ActionInterface

Represents the action of an AuthZEN request: what a subject wants to do with a resource.

OpenFGA reads the action's name as a relation in your authorization model, so `can_read` asks whether the subject has the `can_read` relation with the resource. Pass one to an evaluation, or read one back from an action search.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getName()`](#getname)
  - [`getProperties()`](#getproperties)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\AuthZen\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ActionInterface.php)

## Implements

- [`ModelInterface`](../../Models/ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [Action](../../AuthZen/Models/Action.md) (implementation)

## Methods

### getName

```php
public function getName(): string
```

Get the name of the action.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ActionInterface.php#L31)

#### Returns

`string` — The name, a relation in your authorization model, for example `'can_read'`

### getProperties

```php
public function getProperties(): array<string, mixed>|null
```

Get the attributes sent with the action.

Properties carry extra facts about the action, such as `['method' => 'GET']`. They are always sent as a JSON object, `{}` included.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ActionInterface.php#L43)

#### Returns

`array`&lt;`string`, `mixed`&gt; &#124; `null` — The properties, or null when none were given

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

Serialize the action for JSON encoding.

The action is written as its name and, when they are set, its properties, which are always written as a JSON object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Models/ActionInterface.php#L56)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The serialized action, for example `['name' => 'can_read']`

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
