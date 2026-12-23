# ListAuthorizationModelsRequest

Request for listing all authorization models in a store.

This request retrieves a paginated list of authorization models, including their IDs and metadata. It's useful for browsing available models, model management interfaces, and selecting models for operations.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getContinuationToken()`](#getcontinuationtoken)
  - [`getPageSize()`](#getpagesize)
  - [`getRequest()`](#getrequest)
  - [`getStore()`](#getstore)

</details>

## Namespace

`OpenFGA\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListAuthorizationModelsRequest.php)

## Implements

- [`ListAuthorizationModelsRequestInterface`](ListAuthorizationModelsRequestInterface.md)
- [`RequestInterface`](RequestInterface.md)

## Related Classes

- [ListAuthorizationModelsResponse](../Responses/ListAuthorizationModelsResponse.md) (response)
- [ListAuthorizationModelsRequestInterface](../Requests/ListAuthorizationModelsRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(string $store, string|null $continuationToken = null, int|null $pageSize = null)
```

Create a new authorization models listing request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListAuthorizationModelsRequest.php#L40)

#### Parameters

| Name                 | Type                   | Description                                             |
| -------------------- | ---------------------- | ------------------------------------------------------- |
| `$store`             | `string`               | The ID of the store containing the authorization models |
| `$continuationToken` | `string` &#124; `null` | Token for pagination to get the next page of results    |
| `$pageSize`          | `int` &#124; `null`    | Maximum number of models to return per page             |

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the store ID is empty, "." or "..", or the continuation token is empty (but not null)
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getContinuationToken

```php
public function getContinuationToken(): ?string
```

Get the continuation token for paginated results.

Returns the pagination token from a previous list models operation to continue retrieving results from where the last request left off. This enables efficient pagination through stores with many model versions without missing or duplicating entries.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListAuthorizationModelsRequest.php#L60)

#### Returns

`string` &#124; `null` — The continuation token from a previous operation, or null for the first page

### getPageSize

```php
public function getPageSize(): ?int
```

Get the maximum number of models to return per page.

Specifies the page size for paginated results. This controls how many authorization models are returned in a single response. Smaller page sizes reduce memory usage and latency, while larger page sizes reduce the number of API calls needed to retrieve all model versions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListAuthorizationModelsRequest.php#L69)

#### Returns

`int` &#124; `null` — The maximum number of models to return per page, or null to use the default page size

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListAuthorizationModelsRequest.php#L78)

#### Parameters

| Name             | Type                                      | Description                                                                 |
| ---------------- | ----------------------------------------- | --------------------------------------------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface` | PSR-7 stream factory for creating request body streams from serialized data |

#### Returns

[`RequestContext`](../Network/RequestContext.md) — The prepared request context containing HTTP method, URL, headers, and body ready for execution

#### Throws

- `InvalidArgumentException` — If request parameters are invalid
- `JsonException` — If request serialization fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If request validation fails or required parameters are missing

### getStore

```php
public function getStore(): string
```

Get the store ID containing the authorization models to list.

Identifies which OpenFGA store contains the authorization models to enumerate. Each store maintains its own independent collection of model versions, representing the evolution of that store's authorization schema over time.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/ListAuthorizationModelsRequest.php#L98)

#### Returns

`string` — The store ID containing the authorization models to list
