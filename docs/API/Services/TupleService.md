# TupleService

Service implementation for managing OpenFGA relationship tuples.

Provides business-focused operations for working with relationship tuples, which represent the core relationships in your authorization model. This service abstracts the underlying repository implementation and adds value through validation, duplicate filtering, and enhanced error handling.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`delete()`](#delete)
  - [`deleteBatch()`](#deletebatch)
  - [`exists()`](#exists)
  - [`getStatistics()`](#getstatistics)
  - [`listChanges()`](#listchanges)
  - [`read()`](#read)
  - [`write()`](#write)
  - [`writeBatch()`](#writebatch)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php)

## Implements

- [`TupleServiceInterface`](TupleServiceInterface.md)

## Related Classes

- [TupleServiceInterface](../Services/TupleServiceInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(TupleRepositoryInterface $tupleRepository, Language $language = OpenFGA\Language::English)
```

Create a new tuple service instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L51)

#### Parameters

| Name               | Type                                                                      | Description                      |
| ------------------ | ------------------------------------------------------------------------- | -------------------------------- |
| `$tupleRepository` | [`TupleRepositoryInterface`](../Repositories/TupleRepositoryInterface.md) | Repository for tuple data access |
| `$language`        | [`Language`](../Language.md)                                              | Language for error messages      |

### delete

```php
public function delete(
    OpenFGA\Models\StoreInterface|string $store,
    string $user,
    string $relation,
    string $object,
    bool $confirmExists = false,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    ?OpenFGA\Models\Enums\OnMissingDeletes $onMissingDeletes = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Delete a single relationship tuple.

Revoke one relationship, such as removing anne as a reader of a document. The tuple is deleted in a transactional write against the model you pass, or against the store's latest model when you pass none. Without `$confirmExists` this costs one request, and the server fails the call when the tuple does not exist.

With `$confirmExists`, the service first checks the tuple with `exists()`, one more read, and returns a ClientError::Validation failure without deleting anything when it is missing. The check is not atomic with the delete: another writer can still remove the tuple between the two requests, and the delete then fails as it would without the check.

With `$onMissingDeletes` set to OnMissingDeletes::IGNORE, the server skips a tuple that does not exist instead of failing, so the delete is safe to repeat. `$confirmExists` still reads first and fails when the tuple is missing, so leave it off when you ignore missing tuples.

An empty model ID, or an empty user, relation or object, fails with ClientError::Validation and sends nothing.

```php
$result = $tupleService->delete(
    store: $storeId,
    user: 'user:anne',
    relation: 'reader',
    object: 'document:budget-2024',
    confirmExists: true,
    model: $modelId,
);
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L65)

#### Parameters

| Name                | Type                                                                                                    | Description                                                                                  |
| ------------------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID                                                                         |
| `$user`             | `string`                                                                                                | The user identifier (for example 'user:anne')                                                |
| `$relation`         | `string`                                                                                                | The relation (for example 'reader')                                                          |
| `$object`           | `string`                                                                                                | The object (for example 'document:budget-2024')                                              |
| `$confirmExists`    | `bool`                                                                                                  | Read the tuple first and fail if it is missing                                               |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID; null for the store's latest model                        |
| `$onMissingDeletes` | [`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null`                                 | How the server treats the tuple when it does not exist; null or Error fails, Ignore skips it |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the WriteTuplesResponse, or Failure

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### deleteBatch

```php
public function deleteBatch(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\Collections\TupleKeysInterface $tupleKeys,
    bool $transactional = true,
    bool $confirmExists = false,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    ?OpenFGA\Models\Enums\OnMissingDeletes $onMissingDeletes = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Delete multiple relationship tuples in a batch operation.

Revoke many relationships at once, such as every share of a document being archived. The whole collection goes to the repository's delete, which removes duplicates and, when `$transactional` is false, splits the tuples into chunks. A transactional batch holds at most 100 tuples; a larger one fails with ClientError::Validation and sends nothing.

With `$transactional` false, a Success can hold chunks that failed: the call succeeds when the server confirmed at least one chunk, and fails with the first error only when no chunk was confirmed or a chunk failed authentication. Check `isCompleteSuccess()` on the response, and read `getErrors()` for the chunks that failed.

An empty collection is a Success with no operations and sends nothing; `isCompleteSuccess()` is false for it, because it has no chunks.

With `$confirmExists`, the service checks each tuple in order with `exists()`, one read per tuple, and stops at the first one that is missing or whose read fails, deleting nothing. For a missing tuple the Failure is a ClientError::Validation that names that tuple; a read that fails returns the repository's failure unchanged. The checks are not atomic with the delete, so another writer can still remove a tuple between the checks and the delete.

An empty user, relation or object is checked only with `$confirmExists`, where it fails with ClientError::Validation before anything is deleted; without it, the tuple goes to the server as it is.

With `$onMissingDeletes` set to OnMissingDeletes::IGNORE, the server skips tuples that do not exist instead of failing, so the batch is safe to repeat. `$confirmExists` still reads first and fails at the first missing tuple, so leave it off when you ignore missing tuples.

Without a model, the server uses the store's latest model. An empty model ID fails with ClientError::Validation and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L98)

#### Parameters

| Name                | Type                                                                                                    | Description                                                                             |
| ------------------- | ------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID                                                                    |
| `$tupleKeys`        | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md)                                     | The tuples to delete                                                                    |
| `$transactional`    | `bool`                                                                                                  | Delete all or none (default: true)                                                      |
| `$confirmExists`    | `bool`                                                                                                  | Read each tuple first; fail if one is missing                                           |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID; null for the store's latest model                   |
| `$onMissingDeletes` | [`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null`                                 | How the server treats a tuple that does not exist; null or Error fails, Ignore skips it |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the WriteTuplesResponse, or Failure

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### exists

```php
public function exists(
    OpenFGA\Models\StoreInterface|string $store,
    string $user,
    string $relation,
    string $object,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Check whether a specific tuple exists in the store.

Find out whether a relationship was written directly, such as whether anne was made a reader of a document. This reads stored tuples; it does not evaluate the model, so a relationship that only follows from other tuples is not found. Use a check for that.

The answer costs one read with the tuple as the filter and a page size of 1. The match is exact: a userset such as 'organization:acme#member' or a wildcard such as 'user:*' matches only a tuple written with that same user. The answer is true only when the server returns a tuple whose user, relation and object equal the ones you pass, so an object without an ID such as 'document:' is false. An empty user, relation or object fails with ClientError::Validation and sends nothing.

```php
$isReader = $tupleService
    ->exists($storeId, 'user:anne', 'reader', 'document:budget-2024')
    ->unwrap();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L163)

#### Parameters

| Name        | Type                                                            | Description                                                |
| ----------- | --------------------------------------------------------------- | ---------------------------------------------------------- |
| `$store`    | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store to check, or its ID                              |
| `$user`     | `string`                                                        | The user identifier (for example 'user:anne')              |
| `$relation` | `string`                                                        | The relation (for example 'reader')                        |
| `$object`   | `string`                                                        | The object identifier (for example 'document:budget-2024') |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with true when the tuple exists and false when it does not, or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getStatistics

```php
public function getStatistics(
    OpenFGA\Models\StoreInterface|string $store,
    ?int $maxItems = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Count the tuples in a store by object type, relation and user type.

See what a store holds at a glance, such as how many documents have readers or how many grants go to organization members rather than to individual users. The service reads every tuple in the store with an empty filter, 100 tuples a page, so the call costs one request per 100 tuples. Pass `$maxItems` to stop after that many tuples; each page then asks only for what the cap leaves.

Each tuple is counted once in each map: under its object type in `types`, under `<object type>#<relation>` in `relations` and under its user type in `users`. A type is the text before the first ':', so 'organization:acme#member' counts as 'organization' and 'user:*' as 'user'; an identifier without a ':' is its own type. Every map is sorted by key, compared as strings, and is an `array<array-key, int>` because PHP turns a type named only with digits, such as '10', into an int key.

`complete` is true when every tuple up to the end of the last page was counted, so the counts cover the whole store. It is false when `$maxItems` stopped the scan first, even if no tuples were left, and when `$maxItems` is below 1, which reads nothing and returns zero counts.

An empty store ID fails with ClientError::Validation and sends nothing, whatever `$maxItems` is. A page that fails fails the whole call, and the counts so far are discarded. A capped scan counts the first `$maxItems` tuples in the order the server returns them. The scan is not a snapshot: tuples written or deleted while it runs may or may not be counted.

A server that repeats a continuation token, or returns 100 pages in a row that carry a token but no tuples, fails the call with NetworkError::Unexpected.

```php
$statistics = $tupleService->getStatistics($storeId)->unwrap();

// [
//     'total_tuples' => 4,
//     'types' => ['document' => 3, 'folder' => 1],
//     'relations' => ['document#owner' => 1, 'document#reader' => 2, 'folder#reader' => 1],
//     'users' => ['organization' => 1, 'user' => 3],
//     'complete' => true,
// ]
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L213)

#### Parameters

| Name        | Type                                                            | Description                                                 |
| ----------- | --------------------------------------------------------------- | ----------------------------------------------------------- |
| `$store`    | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store to count, or its ID                               |
| `$maxItems` | `int` &#124; `null`                                             | The most tuples to read (for example 1000), or null for all |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the statistics array shown above, or Failure

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### listChanges

```php
public function listChanges(
    OpenFGA\Models\StoreInterface|string $store,
    ?string $type = null,
    ?DateTimeImmutable $startTime = null,
    ?string $continuationToken = null,
    ?int $pageSize = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

List changes to tuples over time for auditing purposes.

Follow who gained and lost access, for compliance or debugging. Each call returns one page of writes and deletes, oldest first. To get the next page, call it again with the continuation token of the response, until a page holds no changes.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server, which returns 50 by default.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L305)

#### Parameters

| Name                 | Type                                                            | Description                                         |
| -------------------- | --------------------------------------------------------------- | --------------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store to list changes from                      |
| `$type`              | `string` &#124; `null`                                          | Filter by object type (for example 'document')      |
| `$startTime`         | `DateTimeImmutable` &#124; `null`                               | Only include changes at or after this time          |
| `$continuationToken` | `string` &#124; `null`                                          | Token from the previous page, or null for the first |
| `$pageSize`          | `int` &#124; `null`                                             | Maximum number of changes per page, from 1 to 100   |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the ListTupleChangesResponse, or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### read

```php
public function read(
    OpenFGA\Models\StoreInterface|string $store,
    ?OpenFGA\Models\TupleKeyInterface $tupleKey = null,
    ?string $continuationToken = null,
    ?int $pageSize = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Read relationship tuples with optional filtering.

See which relationships are stored, such as everyone who was made a reader of a document. Each call returns one page. To get the next one, call it again with the continuation token of the response, until that token is null or empty.

A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server, which returns 50 by default.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L334)

#### Parameters

| Name                 | Type                                                                | Description                                         |
| -------------------- | ------------------------------------------------------------------- | --------------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`     | The store to read from                              |
| `$tupleKey`          | [`TupleKeyInterface`](../Models/TupleKeyInterface.md) &#124; `null` | The tuple key to filter by (optional)               |
| `$continuationToken` | `string` &#124; `null`                                              | Token from the previous page, or null for the first |
| `$pageSize`          | `int` &#124; `null`                                                 | Maximum number of tuples per page, from 1 to 100    |
| `$consistency`       | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`       | Read consistency level (optional)                   |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the ReadTuplesResponse, or Failure with error details

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### write

```php
public function write(
    OpenFGA\Models\StoreInterface|string $store,
    string $user,
    string $relation,
    string $object,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    ?OpenFGA\Models\Enums\OnDuplicateWrites $onDuplicateWrites = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Write a single relationship tuple.

Grant one relationship, such as making anne a reader of a document. The tuple is written in one transactional request against the model you pass, and the server validates it against that model, or against the store's latest model when you pass none. The server fails the call when the tuple already exists. With `$onDuplicateWrites` as OnDuplicateWrites::IGNORE, it skips a tuple already stored with the same condition; one stored with a different condition still fails.

An empty model ID, or an empty user, relation or object, fails with ClientError::Validation and sends nothing.

```php
$tupleService
    ->write($storeId, 'user:anne', 'reader', 'document:budget-2024', model: $modelId)
    ->unwrap();
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L368)

#### Parameters

| Name                 | Type                                                                                                    | Description                                                                                                                     |
| -------------------- | ------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store to write to, or its ID                                                                                                |
| `$user`              | `string`                                                                                                | The user identifier (for example 'user:anne')                                                                                   |
| `$relation`          | `string`                                                                                                | The relation (for example 'reader')                                                                                             |
| `$object`            | `string`                                                                                                | The object (for example 'document:budget-2024')                                                                                 |
| `$model`             | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID; null for the store's latest model                                                           |
| `$onDuplicateWrites` | [`OnDuplicateWrites`](../Models/Enums/OnDuplicateWrites.md) &#124; `null`                               | How the server treats the tuple when it is already stored; null or Error fails, Ignore skips it only when its condition matches |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the WriteTuplesResponse, or Failure

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### writeBatch

```php
public function writeBatch(
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $writes = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $deletes = null,
    bool $transactional = true,
    int $maxParallelRequests = 1,
    int $maxTuplesPerChunk = 100,
    int $maxRetries = 0,
    float $retryDelaySeconds = 1.0,
    bool $stopOnFirstError = false,
    ?OpenFGA\Models\Enums\OnDuplicateWrites $onDuplicateWrites = null,
    ?OpenFGA\Models\Enums\OnMissingDeletes $onMissingDeletes = null,
): OpenFGA\Results\FailureInterface|OpenFGA\Results\SuccessInterface
```

Write multiple relationship tuples in a batch operation.

Grant and revoke many relationships at once. A tuple given twice is sent once. A transactional batch applies all of its writes and deletes or none, and holds at most 100 of them together; a larger one fails with ClientError::Validation and sends nothing. With `$transactional` false, the batch is split into chunks, and each chunk is applied or refused as a whole.

With `$transactional` false, a Success can hold chunks that failed: the call succeeds when the server confirmed at least one chunk. Check `isCompleteSuccess()` on the response, and read `getErrors()` for the chunks that failed. `$maxParallelRequests`, `$maxTuplesPerChunk`, `$maxRetries`, `$retryDelaySeconds` and `$stopOnFirstError` apply only to such a batch.

Without a model, the server uses the store's latest model; an empty model ID fails with ClientError::Validation and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleService.php#L399)

#### Parameters

| Name                   | Type                                                                                                    | Description                                                                                                                                                                                                                                         |
| ---------------------- | ------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$store`               | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store where tuples will be written                                                                                                                                                                                                              |
| `$model`               | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID; null for the store's latest model                                                                                                                                                                               |
| `$writes`              | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | The tuples to write (optional)                                                                                                                                                                                                                      |
| `$deletes`             | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | The tuples to delete (optional)                                                                                                                                                                                                                     |
| `$transactional`       | `bool`                                                                                                  | Whether to use transactional writes (default: true)                                                                                                                                                                                                 |
| `$maxParallelRequests` | `int`                                                                                                   | Chunks sent at once when the HTTP client also implements HTTPlug's HttpAsyncClient (Guzzle 7 with php-http/guzzle7-adapter, or Symfony's HttplugClient with guzzlehttp/promises); otherwise chunks are sent one after another, 1 to 20 (default: 1) |
| `$maxTuplesPerChunk`   | `int`                                                                                                   | Maximum tuples per chunk, 1 to 100 (default: 100)                                                                                                                                                                                                   |
| `$maxRetries`          | `int`                                                                                                   | Chunk retries, 0 to 10 (default: 0)                                                                                                                                                                                                                 |
| `$retryDelaySeconds`   | `float`                                                                                                 | Retry wait in seconds, up to 30 (default: 1.0)                                                                                                                                                                                                      |
| `$stopOnFirstError`    | `bool`                                                                                                  | Whether to stop on first error (default: false)                                                                                                                                                                                                     |
| `$onDuplicateWrites`   | [`OnDuplicateWrites`](../Models/Enums/OnDuplicateWrites.md) &#124; `null`                               | How the server treats a write of a tuple already stored; null or Error fails, Ignore skips it only when its condition matches                                                                                                                       |
| `$onMissingDeletes`    | [`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null`                                 | How the server treats a delete of a tuple that does not exist; null or Error fails, Ignore skips it                                                                                                                                                 |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the WriteTuplesResponse, or Failure

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If validation or serialization errors occur
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
