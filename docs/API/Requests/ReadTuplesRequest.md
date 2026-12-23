# ReadTuplesRequest

Request for reading relationship tuples that match specified criteria.

This request retrieves tuples from a store based on filtering criteria, with support for pagination and consistency levels. It's essential for querying existing relationships, debugging authorization data, and building administrative interfaces.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getConsistency()`](#getconsistency)
  - [`getContinuationToken()`](#getcontinuationtoken)
  - [`getPageSize()`](#getpagesize)
  - [`getRequest()`](#getrequest)
  - [`getStore()`](#getstore)
  - [`getTupleKey()`](#gettuplekey)

</details>

## Namespace

`OpenFGA\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Requests/ReadTuplesRequest.php)

## Implements

- [`ReadTuplesRequestInterface`](ReadTuplesRequestInterface.md)
- [`RequestInterface`](RequestInterface.md)

## Related Classes

- [ReadTuplesResponse](../Responses/ReadTuplesResponse.md) (response)
- [ReadTuplesRequestInterface](../Requests/ReadTuplesRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    string $store,
    TupleKeyInterface $tupleKey,
    string|null $continuationToken = null,
    int|null $pageSize = null,
    Consistency|null $consistency = null,
)
```

Create a new tuples reading request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ReadTuplesRequest.php#L48)

#### Parameters

| Name                 | Type                                                          | Description                                          |
| -------------------- | ------------------------------------------------------------- | ---------------------------------------------------- |
| `$store`             | `string`                                                      | The ID of the store containing the tuples            |
| `$tupleKey`          | [`TupleKeyInterface`](../Models/TupleKeyInterface.md)         | The tuple key filter for reading specific tuples     |
| `$continuationToken` | `string` &#124; `null`                                        | Token for pagination to get the next page of results |
| `$pageSize`          | `int` &#124; `null`                                           | Maximum number of tuples to return per page          |
| `$consistency`       | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null` | The read consistency level for the operation         |

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the store ID is empty, "." or "..", page size is invalid, or continuation token is empty (but not null)
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getConsistency

```php
public function getConsistency(): ?OpenFGA\Models\Enums\Consistency
```

Get the read consistency level for the read operation.

Determines the consistency guarantees for reading relationship tuples. This allows you to balance between read performance and data freshness based on your application's requirements.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ReadTuplesRequest.php#L74)

#### Returns

[`Consistency`](../Models/Enums/Consistency.md) &#124; `null` — The consistency level for the operation, or null to use the default consistency setting

### getContinuationToken

```php
public function getContinuationToken(): ?string
```

Get the continuation token for paginated results.

Returns the pagination token from a previous read operation to continue retrieving results from where the last request left off. This enables efficient pagination through large result sets without missing or duplicating tuples.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ReadTuplesRequest.php#L83)

#### Returns

`string` &#124; `null` — The continuation token from a previous read operation, or null for the first page

### getPageSize

```php
public function getPageSize(): ?int
```

Get the maximum number of tuples to return.

Specifies the page size for paginated results. This controls how many relationship tuples are returned in a single response. Smaller page sizes reduce memory usage and latency, while larger page sizes reduce the number of API calls needed for large datasets.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ReadTuplesRequest.php#L92)

#### Returns

`int` &#124; `null` — The maximum number of tuples to return per page, or null to use the default page size

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ReadTuplesRequest.php#L103)

#### Parameters

| Name             | Type                                      | Description                                                                 |
| ---------------- | ----------------------------------------- | --------------------------------------------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface` | PSR-7 stream factory for creating request body streams from serialized data |

#### Returns

[`RequestContext`](../Network/RequestContext.md) — The prepared request context containing HTTP method, URL, headers, and body ready for execution

#### Throws

- `JsonException` — If the request body cannot be serialized to JSON
- `InvalidArgumentException` — If request parameters are invalid
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If request validation fails or required parameters are missing

### getStore

```php
public function getStore(): string
```

Get the store ID containing the tuples to read.

Identifies which OpenFGA store contains the relationship tuples to query. All read operations will be performed within the context of this specific store, ensuring data isolation from other stores.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ReadTuplesRequest.php#L132)

#### Returns

`string` — The store ID containing the relationship tuples to read

### getTupleKey

```php
public function getTupleKey(): OpenFGA\Models\TupleKeyInterface
```

Get the tuple key pattern for filtering results.

Specifies the relationship pattern to match when reading tuples. This can include specific values for object, user, and relation, or use partial patterns with wildcards to match multiple tuples. Empty or null values in the tuple key act as wildcards. A condition on the tuple key is not sent, because the API does not filter by condition.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ReadTuplesRequest.php#L141)

#### Returns

[`TupleKeyInterface`](../Models/TupleKeyInterface.md) — The relationship tuple pattern for filtering results
