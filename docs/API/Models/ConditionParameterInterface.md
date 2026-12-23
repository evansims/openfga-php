# ConditionParameterInterface

Defines a parameter type for use in authorization conditions.

ConditionParameter represents the type definition for parameters that can be passed to conditions during authorization evaluation. This includes simple types like strings and integers, as well as complex types like lists and maps with their own generic type parameters.

Use this interface when defining conditions that accept typed parameters, ensuring type safety during authorization evaluation.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getGenericTypes()`](#getgenerictypes)
  - [`getTypeName()`](#gettypename)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameterInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [ConditionParameter](../Models/ConditionParameter.md) (implementation)

## Methods

### getGenericTypes

```php
public function getGenericTypes(): ?OpenFGA\Models\Collections\ConditionGenericTypesInterface
```

Get the generic type parameters for complex types like maps and lists.

This provides the nested type information for complex parameter types. A list parameter's generic type is the type of its elements, and a map parameter's is the type of its values (map keys are always strings). The server sends an empty collection for a type with no generic types.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameterInterface.php#L34)

#### Returns

[`ConditionGenericTypesInterface`](../Models/Collections/ConditionGenericTypesInterface.md) &#124; `null` — The generic types in order, or null when none were given

### getTypeName

```php
public function getTypeName(): TypeName
```

Get the primary type name of the parameter.

This returns the fundamental type of the condition parameter, such as string, int, bool, list, map, etc. This type information is used during condition evaluation to ensure type safety.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameterInterface.php#L45)

#### Returns

[`TypeName`](../Models/Enums/TypeName.md) — The type name enum value for this parameter

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/ConditionParameterInterface.php#L51)

#### Returns

`array`&lt;`'generic_types'` &#124; `'type_name'`, `'TYPE_NAME_ANY'` &#124; `'TYPE_NAME_BOOL'` &#124; `'TYPE_NAME_DOUBLE'` &#124; `'TYPE_NAME_DURATION'` &#124; `'TYPE_NAME_INT'` &#124; `'TYPE_NAME_IPADDRESS'` &#124; `'TYPE_NAME_LIST'` &#124; `'TYPE_NAME_MAP'` &#124; `'TYPE_NAME_STRING'` &#124; `'TYPE_NAME_TIMESTAMP'` &#124; `'TYPE_NAME_UINT'` &#124; `'TYPE_NAME_UNSPECIFIED'` &#124; `list`&lt;`array{generic_types?: array<int, mixed>, type_name: string}`&gt;&gt;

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

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
