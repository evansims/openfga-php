# RelationMetadata

Contains metadata information about a relation in your authorization model.

RelationMetadata provides additional context about how a relation behaves, including which user types can be directly assigned to it and source information for debugging. This helps with model validation and provides insights into your authorization structure.

Use this when you need to understand the constraints and properties of specific relations in your authorization model.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getDirectlyRelatedUserTypes()`](#getdirectlyrelatedusertypes)
  - [`getModule()`](#getmodule)
  - [`getSourceInfo()`](#getsourceinfo)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationMetadata.php)

## Implements

- [`RelationMetadataInterface`](RelationMetadataInterface.md)
- `JsonSerializable`
- [`ModelInterface`](ModelInterface.md)

## Related Classes

- [RelationMetadataInterface](../Models/RelationMetadataInterface.md) (interface)

## Constants

| Name            | Value              | Description |
| --------------- | ------------------ | ----------- |
| `OPENAPI_MODEL` | `RelationMetadata` |             |

## Methods

### Constructor

```php
public function __construct(
    string|null $module = null,
    RelationReferencesInterface|null $directlyRelatedUserTypes = null,
    SourceInfoInterface|null $sourceInfo = null,
)
```

Create new metadata for a relation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationMetadata.php#L36)

#### Parameters

| Name                        | Type                                                                                                | Description                                                                                         |
| --------------------------- | --------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------- |
| `$module`                   | `string` &#124; `null`                                                                              | The module that defines the relation, or null for none                                              |
| `$directlyRelatedUserTypes` | [`RelationReferencesInterface`](../Models/Collections/RelationReferencesInterface.md) &#124; `null` | The user types a tuple may give the relation to, such as `user` or `group#member`, or null for none |
| `$sourceInfo`               | [`SourceInfoInterface`](SourceInfoInterface.md) &#124; `null`                                       | The file that defines the relation, or null if not known                                            |

### getDirectlyRelatedUserTypes

```php
public function getDirectlyRelatedUserTypes(): ?OpenFGA\Models\Collections\RelationReferencesInterface
```

Get the user types that can be directly related through this relation.

This defines which types of users can have this relation to objects, providing type safety and helping with authorization model validation. For example, a "member" relation might allow "user" and "group" types.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationMetadata.php#L63)

#### Returns

[`RelationReferencesInterface`](../Models/Collections/RelationReferencesInterface.md) &#124; `null` — The directly related user types, or null if not specified

### getModule

```php
public function getModule(): ?string
```

Get the optional module name for organization.

This provides organizational information about which module or namespace contains the relation definition, helping with model organization and debugging.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationMetadata.php#L72)

#### Returns

`string` &#124; `null` — The module name, or null if not specified

### getSourceInfo

```php
public function getSourceInfo(): ?OpenFGA\Models\SourceInfoInterface
```

Get optional source file information for debugging and tooling.

This provides information about the source file where the relation was originally defined, which is useful for development tools, debugging, and error reporting.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationMetadata.php#L81)

#### Returns

[`SourceInfoInterface`](SourceInfoInterface.md) &#124; `null` — The source file information, or null if not available

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationMetadata.php#L90)

#### Returns

`array{module?: string, directly_related_user_types?: array<string, array{type: string, relation?: string, wildcard?: object, condition?: string}>, source_info?: array{file?: string}}`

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/RelationMetadata.php#L47)

#### Returns

[`SchemaInterface`](../Schemas/SchemaInterface.md) — The schema definition containing validation rules and property specifications for this model
