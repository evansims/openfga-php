# MetadataInterface

Represents metadata associated with OpenFGA authorization model components.

Metadata provides additional context and configuration information for authorization model elements. This includes module organization, relation-specific metadata, and source code information for debugging and development purposes.

Metadata helps with model organization, documentation, and tooling support for complex authorization models.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getModule()`](#getmodule)
  - [`getRelations()`](#getrelations)
  - [`getSourceInfo()`](#getsourceinfo)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/MetadataInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [Metadata](../Models/Metadata.md) (implementation)

## Methods

### getModule

```php
public function getModule(): string|null
```

Get the module name for this metadata.

Modules provide a way to organize and namespace authorization model components, similar to packages in programming languages. This helps with model organization and prevents naming conflicts in large authorization systems.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/MetadataInterface.php#L33)

#### Returns

`string` &#124; `null` — The module name, or null if not specified

### getRelations

```php
public function getRelations(): RelationMetadataCollection|null
```

Get the collection of relation metadata.

Relation metadata provides additional configuration and context for specific relations within a type definition. This can include documentation, constraints, or other relation-specific settings that enhance the authorization model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/MetadataInterface.php#L45)

#### Returns

[`RelationMetadataCollection`](../Models/Collections/RelationMetadataCollection.md) &#124; `null` — The relation metadata collection, or null if not specified

### getSourceInfo

```php
public function getSourceInfo(): SourceInfoInterface|null
```

Get the source code information for this metadata.

Source information provides debugging and development context by tracking where authorization model elements were defined. This is particularly useful for development tools and error reporting.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/MetadataInterface.php#L56)

#### Returns

[`SourceInfoInterface`](SourceInfoInterface.md) &#124; `null` — The source information, or null if not available

### jsonSerialize

```php
public function jsonSerialize(): array
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/MetadataInterface.php#L62)

#### Returns

`array{module?: string, relations?: array<string, mixed>, source_info?: array{file?: string}}`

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
