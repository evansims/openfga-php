# HttpTupleRepository

HTTP implementation of the tuple repository.

This repository handles tuple operations via HTTP requests to the OpenFGA API. It converts domain objects to API requests, sends them via the HTTP service, and transforms responses back to domain objects. Supports both transactional and non-transactional tuple operations with proper error handling.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`delete()`](#delete)
  - [`listChanges()`](#listchanges)
  - [`read()`](#read)
  - [`write()`](#write)
  - [`writeAndDelete()`](#writeanddelete)

</details>

## Namespace

`OpenFGA\Repositories`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Repositories/HttpTupleRepository.php)

## Implements

- [`TupleRepositoryInterface`](TupleRepositoryInterface.md)

## Methods

### Constructor

```php
public function __construct(
    HttpServiceInterface $httpService,
    TupleFilterServiceInterface $tupleFilterService,
    SchemaValidatorInterface $validator,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Repositories/HttpTupleRepository.php#L60)

#### Parameters

| Name                  | Type                                                                        | Description                            |
| --------------------- | --------------------------------------------------------------------------- | -------------------------------------- |
| `$httpService`        | [`HttpServiceInterface`](../Services/HttpServiceInterface.md)               | Service for making HTTP requests       |
| `$tupleFilterService` | [`TupleFilterServiceInterface`](../Services/TupleFilterServiceInterface.md) | Service for filtering duplicate tuples |
| `$validator`          | [`SchemaValidatorInterface`](../Schemas/SchemaValidatorInterface.md)        | Validator for API responses            |

### delete

```php
public function delete(
    OpenFGA\Models\StoreInterface $store,
    ?OpenFGA\Models\AuthorizationModelInterface $model,
    OpenFGA\Models\Collections\TupleKeysInterface $tuples,
    bool $transactional = true,
    array $options = [],
    ?OpenFGA\Models\Enums\OnMissingDeletes $onMissingDeletes = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Delete relationship tuples from the store.

Removes existing relationship tuples from the store. Like write operations, supports both transactional and non-transactional modes with the same constraints and options.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Repositories/HttpTupleRepository.php#L71)

#### Parameters

| Name                | Type                                                                                    | Description                                                                                        |
| ------------------- | --------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md)                                         | The store containing the tuples                                                                    |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` | The authorization model to validate against, or null for the store's latest model                  |
| `$tuples`           | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md)                     | The tuples to delete                                                                               |
| `$transactional`    | `bool`                                                                                  | Whether to use transactional mode (default: true)                                                  |
| `$options`          | `array`&lt;`string`, `mixed`&gt;                                                        | Additional options (same as write method)                                                          |
| `$onMissingDeletes` | [`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null`                 | How the server treats a tuple that does not exist; null or Error fails the delete, Ignore skips it |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with WriteTuplesResponse containing operation results, or Failure with error details

### listChanges

```php
public function listChanges(
    OpenFGA\Models\StoreInterface $store,
    ?string $type = null,
    ?DateTimeImmutable $startTime = null,
    ?string $continuationToken = null,
    ?int $pageSize = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

List changes to relationship tuples over time.

Retrieves a chronological log of tuple changes (writes and deletes) within the store. Useful for auditing, synchronization, or understanding how relationships evolved. Results can be filtered by object type and time range.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Repositories/HttpTupleRepository.php#L126)

#### Parameters

| Name                 | Type                                            | Description                                    |
| -------------------- | ----------------------------------------------- | ---------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md) | The store to query                             |
| `$type`              | `string` &#124; `null`                          | Filter by object type (for example "document") |
| `$startTime`         | `DateTimeImmutable` &#124; `null`               | Filter changes after this time                 |
| `$continuationToken` | `string` &#124; `null`                          | Token from previous response for pagination    |
| `$pageSize`          | `int` &#124; `null`                             | Maximum number of changes to return            |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with ListTupleChangesResponse containing change history, or Failure with error details

### read

```php
public function read(
    OpenFGA\Models\StoreInterface $store,
    OpenFGA\Models\TupleKeyInterface $filter,
    ?string $continuationToken = null,
    ?int $pageSize = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Read relationship tuples from the store.

Retrieves tuples matching the specified filter criteria. The filter uses partial matching - you can specify any combination of user, relation, and object to narrow results. Results are paginated for efficient retrieval of large datasets.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Repositories/HttpTupleRepository.php#L167)

#### Parameters

| Name                 | Type                                                          | Description                                 |
| -------------------- | ------------------------------------------------------------- | ------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md)               | The store containing the tuples             |
| `$filter`            | [`TupleKeyInterface`](../Models/TupleKeyInterface.md)         | Filter criteria for tuple matching          |
| `$continuationToken` | `string` &#124; `null`                                        | Token from previous response for pagination |
| `$pageSize`          | `int` &#124; `null`                                           | Maximum number of tuples to return (1-100)  |
| `$consistency`       | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null` | Override the default consistency level      |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with ReadTuplesResponse containing matching tuples, or Failure with error details

### write

```php
public function write(
    OpenFGA\Models\StoreInterface $store,
    ?OpenFGA\Models\AuthorizationModelInterface $model,
    OpenFGA\Models\Collections\TupleKeysInterface $tuples,
    bool $transactional = true,
    array $options = [],
    ?OpenFGA\Models\Enums\OnDuplicateWrites $onDuplicateWrites = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Write relationship tuples to the store.

Creates new relationship tuples in the store. Supports both transactional mode (all-or-nothing, limited to 100 tuples) and non-transactional mode for larger batches with configurable parallelism and retry behavior.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Repositories/HttpTupleRepository.php#L208)

#### Parameters

| Name                 | Type                                                                                    | Description                                                                                                                                                                                                                                                                                                                                                                                                                                                                                              |
| -------------------- | --------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md)                                         | The store to write tuples to                                                                                                                                                                                                                                                                                                                                                                                                                                                                             |
| `$model`             | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` | The authorization model to validate against, or null for the store's latest model                                                                                                                                                                                                                                                                                                                                                                                                                        |
| `$tuples`            | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md)                     | The tuples to write                                                                                                                                                                                                                                                                                                                                                                                                                                                                                      |
| `$transactional`     | `bool`                                                                                  | Whether to use transactional mode (default: true)                                                                                                                                                                                                                                                                                                                                                                                                                                                        |
| `$options`           | `array`&lt;`string`, `mixed`&gt;                                                        | Additional options for non-transactional mode:<br>- maxParallelRequests: int, 1 to 20 (default: 1), chunks sent at once when the HTTP client also implements HTTPlug's HttpAsyncClient (Guzzle 7 with php-http/guzzle7-adapter, or Symfony's HttplugClient with guzzlehttp/promises); otherwise chunks are sent one after another<br>- maxTuplesPerChunk: int (default: 100)<br>- maxRetries: int (default: 0)<br>- retryDelaySeconds: float (default: 1.0)<br>- stopOnFirstError: bool (default: false) |
| `$onDuplicateWrites` | [`OnDuplicateWrites`](../Models/Enums/OnDuplicateWrites.md) &#124; `null`               | How the server treats a tuple already stored; null or Error fails the write, Ignore skips it only when its condition matches                                                                                                                                                                                                                                                                                                                                                                             |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with WriteTuplesResponse containing operation results, or Failure with error details

### writeAndDelete

```php
public function writeAndDelete(
    StoreInterface $store,
    AuthorizationModelInterface|null $model,
    TupleKeysInterface|null $writes = null,
    TupleKeysInterface|null $deletes = null,
    bool $transactional = true,
    array<string, mixed> $options = [],
    OnDuplicateWrites|null $onDuplicateWrites = null,
    OnMissingDeletes|null $onMissingDeletes = null,
): FailureInterface|SuccessInterface
```

Write and delete tuples in a single operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Repositories/HttpTupleRepository.php#L277)

#### Parameters

| Name                 | Type                                                                                    | Description                                                                                                                   |
| -------------------- | --------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md)                                         | The store to operate on                                                                                                       |
| `$model`             | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `null` | The authorization model to validate against, or null for the store's latest model                                             |
| `$writes`            | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`       | Tuples to write (optional)                                                                                                    |
| `$deletes`           | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`       | Tuples to delete (optional)                                                                                                   |
| `$transactional`     | `bool`                                                                                  | Whether to use transactional mode                                                                                             |
| `$options`           | `array`&lt;`string`, `mixed`&gt;                                                        | Additional options for non-transactional mode                                                                                 |
| `$onDuplicateWrites` | [`OnDuplicateWrites`](../Models/Enums/OnDuplicateWrites.md) &#124; `null`               | How the server treats a write of a tuple already stored; null or Error fails, Ignore skips it only when its condition matches |
| `$onMissingDeletes`  | [`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null`                 | How the server treats a delete of a tuple that does not exist; null or Error fails, Ignore skips it                           |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Result of the operation
