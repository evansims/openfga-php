# AuthorizationModelInterface

Represents an OpenFGA authorization model that defines permission structures.

Authorization models are the core configuration that defines how permissions work in your application. They specify the types of objects in your system, the relationships that can exist between users and those objects, and the rules that govern how permissions are computed and inherited.

An authorization model consists of:

- Type definitions that describe object types and their possible relations
- Optional conditions that enable context-based authorization decisions
- Schema version information for compatibility and evolution
- Unique model ID for versioning and deployment tracking

Authorization models serve as the blueprint for all authorization decisions, defining the permission logic that OpenFGA uses when evaluating check requests. They can be expressed in both JSON format (for API operations) and DSL format (for human readability and management).

Models support versioning, allowing you to evolve your authorization logic over time while maintaining compatibility with existing data and applications. Each model version is immutable once created, ensuring consistent behavior and enabling safe rollbacks when needed.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`dsl()`](#dsl)
  - [`getConditions()`](#getconditions)
  - [`getId()`](#getid)
  - [`getSchemaVersion()`](#getschemaversion)
  - [`getTypeDefinitions()`](#gettypedefinitions)
  - [`jsonSerialize()`](#jsonserialize)
  - [`schema()`](#schema)

</details>

## Namespace

`OpenFGA\Models`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Models/AuthorizationModelInterface.php)

## Implements

- [`ModelInterface`](ModelInterface.md)
- `JsonSerializable`

## Related Classes

- [AuthorizationModel](../Models/AuthorizationModel.md) (implementation)

## Methods

### dsl

```php
public function dsl(): string
```

Generate a DSL (Domain Specific Language) representation of this authorization model.

The DSL provides a human-readable, text-based format for expressing authorization models that is easier to understand, review, and modify than raw JSON. The DSL format uses a syntax similar to configuration languages, making it accessible to both developers and non-technical stakeholders who need to understand or modify permission structures.

The DSL representation includes:

- Type definitions with their relations and inheritance rules
- Human-readable relation definitions and computed permissions, with each nested union, intersection or difference in parentheses, so each parenthesis level holds one kind of operator as the OpenFGA CLI reads
- The condition each type restriction names, such as `[user with in_region]`
- The conditions, ordered by name, with their parameters and expressions, as `condition` blocks after the type definitions

Parsing reads each block's expression to the "}" that closes its "{", counting braces outside CEL string literals and `//` comments, and drops a "#" comment outside a string or a `//` comment. Some models are written by the same rules as any other but have no DSL that parsing reads back as the same model. Parsing refuses the text for a type or relation name that is not a name as the OpenFGA CLI reads one (a letter or "_", then letters, digits, "_" or "-", or then runs of letters, digits and "_" joined by single ".", "/" or "-"), such as `-x` or `a..b`, or that is a keyword of the CLI's own (and, condition, define, false, from, in, null, or, relations, true, with), all of which the server accepts; for a parameter type the DSL cannot express, such as TypeName::ANY or a list without a generic type (`any`, `list`); for a parameter name, or a condition name in a block or after `with`, that is not an identifier (a letter or "_", then letters, digits, "_" or "-"); for a parameter name, or a condition name in a block, that is a parameter type word, such as `int`; and for a condition name after `with` that is one of those keywords or model, schema, type, relation, module or extend. Parsing also trims an expression's leading and trailing whitespace, so an expression written with any reads back without it. A direct assignment is written where it occurs, so one that is not the first term of a relation is written as in `viewer or [user]`: parsing reads it back, but the OpenFGA CLI requires a direct assignment to come first.

This format is particularly valuable for:

- Documentation and code reviews
- Version control and change tracking
- Model debugging and testing
- Administrative interfaces and tooling

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AuthorizationModelInterface.php#L82)

#### Returns

`string` — The authorization model expressed in OpenFGA DSL format for human readability

### getConditions

```php
public function getConditions(): ConditionsInterface|null
```

Get the conditions defined in this authorization model.

Conditions enable attribute-based access control (ABAC) by allowing relationships to be conditional based on runtime context and parameters. When conditions are present in the model, they can be referenced in relationship tuples to create dynamic authorization rules that consider factors such as:

- Time-based restrictions (business hours, expiration dates)
- Resource attributes (document classification, geographic location)
- User context (department, role level, current project)
- Environmental factors (IP address, device type, authentication method)

Conditions are evaluated during authorization checks, and relationships with conditions are only considered valid when the condition evaluates to true given the current context parameters.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AuthorizationModelInterface.php#L102)

#### Returns

[`ConditionsInterface`](../Models/Collections/ConditionsInterface.md) &#124; `null` — The collection of reusable conditions defined in this model, or null if no conditions are defined

### getId

```php
public function getId(): string
```

Get the unique identifier for this authorization model.

The model ID serves as a unique identifier for this specific version of the authorization model within the OpenFGA system. This ID is generated by the OpenFGA service when the model is created and is used to:

- Reference this model in API operations
- Track model versions and deployment history
- Ensure consistency across different services and environments
- Enable model rollbacks and A/B testing scenarios

Each model ID is unique within a store, allowing multiple model versions to coexist and enabling gradual migration between authorization schemas.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AuthorizationModelInterface.php#L120)

#### Returns

`string` — The globally unique identifier for this authorization model version

### getSchemaVersion

```php
public function getSchemaVersion(): SchemaVersion
```

Get the schema version of this authorization model.

The schema version indicates which version of the OpenFGA authorization model specification this model conforms to. Different schema versions may support different features, syntax variations, or behavioral semantics. This version information ensures:

- Proper interpretation of model structures and syntax
- Compatibility checking between client and server versions
- Feature availability and validation logic
- Migration paths between different OpenFGA versions

The schema version enables the OpenFGA service to correctly parse and execute authorization logic according to the appropriate specification.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AuthorizationModelInterface.php#L139)

#### Returns

[`SchemaVersion`](../Models/Enums/SchemaVersion.md) — The schema version enumeration indicating the model format specification

### getTypeDefinitions

```php
public function getTypeDefinitions(): TypeDefinitionsInterface
```

Get the type definitions that define the structure of this authorization model.

Type definitions form the core structure of an authorization model by specifying:

- The types of objects that exist in your system (documents, users, folders, etc.)
- The relationships that can exist between users and those object types
- How permissions are computed and inherited through relationship chains
- The rules that govern complex authorization scenarios

Each type definition includes relations that describe the various ways users can be associated with objects of that type. Relations can be direct (simple assignments) or computed (derived from other relationships), enabling sophisticated permission hierarchies and inheritance patterns.

Type definitions are the foundation that OpenFGA uses to understand your domain model and execute authorization queries efficiently.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AuthorizationModelInterface.php#L160)

#### Returns

[`TypeDefinitionsInterface`](../Models/Collections/TypeDefinitionsInterface.md) — The collection of type definitions that structure this authorization model

### jsonSerialize

```php
public function jsonSerialize(): array
```

Serialize the authorization model for JSON encoding.

This method prepares the complete authorization model data for API communication with the OpenFGA service, converting all components into the format specified by the OpenFGA API. The serialization includes:

- Model identification and versioning information
- Complete type definitions with relations and metadata
- The conditions, keyed by name, with their expressions and parameters; a model without conditions has no `conditions` key, since the API takes them as an object
- All nested structures properly formatted for JSON transmission

The resulting structure is suitable for creating new authorization models, updating existing models, or storing model definitions in external systems. All data is formatted according to the OpenFGA API specification to ensure compatibility and correct interpretation by the authorization service.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Models/AuthorizationModelInterface.php#L196)

#### Returns

`array{id: string, schema_version: string, type_definitions: array<int, array{type: string, relations: array<string, mixed>|stdClass, metadata?: array<string, mixed>}>, conditions?: array<string, array{name: string, expression: string, parameters?: array<string, mixed>|stdClass, metadata?: array<string, mixed>}>}` — Complete authorization model data formatted for JSON encoding with API-compatible structure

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
