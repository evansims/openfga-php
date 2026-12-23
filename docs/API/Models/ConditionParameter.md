# ConditionParameter

Represents a parameter type definition for ABAC conditions.

ConditionParameter defines the type structure for parameters used in attribute-based access control conditions. It specifies the data type (string, int, list, map, etc.) and, for a list or a map, the generic type of its elements.

Use this when defining the expected parameter types for conditions in your authorization model. The parameter's name is the key you give it in ConditionParameters.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getGenericTypes()`](#getgenerictypes)
  - [`getTypeName()`](#gettypename)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameter.php)

## Implements

- [`ConditionParameterInterface`](ConditionParameterInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [ConditionParameterInterface](../Models/ConditionParameterInterface.md) (interface)
- [ConditionParameters](../Models/Collections/ConditionParameters.md) (collection)

## Constants

| Name            | Value                   | Description |
| --------------- | ----------------------- | ----------- |
| `OPENAPI_MODEL` | `ConditionParamTypeRef` |             |

## Methods

### Constructor

```php
public function __construct(TypeName $typeName, ConditionGenericTypesInterface|null $genericTypes = null)
```

Create the type of a condition parameter, or of an element of a list or a map.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameter.php#L39)

#### Parameters

| Name            | Type                                                                                                      | Description                                                                              |
| --------------- | --------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------- |
| `$typeName`     | [`TypeName`](../Models/Enums/TypeName.md)                                                                 | The parameter's type (for example TypeName::LIST)                                        |
| `$genericTypes` | [`ConditionGenericTypesInterface`](../Models/Collections/ConditionGenericTypesInterface.md) &#124; `null` | The generic types of a list or map, in order (for example `string` for a `list<string>`) |

### getGenericTypes

```php
public function getGenericTypes(): ?OpenFGA\Models\Collections\ConditionGenericTypesInterface
```

Get the generic type parameters for complex types like maps and lists.

This provides the nested type information for complex parameter types. A list parameter's generic type is the type of its elements, and a map parameter's is the type of its values (map keys are always strings). The server sends an empty collection for a type with no generic types.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameter.php#L74)

#### Returns

[`ConditionGenericTypesInterface`](../Models/Collections/ConditionGenericTypesInterface.md) &#124; `null` — The generic types in order, or null when none were given

### getTypeName

```php
public function getTypeName(): OpenFGA\Models\Enums\TypeName
```

Get the primary type name of the parameter.

This returns the fundamental type of the condition parameter, such as string, int, bool, list, map, etc. This type information is used during condition evaluation to ensure type safety.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameter.php#L83)

#### Returns

[`TypeName`](../Models/Enums/TypeName.md) — The type name enum value for this parameter

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameter.php#L92)

#### Returns

`array`&lt;`'generic_types'` &#124; `'type_name'`, `'TYPE_NAME_ANY'` &#124; `'TYPE_NAME_BOOL'` &#124; `'TYPE_NAME_DOUBLE'` &#124; `'TYPE_NAME_DURATION'` &#124; `'TYPE_NAME_INT'` &#124; `'TYPE_NAME_IPADDRESS'` &#124; `'TYPE_NAME_LIST'` &#124; `'TYPE_NAME_MAP'` &#124; `'TYPE_NAME_STRING'` &#124; `'TYPE_NAME_TIMESTAMP'` &#124; `'TYPE_NAME_UINT'` &#124; `'TYPE_NAME_UNSPECIFIED'` &#124; `list`&lt;`array{generic_types?: array<int, mixed>, type_name: string}`&gt;&gt;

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameter.php#L49)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
