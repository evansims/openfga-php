# BatchCheckSingleResult

Represents the result of a single check within a batch check response.

Each result contains whether the check was allowed and, when the check could not be answered, the server's error as a CheckError with a message and an input error or internal error code.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`fromArray()`](#fromarray)
  - [`getAllowed()`](#getallowed)
  - [`getError()`](#geterror)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)
  - [`toArray()`](#toarray)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResult.php)

## Implements

- [`BatchCheckSingleResultInterface`](BatchCheckSingleResultInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [BatchCheckSingleResultInterface](../Models/BatchCheckSingleResultInterface.md) (interface)

## Constants

| Name            | Value                    | Description |
| --------------- | ------------------------ | ----------- |
| `OPENAPI_MODEL` | `BatchCheckSingleResult` |             |

## Methods

### Constructor

```php
public function __construct(?bool $allowed = null, ?OpenFGA\Models\CheckErrorInterface $error = null)
```

Create a new batch check single result.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResult.php#L41)

#### Parameters

| Name       | Type                                                          | Description                                                                                                        |
| ---------- | ------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------ |
| `$allowed` | `bool` &#124; `null`                                          | Whether this check was allowed                                                                                     |
| `$error`   | [`CheckErrorInterface`](CheckErrorInterface.md) &#124; `null` | The server's error if the check failed, for example new CheckError(message: '...', inputError: 'validation_error') |

### fromArray

```php
public static function fromArray(array<string, mixed> $data): static
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResult.php#L55)

#### Parameters

| Name    | Type                             | Description |
| ------- | -------------------------------- | ----------- |
| `$data` | `array`&lt;`string`, `mixed`&gt; |             |

#### Returns

`static`

#### Throws

- `InvalidArgumentException` — If the provided data structure is invalid
- `ReflectionException` — If schema reflection fails

### getAllowed

```php
public function getAllowed(): ?bool
```

Get whether this check was allowed.

Returns true if the user has the specified relationship with the object, false if they don't, or null if the check encountered an error.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResult.php#L100)

#### Returns

`bool` &#124; `null` — True if allowed, false if not allowed, null if error occurred

### getError

```php
public function getError(): ?OpenFGA\Models\CheckErrorInterface
```

Get any error that occurred during this check.

Returns the server's error if the check failed to complete successfully, or null if the check completed without errors. Read the text with `getMessage()`, such as "invalid relation: relation 'document#approver' not found", and the code with `getInputError()` or `getInternalError()`, such as "validation_error".

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResult.php#L109)

#### Returns

[`CheckErrorInterface`](CheckErrorInterface.md) &#124; `null` — The server's error, or null if no error

### jsonSerialize

```php
public function jsonSerialize(): array<string, mixed>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResult.php#L120)

#### Returns

`array`&lt;`string`, `mixed`&gt;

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResult.php#L85)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model

#### Throws

- `ReflectionException` — If schema reflection fails

### toArray

```php
public function toArray(): array<string, mixed>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/BatchCheckSingleResult.php#L141)

#### Returns

`array`&lt;`string`, `mixed`&gt;
