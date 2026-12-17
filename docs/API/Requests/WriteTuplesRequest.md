# WriteTuplesRequest

Request for writing and deleting relationship tuples in OpenFGA. This request enables batch creation and deletion of relationship tuples, supporting both transactional (all-or-nothing) and non-transactional (independent operations) modes. Transactional mode ensures atomic changes, while non-transactional mode allows for parallel processing with detailed success/failure tracking.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Constants](#constants)
- [Methods](#methods)

- [`chunk()`](#chunk)
  - [`getDeletes()`](#getdeletes)
  - [`getMaxParallelRequests()`](#getmaxparallelrequests)
  - [`getMaxRetries()`](#getmaxretries)
  - [`getMaxTuplesPerChunk()`](#getmaxtuplesperchunk)
  - [`getModel()`](#getmodel)
  - [`getOnDuplicateWrites()`](#getonduplicatewrites)
  - [`getOnMissingDeletes()`](#getonmissingdeletes)
  - [`getRequest()`](#getrequest)
  - [`getRetryDelaySeconds()`](#getretrydelayseconds)
  - [`getStopOnFirstError()`](#getstoponfirsterror)
  - [`getStore()`](#getstore)
  - [`getTotalOperations()`](#gettotaloperations)
  - [`getWrites()`](#getwrites)
  - [`isEmpty()`](#isempty)
  - [`isTransactional()`](#istransactional)

</details>

## Namespace

`OpenFGA\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php)

## Implements

- [`WriteTuplesRequestInterface`](WriteTuplesRequestInterface.md)
- [`RequestInterface`](RequestInterface.md)

## Related Classes

- [WriteTuplesResponse](../Responses/WriteTuplesResponse.md) (response)
- [WriteTuplesRequestInterface](../Requests/WriteTuplesRequestInterface.md) (interface)

## Constants

| Name                    | Value | Description |
| ----------------------- | ----- | ----------- |
| `MAX_PARALLEL_REQUESTS` | `20`  |             |

## Methods

### chunk

```php
public function chunk(int $chunkSize): array<WriteTuplesRequest>

```

Split this request into smaller chunks for non-transactional processing.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L115)

#### Parameters

| Name         | Type  | Description                      |
| ------------ | ----- | -------------------------------- |
| `$chunkSize` | `int` | Maximum tuples per chunk (1-100) |

#### Returns

`array`&lt;[`WriteTuplesRequest`](WriteTuplesRequest.md)&gt; — Array of chunked requests

### getDeletes

```php
public function getDeletes(): ?OpenFGA\Models\Collections\TupleKeysInterface

```

Get the relationship tuples to delete from the store. Returns a collection of relationship tuples that should be removed from the authorization store. Each tuple represents a permission or relationship that will be revoked. The deletion is atomic with any write operations specified in the same request. Each tuple is sent by its user, relation and object; a condition on it is not sent, because the API does not take one.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L187)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — Collection of relationship tuples to remove, or null if no deletions are requested

### getMaxParallelRequests

```php
public function getMaxParallelRequests(): int

```

Get the maximum number of parallel requests for non-transactional mode.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L196)

#### Returns

`int` — Maximum parallel requests (1 for sequential processing)

### getMaxRetries

```php
public function getMaxRetries(): int

```

Get the maximum number of retries for failed chunks in non-transactional mode.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L205)

#### Returns

`int` — Maximum retry attempts

### getMaxTuplesPerChunk

```php
public function getMaxTuplesPerChunk(): int

```

Get the maximum number of tuples per chunk for non-transactional mode.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L214)

#### Returns

`int` — Maximum tuples per chunk (up to 100)

### getModel

```php
public function getModel(): ?string

```

Get the authorization model ID to use for tuple validation. Specifies which version of the authorization model should be used to validate the relationship tuples being written or deleted. This ensures that all tuples conform to the expected schema and relationship types defined in the model. Null leaves the model out of the request, so the server uses the store&#039;s latest model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L223)

#### Returns

`string` &#124; `null`

```php
The authorization model ID for validating tuple operations, or null for the store&#039;s
latest model

```

### getOnDuplicateWrites

```php
public function getOnDuplicateWrites(): ?OpenFGA\Models\Enums\OnDuplicateWrites

```

Get how the server treats a write of a tuple that is already stored. With OnDuplicateWrites::IGNORE, the request sends `on_duplicate: ignore` with its writes, so a tuple already stored with the same condition is skipped instead of failing the request; one stored with a different condition still fails. Error and null send nothing, and the server keeps its default of failing. Every chunk of a non-transactional request carries the same setting.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L232)

#### Returns

[`OnDuplicateWrites`](../Models/Enums/OnDuplicateWrites.md) &#124; `null` — The setting, or null for the server&#039;s default

### getOnMissingDeletes

```php
public function getOnMissingDeletes(): ?OpenFGA\Models\Enums\OnMissingDeletes

```

Get how the server treats a delete of a tuple that does not exist. With OnMissingDeletes::IGNORE, the request sends `on_missing: ignore` with its deletes, so a tuple missing from the store is skipped instead of failing the request. Error and null send nothing, and the server keeps its default of failing. Every chunk of a non-transactional request carries the same setting.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L241)

#### Returns

[`OnMissingDeletes`](../Models/Enums/OnMissingDeletes.md) &#124; `null` — The setting, or null for the server&#039;s default

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext

```

Build a request context for HTTP execution. Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation. The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L252)

#### Parameters

| Name             | Type                     | Description                                                                 |
| ---------------- | ------------------------ | --------------------------------------------------------------------------- |
| `$streamFactory` | `StreamFactoryInterface` | PSR-7 stream factory for creating request body streams from serialized data |

#### Returns

[`RequestContext`](../Network/RequestContext.md) — The prepared request context containing HTTP method, URL, headers, and body ready for execution

### getRetryDelaySeconds

```php
public function getRetryDelaySeconds(): float

```

Get the retry delay in seconds for non-transactional mode.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L274)

#### Returns

`float` — Retry delay in seconds

### getStopOnFirstError

```php
public function getStopOnFirstError(): bool

```

Check if non-transactional processing should stop on first error.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L283)

#### Returns

`bool` — True to stop on first error, false to continue

### getStore

```php
public function getStore(): string

```

Get the store ID where tuples will be written. Identifies the OpenFGA store that contains the authorization data to be modified. All write and delete operations will be performed within the context of this specific store.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L292)

#### Returns

`string` — The store ID containing the authorization data to modify

### getTotalOperations

```php
public function getTotalOperations(): int

```

Get the total number of tuple operations in this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L302)

#### Returns

`int` — Total count of write and delete operations

### getWrites

```php
public function getWrites(): ?OpenFGA\Models\Collections\TupleKeysInterface

```

Get the relationship tuples to write to the store. Returns a collection of relationship tuples that should be added to the authorization store. Each tuple represents a new permission or relationship that will be granted. The write operation is atomic with any delete operations specified in the same request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L314)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — Collection of relationship tuples to add, or null if no writes are requested

### isEmpty

```php
public function isEmpty(): bool

```

Check if this request contains any operations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L324)

#### Returns

`bool` — True if the request has no operations

### isTransactional

```php
public function isTransactional(): bool

```

Check if this request should be executed in transactional mode.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/WriteTuplesRequest.php#L333)

#### Returns

`bool` — True for transactional mode, false for non-transactional
