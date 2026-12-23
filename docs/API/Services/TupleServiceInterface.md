# TupleServiceInterface

Service interface for managing OpenFGA relationship tuples. This service provides business-focused operations for working with relationship tuples, which represent the core relationships in your authorization model. Tuples define who has what relationship to which objects, forming the foundation of your permission system. ## Core Operations The service supports tuple management with enhanced functionality: - Write and delete tuples in batches with duplicate filtering - Check whether a specific tuple exists - Read tuples with flexible filtering and pagination - Count a store&#039;s tuples by object type, relation and user type - Track tuple changes over time for auditing ## Batch Operations For high-throughput scenarios, the service provides: - Transactional writes of at most 100 tuples, applied all or none - Non-transactional writes of any size, split into chunks of at most 100 tuples - Duplicate filtering, so a tuple given twice is sent once ## Usage Example ```php $tupleService = new TupleService($tupleRepository); Read the tuples that make anne a reader $tuples = $tupleService-&gt;read( $store, tupleKey: new TupleKey(&#039;user:anne&#039;, &#039;reader&#039;, &#039;document:&#039;), )-&gt;unwrap()-&gt;getTuples(); Write multiple tuples $batch = $tupleService-&gt;writeBatch($store, $modelId, writes: $tupleKeys)-&gt;unwrap(); Check one tuple, then count the store $isReader = $tupleService-&gt;exists($store, &#039;user:anne&#039;, &#039;reader&#039;, &#039;document:budget-2024&#039;)-&gt;unwrap(); $statistics = $tupleService-&gt;getStatistics($store)-&gt;unwrap(); ```

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php)

## Related Classes

- [TupleService](../Services/TupleService.md) (implementation)

## Methods

### delete

```php
public function delete(
    StoreInterface|string $store,
    string $user,
    string $relation,
    string $object,
    bool $confirmExists = false,
    AuthorizationModelInterface|string|null $model = NULL,
    OnMissingDeletes|null $onMissingDeletes = NULL,
): FailureInterface|SuccessInterface

```

Delete a single relationship tuple. Revoke one relationship, such as removing anne as a reader of a document. The tuple is deleted in a transactional write against the model you pass, or against the store&#039;s latest model when you pass none. Without `$confirmExists` this costs one request, and the server fails the call when the tuple does not exist. With `$confirmExists`, the service first checks the tuple with `exists()`, one more read, and returns a ClientError::Validation failure without deleting anything when it is missing. The check is not atomic with the delete: another writer can still remove the tuple between the two requests, and the delete then fails as it would without the check. With `$onMissingDeletes` set to OnMissingDeletes::IGNORE, the server skips a tuple that does not exist instead of failing, so the delete is safe to repeat. `$confirmExists` still reads first and fails when the tuple is missing, so leave it off when you ignore missing tuples. An empty model ID, or an empty user, relation or object, fails with ClientError::Validation and sends nothing. ```php $result = $tupleService-&gt;delete( store: $storeId, user: &#039;user:anne&#039;, relation: &#039;reader&#039;, object: &#039;document:budget-2024&#039;, confirmExists: true, model: $modelId, ); ```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php#L105)

#### Parameters

