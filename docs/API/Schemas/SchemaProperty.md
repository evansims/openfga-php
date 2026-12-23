# SchemaProperty

Represents a single property definition within a schema.

This class defines the validation rules, type information, and metadata for individual properties of OpenFGA model objects. Each property specifies how a field should be validated, transformed, and mapped during object creation.

Properties support various data types including primitives (string, int, bool), complex objects, arrays, and collections, with optional validation constraints such as required status, default values, format restrictions, and enumeration limits.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getClassName()`](#getclassname)
  - [`getDefault()`](#getdefault)
  - [`getEnum()`](#getenum)
  - [`getFormat()`](#getformat)
  - [`getItems()`](#getitems)
  - [`getName()`](#getname)
  - [`getParameterName()`](#getparametername)
  - [`getType()`](#gettype)
  - [`isRequired()`](#isrequired)

</details>

## Namespace

`OpenFGA\Schemas`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php)

## Implements

- [`SchemaPropertyInterface`](SchemaPropertyInterface.md)

## Related Classes

- [SchemaPropertyInterface](../Schemas/SchemaPropertyInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    string $name,
    string $type,
    bool $required = false,
    mixed $default = null,
    string|null $format = null,
    array<string>|null $enum = null,
    ?array $items = null,
    ?string $className = null,
    string|null $parameterName = null,
)
```

Create a new schema property definition.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L43)

#### Parameters

| Name             | Type                                                          | Description                                                                                                                                                                                                                                                                  |
| ---------------- | ------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$name`          | `string`                                                      | The property name as it appears in the data                                                                                                                                                                                                                                  |
| `$type`          | `string`                                                      | The data type (string, integer, boolean, array, object, etc.)                                                                                                                                                                                                                |
| `$required`      | `bool`                                                        | Whether this property is required for validation                                                                                                                                                                                                                             |
| `$default`       | `mixed`                                                       | Default value to use when property is missing (for optional properties)                                                                                                                                                                                                      |
| `$format`        | `string` &#124; `null`                                        | Additional format constraint: 'date' (such as `2024-01-31`) or 'datetime' for a string; 'map' for an object, which then also accepts an array whose keys are all integers, because a decoded JSON object with numeric keys, such as `{"1": "a"}`, cannot be told from a list |
| `$enum`          | `array`&lt;`string`&gt; &#124; `null`                         | Array of allowed values for enumeration validation                                                                                                                                                                                                                           |
| `$items`         | `array{type: string, className?: class-string}` &#124; `null` | Type specification for array items (when type is 'array')                                                                                                                                                                                                                    |
| `$className`     | `class-string` &#124; `null`                                  | Fully qualified class name for object types                                                                                                                                                                                                                                  |
| `$parameterName` | `string` &#124; `null`                                        | Alternative parameter name for constructor mapping                                                                                                                                                                                                                           |

### getClassName

```php
public function getClassName(): ?string
```

Get the fully qualified class name for object types.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L60)

#### Returns

`class-string` &#124; `null` — Class name for object types or null if not an object type

### getDefault

```php
public function getDefault(): mixed
```

Get the default value to use when property is missing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L69)

#### Returns

`mixed` — Default value for optional properties

### getEnum

```php
public function getEnum(): ?array
```

Get the array of allowed values for enumeration validation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L78)

#### Returns

`array`&lt;`string`&gt; &#124; `null` — Array of allowed values or null if not an enumeration

### getFormat

```php
public function getFormat(): ?string
```

Get the additional format constraint for this property.

`date` on a `string` property requires a date such as `2024-01-31`, and `datetime` a date and time such as `2024-01-31T10:00:00Z`. `map` on an `object` property also accepts an array whose keys are all integers, because a decoded JSON object with numeric keys, such as `{"1": "a"}`, cannot be told from a list.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L87)

#### Returns

`string` &#124; `null` — The format constraint ('date', 'datetime' or 'map'), or null if none

### getItems

```php
public function getItems(): ?array
```

Get the type specification for array items.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L96)

#### Returns

`array{type: string, className?: class-string}` &#124; `null` — Type specification for array items or null

### getName

```php
public function getName(): string
```

Get the property name as it appears in the data.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L105)

#### Returns

`string` — The property name

### getParameterName

```php
public function getParameterName(): ?string
```

Get the alternative parameter name for constructor mapping.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L114)

#### Returns

`string` &#124; `null` — Alternative parameter name or null if using default mapping

### getType

```php
public function getType(): string
```

Get the data type for this property.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L123)

#### Returns

`string` — The data type (string, integer, boolean, array, object, etc.)

### isRequired

```php
public function isRequired(): bool
```

Check if this property is required for validation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaProperty.php#L132)

#### Returns

`bool` — True if the property is required, false otherwise
