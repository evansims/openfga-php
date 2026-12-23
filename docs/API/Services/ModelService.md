# ModelService

Service implementation for managing OpenFGA authorization models.

Provides business-focused operations for working with authorization models, including validation, convenience methods, and enhanced error handling. This service abstracts the underlying repository implementation and adds value through additional functionality.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`cloneModel()`](#clonemodel)
  - [`createModel()`](#createmodel)
  - [`findModel()`](#findmodel)
  - [`getLatestModel()`](#getlatestmodel)
  - [`listModels()`](#listmodels)
  - [`validateModel()`](#validatemodel)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelService.php)

## Implements

- [`ModelServiceInterface`](ModelServiceInterface.md)

## Related Classes

- [ModelServiceInterface](../Services/ModelServiceInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(ModelRepositoryInterface $modelRepository, Language $language = OpenFGA\Language::English)
```

Create a new model service instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelService.php#L42)

#### Parameters

| Name               | Type                                                                      | Description                      |
| ------------------ | ------------------------------------------------------------------------- | -------------------------------- |
| `$modelRepository` | [`ModelRepositoryInterface`](../Repositories/ModelRepositoryInterface.md) | Repository for model data access |
| `$language`        | [`Language`](../Language.md)                                              | Language for error messages      |

### cloneModel

```php
public function cloneModel(string $modelId): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Clone an authorization model as a new model.

Reads the model through the service's repository and creates a copy of its type definitions, schema version and conditions through that same repository, so the copy gets a new ID in the store that repository serves. To copy a model into another store, read it here and create it with a service for that store.

A repository failure is returned as it is. A read that does not answer with a GetAuthorizationModelResponseInterface holding a model is a ClientError::Serialization failure, and nothing is created.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelService.php#L56)

#### Parameters

| Name       | Type     | Description                  |
| ---------- | -------- | ---------------------------- |
| `$modelId` | `string` | The ID of the model to clone |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with what the repository's create() returns, or Failure

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If result unwrapping fails

### createModel

```php
public function createModel(
    OpenFGA\Models\Collections\TypeDefinitionsInterface $typeDefinitions,
    ?OpenFGA\Models\Collections\ConditionsInterface $conditions = null,
    OpenFGA\Models\Enums\SchemaVersion $schemaVersion = OpenFGA\Models\Enums\SchemaVersion::V1_1,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Create a new authorization model with validation.

Creates an immutable authorization model from the provided type definitions and optional conditions. The type definitions first go through validateModel(), and the server checks everything else.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelService.php#L85)

#### Parameters

| Name               | Type                                                                                | Description                                            |
| ------------------ | ----------------------------------------------------------------------------------- | ------------------------------------------------------ |
| `$typeDefinitions` | [`TypeDefinitionsInterface`](../Models/Collections/TypeDefinitionsInterface.md)     | The type definitions for the model                     |
| `$conditions`      | [`ConditionsInterface`](../Models/Collections/ConditionsInterface.md) &#124; `null` | Optional conditions for attribute-based access control |
| `$schemaVersion`   | [`SchemaVersion`](../Models/Enums/SchemaVersion.md)                                 | The OpenFGA schema version to use                      |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the CreateAuthorizationModelResponseInterface, which holds the new model's ID, or Failure with validation/creation errors

### findModel

```php
public function findModel(string $modelId): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Find a specific authorization model by ID.

Read a model back to inspect its types and relations. A failure is returned as the repository gives it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelService.php#L103)

#### Parameters

| Name       | Type     | Description                        |
| ---------- | -------- | ---------------------------------- |
| `$modelId` | `string` | The unique identifier of the model |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the repository's GetAuthorizationModelResponseInterface, or Failure with error details

### getLatestModel

```php
public function getLatestModel(OpenFGA\Models\StoreInterface|string $store): FailureInterface|Success
```

Get the most recent authorization model for a store.

Retrieves the latest model version, which is typically the active model being used for authorization decisions. This is a convenience method that avoids needing to list all models and manually find the newest one.

A service built over an HttpModelRepository works with that repository's store only: asking about another store returns a Failure and sends no request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelService.php#L120)

#### Parameters

| Name     | Type                                                            | Description                                                    |
| -------- | --------------------------------------------------------------- | -------------------------------------------------------------- |
| `$store` | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store to get the latest model from (for example 'store-1') |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`Success`](../Results/Success.md) — Success with the newest AuthorizationModelInterface, or Failure when the store has no models, is not the repository's, or the request fails

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If result unwrapping fails

### listModels

```php
public function listModels(
    ?string $continuationToken = null,
    ?int $pageSize = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

List one page of a store's authorization models, newest first.

To get the next page, call it again with the continuation token of the response, until that token is null or empty. The models() helper follows the pages for you.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server, which returns 50 by default.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelService.php#L169)

#### Parameters

| Name                 | Type                   | Description                                         |
| -------------------- | ---------------------- | --------------------------------------------------- |
| `$continuationToken` | `string` &#124; `null` | Token from the previous page, or null for the first |
| `$pageSize`          | `int` &#124; `null`    | Maximum number of models per page, from 1 to 100    |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the ListAuthorizationModelsResponseInterface, or Failure with error details

### validateModel

```php
public function validateModel(
    OpenFGA\Models\Collections\TypeDefinitionsInterface $typeDefinitions,
    OpenFGA\Models\Enums\SchemaVersion $schemaVersion = OpenFGA\Models\Enums\SchemaVersion::V1_1,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Validate type definitions before creating a model.

Catch two mistakes without a request: no type definitions at all, and two with the same type name. Everything else, such as a relation that names an unknown type, is checked by the server when you create the model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelService.php#L180)

#### Parameters

| Name               | Type                                                                            | Description                                                         |
| ------------------ | ------------------------------------------------------------------------------- | ------------------------------------------------------------------- |
| `$typeDefinitions` | [`TypeDefinitionsInterface`](../Models/Collections/TypeDefinitionsInterface.md) | The type definitions to validate                                    |
| `$schemaVersion`   | [`SchemaVersion`](../Models/Enums/SchemaVersion.md)                             | The schema version of the model; it does not change what is checked |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with true, or Failure with the first mistake found
