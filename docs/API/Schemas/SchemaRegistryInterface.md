# SchemaRegistryInterface

Registry for managing schema definitions in the OpenFGA system.

This interface provides a centralized storage and retrieval system for schema objects, enabling registration and lookup of schemas by class name. The registry serves as the single source of truth for all schema definitions used throughout the OpenFGA SDK.

The registry supports dynamic schema registration during runtime and provides factory methods for creating new schema builders. This centralized approach ensures consistent validation behavior across all OpenFGA model objects and API responses.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`create()`](#create)
  - [`get()`](#get)
  - [`register()`](#register)

</details>

## Namespace

`OpenFGA\Schemas`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaRegistryInterface.php)

## Related Classes

- [SchemaRegistry](../Schemas/SchemaRegistry.md) (implementation)

## Methods

### create

```php
public static function create(string $className): SchemaBuilder
```

Create a new schema builder for the specified class.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaRegistryInterface.php#L29)

#### Parameters

| Name         | Type           | Description                    |
| ------------ | -------------- | ------------------------------ |
| `$className` | `class-string` | The fully qualified class name |

#### Returns

[`SchemaBuilder`](SchemaBuilder.md) — A new schema builder instance

### get

```php
public static function get(string $className): ?OpenFGA\Schemas\Schema
```

Retrieve a registered schema by class name.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaRegistryInterface.php#L37)

#### Parameters

| Name         | Type           | Description                    |
| ------------ | -------------- | ------------------------------ |
| `$className` | `class-string` | The fully qualified class name |

#### Returns

[`Schema`](Schema.md) &#124; `null` — The schema instance or null if not found

### register

```php
public static function register(Schema $schema): void
```

Register a schema in the registry.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Schemas/SchemaRegistryInterface.php#L44)

#### Parameters

| Name      | Type                  | Description                     |
| --------- | --------------------- | ------------------------------- |
| `$schema` | [`Schema`](Schema.md) | The schema instance to register |

#### Returns

`void`
