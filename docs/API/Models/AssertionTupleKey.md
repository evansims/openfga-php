# AssertionTupleKey

Represents a tuple key used for testing authorization model assertions.

An AssertionTupleKey defines the specific user, relation, and object combination that should be tested in authorization model assertions. This is used to verify that your authorization model behaves correctly by testing whether specific authorization questions return the expected results.

Use this when creating test cases to validate your authorization rules and ensure your permission model works as intended.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getObject()`](#getobject)
  - [`getRelation()`](#getrelation)
  - [`getUser()`](#getuser)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/AssertionTupleKey.php)

## Implements

- [`AssertionTupleKeyInterface`](AssertionTupleKeyInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [AssertionTupleKeyInterface](../Models/AssertionTupleKeyInterface.md) (interface)

## Constants

| Name            | Value               | Description |
| --------------- | ------------------- | ----------- |
| `OPENAPI_MODEL` | `AssertionTupleKey` |             |

## Methods

### Constructor

```php
public function __construct(string $user, string $relation, string $object)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AssertionTupleKey.php#L32)

#### Parameters

| Name        | Type     | Description                                       |
| ----------- | -------- | ------------------------------------------------- |
| `$user`     | `string` | The user identifier for the assertion tuple key   |
| `$relation` | `string` | The relation name for the assertion tuple key     |
| `$object`   | `string` | The object identifier for the assertion tuple key |

### getObject

```php
public function getObject(): string
```

Get the object being tested in the assertion.

This represents the resource or entity that the assertion is testing access to. In assertion testing, this is the object part of the tuple being validated against the authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AssertionTupleKey.php#L59)

#### Returns

`string` — The object identifier being tested

### getRelation

```php
public function getRelation(): string
```

Get the relation being tested in the assertion.

This represents the type of relationship or permission being tested in the assertion. It defines what kind of access is being validated between the user and object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AssertionTupleKey.php#L68)

#### Returns

`string` — The relation name being tested

### getUser

```php
public function getUser(): string
```

Get the user being tested in the assertion.

This represents the subject (user, group, role, etc.) whose access is being tested in the assertion. It's the entity for which we're validating whether they have the specified relation to the object.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AssertionTupleKey.php#L77)

#### Returns

`string` — The user identifier being tested

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AssertionTupleKey.php#L86)

#### Returns

`array{user: string, relation: string, object: string}`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AssertionTupleKey.php#L43)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