| Name                | Type                                                                                                    | Description                                               |
| ------------------- | ------------------------------------------------------------------------------------------------------- | --------------------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID                                      |
| `$user`             | `string`                                                                                                | The user identifier (for example &#039;user:anne&#039;)   |
| `$relation`         | `string`                                                                                                | The relation (for example &#039;reader&#039;)             |
| `$object`           | `string`                                                                                                | The object (for example &#039;document:budget-2024&#039;) |
| `$confirmExists`    | `bool`                                                                                                  | Read the tuple first and fail if it is missing            |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID; null for              |
| `$onMissingDeletes` | [`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null`                                 | How the server treats the tuple when it does              |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the WriteTuplesResponse, or Failure

### deleteBatch

```php
public function deleteBatch(
    StoreInterface|string $store,
    TupleKeysInterface $tupleKeys,
    bool $transactional = true,
    bool $confirmExists = false,
    AuthorizationModelInterface|string|null $model = NULL,
    OnMissingDeletes|null $onMissingDeletes = NULL,
): FailureInterface|SuccessInterface

```

Delete multiple relationship tuples in a batch operation. Revoke many relationships at once, such as every share of a document being archived. The whole collection goes to the repository&#039;s delete, which removes duplicates and, when `$transactional` is false, splits the tuples into chunks. A transactional batch holds at most 100 tuples; a larger one fails with ClientError::Validation and sends nothing. With `$transactional` false, a Success can hold chunks that failed: the call succeeds when the server confirmed at least one chunk, and fails with the first error only when no chunk was confirmed or a chunk failed authentication. Check `isCompleteSuccess()` on the response, and read `getErrors()` for the chunks that failed. An empty collection is a Success with no operations and sends nothing; `isCompleteSuccess()` is false for it, because it has no chunks. With `$confirmExists`, the service checks each tuple in order with `exists()`, one read per tuple, and stops at the first one that is missing or whose read fails, deleting nothing. For a missing tuple the Failure is a ClientError::Validation that names that tuple; a read that fails returns the repository&#039;s failure unchanged. The checks are not atomic with the delete, so another writer can still remove a tuple between the checks and the delete. An empty user, relation or object is checked only with `$confirmExists`, where it fails with ClientError::Validation before anything is deleted; without it, the tuple goes to the server as it is. With `$onMissingDeletes` set to OnMissingDeletes::IGNORE, the server skips tuples that do not exist instead of failing, so the batch is safe to repeat. `$confirmExists` still reads first and fails at the first missing tuple, so leave it off when you ignore missing tuples. Without a model, the server uses the store&#039;s latest model. An empty model ID fails with ClientError::Validation and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php#L160)

#### Parameters

| Name                | Type                                                                                                    | Description                                   |
| ------------------- | ------------------------------------------------------------------------------------------------------- | --------------------------------------------- |
| `$store`            | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store, or its ID                          |
| `$tupleKeys`        | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md)                                     | The tuples to delete                          |
| `$transactional`    | `bool`                                                                                                  | Delete all or none (default: true)            |
| `$confirmExists`    | `bool`                                                                                                  | Read each tuple first; fail if one is missing |
| `$model`            | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID; null for  |
| `$onMissingDeletes` | [`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null`                                 | How the server treats a tuple that does not   |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the WriteTuplesResponse, or Failure

### exists

```php
public function exists(
    StoreInterface|string $store,
    string $user,
    string $relation,
    string $object,
): FailureInterface|SuccessInterface

```

Check whether a specific tuple exists in the store. Find out whether a relationship was written directly, such as whether anne was made a reader of a document. This reads stored tuples; it does not evaluate the model, so a relationship that only follows from other tuples is not found. Use a check for that. The answer costs one read with the tuple as the filter and a page size of 1. The match is exact: a userset such as &#039;organization:acme#member&#039; or a wildcard such as &#039;user:*&#039; matches only a tuple written with that same user. The answer is true only when the server returns a tuple whose user, relation and object equal the ones you pass, so an object without an ID such as &#039;document:&#039; is false. An empty user, relation or object fails with ClientError::Validation and sends nothing. ```php $isReader = $tupleService -&gt;exists($storeId, &#039;user:anne&#039;, &#039;reader&#039;, &#039;document:budget-2024&#039;) -&gt;unwrap(); ```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php#L197)

#### Parameters

| Name        | Type                                                            | Description                                                          |
| ----------- | --------------------------------------------------------------- | -------------------------------------------------------------------- |
| `$store`    | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store to check, or its ID                                        |
| `$user`     | `string`                                                        | The user identifier (for example &#039;user:anne&#039;)              |
| `$relation` | `string`                                                        | The relation (for example &#039;reader&#039;)                        |
| `$object`   | `string`                                                        | The object identifier (for example &#039;document:budget-2024&#039;) |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)

```php
Success with true when the tuple exists and false when it does not,
or Failure with error details

```

### getStatistics

```php
public function getStatistics(
    StoreInterface|string $store,
    int|null $maxItems = NULL,
): FailureInterface|SuccessInterface

```

Count the tuples in a store by object type, relation and user type. See what a store holds at a glance, such as how many documents have readers or how many grants go to organization members rather than to individual users. The service reads every tuple in the store with an empty filter, 100 tuples a page, so the call costs one request per 100 tuples. Pass `$maxItems` to stop after that many tuples; each page then asks only for what the cap leaves. Each tuple is counted once in each map: under its object type in `types`, under `&lt;object type&gt;#&lt;relation&gt;` in `relations` and under its user type in `users`. A type is the text before the first &#039;:&#039;, so &#039;organization:acme#member&#039; counts as &#039;organization&#039; and &#039;user:*&#039; as &#039;user&#039;; an identifier without a &#039;:&#039; is its own type. Every map is sorted by key, compared as strings, and is an `array&lt;array-key, int&gt;` because PHP turns a type named only with digits, such as &#039;10&#039;, into an int key. `complete` is true when every tuple up to the end of the last page was counted, so the counts cover the whole store. It is false when `$maxItems` stopped the scan first, even if no tuples were left, and when `$maxItems` is below 1, which reads nothing and returns zero counts. An empty store ID fails with ClientError::Validation and sends nothing, whatever `$maxItems` is. A page that fails fails the whole call, and the counts so far are discarded. A capped scan counts the first `$maxItems` tuples in the order the server returns them. The scan is not a snapshot: tuples written or deleted while it runs may or may not be counted. A server that repeats a continuation token, or returns 100 pages in a row that carry a token but no tuples, fails the call with NetworkError::Unexpected. ```php $statistics = $tupleService-&gt;getStatistics($storeId)-&gt;unwrap(); [ &#039;total_tuples&#039; =&gt; 4, &#039;types&#039; =&gt; [&#039;document&#039; =&gt; 3, &#039;folder&#039; =&gt; 1], &#039;relations&#039; =&gt; [&#039;document#owner&#039; =&gt; 1, &#039;document#reader&#039; =&gt; 2, &#039;folder#reader&#039; =&gt; 1], &#039;users&#039; =&gt; [&#039;organization&#039; =&gt; 1, &#039;user&#039; =&gt; 3], &#039;complete&#039; =&gt; true, ] ```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php#L250)

#### Parameters

| Name        | Type                                                            | Description                                                 |
| ----------- | --------------------------------------------------------------- | ----------------------------------------------------------- |
| `$store`    | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store to count, or its ID                               |
| `$maxItems` | `int` &#124; `null`                                             | The most tuples to read (for example 1000), or null for all |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the statistics array shown above, or Failure

### listChanges

```php
public function listChanges(
    StoreInterface|string $store,
    string|null $type = NULL,
    DateTimeImmutable|null $startTime = NULL,
    string|null $continuationToken = NULL,
    int|null $pageSize = NULL,
): FailureInterface|SuccessInterface

```

List changes to tuples over time for auditing purposes. Follow who gained and lost access, for compliance or debugging. Each call returns one page of writes and deletes, oldest first. To get the next page, call it again with the continuation token of the response, until a page holds no changes. A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server, which returns 50 by default.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php#L272)

#### Parameters

| Name                 | Type                                                            | Description                                              |
| -------------------- | --------------------------------------------------------------- | -------------------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string` | The store to list changes from                           |
| `$type`              | `string` &#124; `null`                                          | Filter by object type (for example &#039;document&#039;) |
| `$startTime`         | `DateTimeImmutable` &#124; `null`                               | Only include changes at or after this time               |
| `$continuationToken` | `string` &#124; `null`                                          | Token from the previous page, or null for the first      |
| `$pageSize`          | `int` &#124; `null`                                             | Maximum number of changes per page, from 1 to 100        |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the ListTupleChangesResponse, or Failure with error details

### read

```php
public function read(
    StoreInterface|string $store,
    TupleKeyInterface|null $tupleKey = NULL,
    string|null $continuationToken = NULL,
    int|null $pageSize = NULL,
    Consistency|null $consistency = NULL,
): FailureInterface|SuccessInterface

```

Read relationship tuples with optional filtering. See which relationships are stored, such as everyone who was made a reader of a document. Each call returns one page. To get the next one, call it again with the continuation token of the response, until that token is null or empty. A page size below 1 asks for 1, one above 100 asks for 100, and null leaves it to the server, which returns 50 by default.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php#L297)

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

### write

```php
public function write(
    StoreInterface|string $store,
    string $user,
    string $relation,
    string $object,
    AuthorizationModelInterface|string|null $model = NULL,
    OnDuplicateWrites|null $onDuplicateWrites = NULL,
): FailureInterface|SuccessInterface

```

Write a single relationship tuple. Grant one relationship, such as making anne a reader of a document. The tuple is written in one transactional request against the model you pass, and the server validates it against that model, or against the store&#039;s latest model when you pass none. The server fails the call when the tuple already exists. With `$onDuplicateWrites` as OnDuplicateWrites::IGNORE, it skips a tuple already stored with the same condition; one stored with a different condition still fails. An empty model ID, or an empty user, relation or object, fails with ClientError::Validation and sends nothing. ```php $tupleService -&gt;write($storeId, &#039;user:anne&#039;, &#039;reader&#039;, &#039;document:budget-2024&#039;, model: $modelId) -&gt;unwrap(); ```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php#L339)

#### Parameters

| Name                 | Type                                                                                                    | Description                                   |
| -------------------- | ------------------------------------------------------------------------------------------------------- | --------------------------------------------- |
| `$store`             | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store to write to, or its ID              |
| `$user`              | `string`                                                                                                | The user identifier (for example              |
| `$relation`          | `string`                                                                                                | The relation (for example &#039;reader&#039;) |
| `$object`            | `string`                                                                                                | The object (for example                       |
| `$model`             | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID; null for  |
| `$onDuplicateWrites` | [`OnDuplicateWrites`](../Models/Enums/OnDuplicateWrites.md) &#124; `null`                               | How the server treats the tuple when it is    |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the WriteTuplesResponse, or Failure

### writeBatch

```php
public function writeBatch(
    StoreInterface|string $store,
    AuthorizationModelInterface|string|null $model = NULL,
    TupleKeysInterface|null $writes = NULL,
    TupleKeysInterface|null $deletes = NULL,
    bool $transactional = true,
    int $maxParallelRequests = 1,
    int $maxTuplesPerChunk = 100,
    int $maxRetries = 0,
    float $retryDelaySeconds = 1.0,
    bool $stopOnFirstError = false,
    OnDuplicateWrites|null $onDuplicateWrites = NULL,
    OnMissingDeletes|null $onMissingDeletes = NULL,
): FailureInterface|SuccessInterface

```

Write multiple relationship tuples in a batch operation. Grant and revoke many relationships at once. A tuple given twice is sent once. A transactional batch applies all of its writes and deletes or none, and holds at most 100 of them together; a larger one fails with ClientError::Validation and sends nothing. With `$transactional` false, the batch is split into chunks, and each chunk is applied or refused as a whole. With `$transactional` false, a Success can hold chunks that failed: the call succeeds when the server confirmed at least one chunk. Check `isCompleteSuccess()` on the response, and read `getErrors()` for the chunks that failed. `$maxParallelRequests`, `$maxTuplesPerChunk`, `$maxRetries`, `$retryDelaySeconds` and `$stopOnFirstError` apply only to such a batch. Without a model, the server uses the store&#039;s latest model; an empty model ID fails with ClientError::Validation and sends nothing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/TupleServiceInterface.php#L390)

#### Parameters

| Name                   | Type                                                                                                    | Description                                       |
| ---------------------- | ------------------------------------------------------------------------------------------------------- | ------------------------------------------------- |
| `$store`               | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store where tuples will be written            |
| `$model`               | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model, or its ID; null          |
| `$writes`              | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | The tuples to write (optional)                    |
| `$deletes`             | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null`                       | The tuples to delete (optional)                   |
| `$transactional`       | `bool`                                                                                                  | Whether to use transactional writes               |
| `$maxParallelRequests` | `int`                                                                                                   | Chunks sent at once when the HTTP client          |
| `$maxTuplesPerChunk`   | `int`                                                                                                   | Maximum tuples per chunk, 1 to 100 (default: 100) |
| `$maxRetries`          | `int`                                                                                                   | Chunk retries, 0 to 10 (default: 0)               |
| `$retryDelaySeconds`   | `float`                                                                                                 | Retry wait in seconds, up to 30 (default: 1.0)    |
| `$stopOnFirstError`    | `bool`                                                                                                  | Whether to stop on first error                    |
| `$onDuplicateWrites`   | [`OnDuplicateWrites`](../Models/Enums/OnDuplicateWrites.md) &#124; `null`                               | How the server treats a write of a tuple          |
| `$onMissingDeletes`    | [`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null`                                 | How the server treats a delete of a tuple         |

#### Returns

[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md) — Success with the WriteTuplesResponse, or Failure
