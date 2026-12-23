# ModelServiceInterface

Service interface for managing OpenFGA authorization models. This service provides business-focused operations for working with authorization models, abstracting away the underlying repository implementation details and providing enhanced functionality like validation, cloning, and convenience methods. Authorization models define the permission structure for your application, including object types, relationships, and computation rules. Models are immutable once created, ensuring consistent authorization behavior. ## Core Operations The service supports model management with enhanced functionality: - Create models, refusing an empty or duplicated type before anything is sent - Retrieve models by ID, and list them a page at a time - Copy a model as a new model in the store the repository serves - Find the latest model version automatically ## Usage Example ```php $modelService = new ModelService($modelRepository); Create a new model with validation $result = $modelService-&gt;createModel( $typeDefinitions, $conditions ); Get the latest model for a store $latest = $modelService-&gt;getLatestModel($store)-&gt;unwrap(); Copy a model as a new model in the same store $cloned = $modelService-&gt;cloneModel($modelId)-&gt;unwrap(); ```

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)

- [`cloneModel()`](#clonemodel)
  - [`createModel()`](#createmodel)
  - [`findModel()`](#findmodel)
  - [`getLatestModel()`](#getlatestmodel)
  - [`listAllModels()`](#listallmodels)
  - [`validateModel()`](#validatemodel)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelServiceInterface.php)

## Related Classes

- [ModelService](../Services/ModelService.md) (implementation)

## Methods

### cloneModel

```php
public function cloneModel(string $modelId): FailureInterface|SuccessInterface

```

Clone an authorization model as a new model. Reads the model through the service&#039;s repository and creates a copy of its type definitions, schema version and conditions through that same repository, so the copy gets a new ID in the store that repository serves. To copy a model into another store, read it here and create it with a service for that store. A repository failure is returned as it is. A read that does not answer with a GetAuthorizationModelResponseInterface holding a model is a ClientError::Serialization failure, and nothing is created.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelServiceInterface.php#L69)

#### Parameters

| Name       | Type     | Description                  |
| ---------- | -------- | ---------------------------- |
| `$modelId` | `string` | The ID of the model to clone |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with what the repository&#039;s create() returns, or Failure

### createModel

```php
public function createModel(
    TypeDefinitionsInterface $typeDefinitions,
    ConditionsInterface|null $conditions = NULL,
    SchemaVersion $schemaVersion = OpenFGA\Models\Enums\SchemaVersion::V1_1,
): FailureInterface|SuccessInterface

```

Create a new authorization model with validation. Creates an immutable authorization model from the provided type definitions and optional conditions. The type definitions first go through validateModel(), and the server checks everything else.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelServiceInterface.php#L86)

#### Parameters

| Name               | Type                                                                                | Description                                            |
| ------------------ | ----------------------------------------------------------------------------------- | ------------------------------------------------------ |
| `$typeDefinitions` | [`TypeDefinitionsInterface`](../Models/Collections/TypeDefinitionsInterface.md)     | The type definitions for the model                     |
| `$conditions`      | [`ConditionsInterface`](../Models/Collections/ConditionsInterface.md) &#124; `null` | Optional conditions for attribute-based access control |
| `$schemaVersion`   | [`SchemaVersion`](../Models/Enums/SchemaVersion.md)                                 | The OpenFGA schema version to use                      |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with the CreateAuthorizationModelResponseInterface, which holds
the new model&#039;s ID, or Failure with validation/creation errors

```

### findModel

```php
public function findModel(string $modelId): FailureInterface|SuccessInterface

```

Find a specific authorization model by ID. Read a model back to inspect its types and relations. A failure is returned as the repository gives it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelServiceInterface.php#L102)

#### Parameters

| Name       | Type     | Description                        |
| ---------- | -------- | ---------------------------------- |
| `$modelId` | `string` | The unique identifier of the model |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with the repository&#039;s GetAuthorizationModelResponseInterface,
or Failure with error details

```

### getLatestModel

```php
public function getLatestModel(StoreInterface|string $store): FailureInterface|SuccessInterface

```

Get the most recent authorization model for a store. Retrieves the latest model version, which is typically the active model being used for authorization decisions. This is a convenience method that avoids needing to list all models and manually find the newest one. A service built over an HttpModelRepository works with that repository&#039;s store only: asking about another store returns a Failure and sends no request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelServiceInterface.php#L120)

#### Parameters

| Name     | Type                                                            | Description                                                              |
| -------- | --------------------------------------------------------------- | ------------------------------------------------------------------------ |
| `$store` | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store to get the latest model from (for example &#039;store-1&#039;) |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with the newest AuthorizationModelInterface, or Failure when
the store has no models, is not the repository&#039;s, or the request fails

```

### listAllModels

```php
public function listAllModels(
    string|null $continuationToken = NULL,
    int|null $pageSize = NULL,
): FailureInterface|SuccessInterface

```

List one page of a store&#039;s authorization models, newest first. To get the next page, call it again with the continuation token of the response, until that token is null or empty. The models() helper follows the pages for you. A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server, which returns 50 by default.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelServiceInterface.php#L138)

#### Parameters

| Name                 | Type                   | Description                                         |
| -------------------- | ---------------------- | --------------------------------------------------- |
| `$continuationToken` | `string` &#124; `null` | Token from the previous page, or null for the first |
| `$pageSize`          | `int` &#124; `null`    | Maximum number of models per page, from 1 to 100    |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with the ListAuthorizationModelsResponseInterface, or Failure
with error details

```

### validateModel

```php
public function validateModel(
    TypeDefinitionsInterface $typeDefinitions,
    SchemaVersion $schemaVersion = OpenFGA\Models\Enums\SchemaVersion::V1_1,
): FailureInterface|SuccessInterface

```

Validate type definitions before creating a model. Catch two mistakes without a request: no type definitions at all, and two with the same type name. Everything else, such as a relation that names an unknown type, is checked by the server when you create the model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/ModelServiceInterface.php#L154)

#### Parameters

| Name               | Type                                                                            | Description                                                         |
| ------------------ | ------------------------------------------------------------------------------- | ------------------------------------------------------------------- |
| `$typeDefinitions` | [`TypeDefinitionsInterface`](../Models/Collections/TypeDefinitionsInterface.md) | The type definitions to validate                                    |
| `$schemaVersion`   | [`SchemaVersion`](../Models/Enums/SchemaVersion.md)                             | The schema version of the model; it does not change what is checked |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with true, or Failure with the first mistake found
