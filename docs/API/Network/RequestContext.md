# RequestContext

Implementation of request context for OpenFGA API operations.

This class provides a concrete implementation of the RequestContextInterface, encapsulating all the information needed to construct and execute HTTP requests to the OpenFGA API. It stores request metadata including HTTP method, URL, headers, body content, and routing configuration in an immutable structure.

The RequestContext serves as a data transfer object that carries request information from the high-level API operations down to the HTTP transport layer, ensuring that all necessary context is preserved throughout the request processing pipeline.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getBody()`](#getbody)
  - [`getHeaders()`](#getheaders)
  - [`getMethod()`](#getmethod)
  - [`getUrl()`](#geturl)
  - [`isResendable()`](#isresendable)
  - [`maxResponseBytes()`](#maxresponsebytes)
  - [`retriesResponses()`](#retriesresponses)
  - [`useApiUrl()`](#useapiurl)

</details>

## Namespace

`OpenFGA\Network`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php)

## Implements

- [`RequestContextInterface`](RequestContextInterface.md)

## Related Classes

- [RequestContextInterface](../Network/RequestContextInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    RequestMethod $method,
    string $url,
    StreamInterface|null $body = null,
    array<string, string> $headers = [],
    bool $useApiUrl = true,
    bool $resendable = false,
    bool $retryResponses = true,
    int|null $maxResponseBytes = null,
)
```

Create a new request context for an OpenFGA API operation.

Constructs an immutable request context containing all the information necessary to execute an HTTP request to the OpenFGA API. The context encapsulates the request method, target URL, optional body content, custom headers, and routing configuration.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L63)

#### Parameters

| Name                | Type                                             | Description                                                                                                                                                                                                                           |
| ------------------- | ------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$method`           | [`RequestMethod`](RequestMethod.md)              | The HTTP method for this request (GET, POST, PUT, DELETE)                                                                                                                                                                             |
| `$url`              | `string`                                         | The target URL path for the API operation, typically relative to the base API URL                                                                                                                                                     |
| `$body`             | `Psr\Http\Message\StreamInterface` &#124; `null` | Optional request body stream containing JSON data for POST/PUT operations                                                                                                                                                             |
| `$headers`          | `array`&lt;`string`, `string`&gt;                | Custom HTTP headers to include with the request, merged with default headers                                                                                                                                                          |
| `$useApiUrl`        | `bool`                                           | Whether to prepend the base API URL to the request URL (true for most operations)                                                                                                                                                     |
| `$resendable`       | `bool`                                           | Whether the request may be sent again after a transport error, because repeating it has no further effect (true for a check, a read, or an assertion write that replaces; false for anything that creates something or writes tuples) |
| `$retryResponses`   | `bool`                                           | Whether the request manager may send the request again after a 429, or after a 408, 422, 502, 503 or 504 when it is resendable (false for a chunk of a non-transactional write, which is retried by the write itself)                 |
| `$maxResponseBytes` | `int` &#124; `null`                              | The most bytes a valid answer takes (for example 1048576), which limits the response when it is below the client's httpMaxResponseBytes, or null for the client's limit alone                                                         |

### getBody

```php
public function getBody(): ?Psr\Http\Message\StreamInterface
```

Get the request body stream.

Returns the PSR-7 stream containing the request body data for operations that require sending data to the OpenFGA API. The body typically contains JSON-encoded request parameters for operations like writing relationships, creating authorization models, or checking permissions.

Operations that only retrieve data (such as reading relationships or listing stores) typically have no body content and will return null.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L79)

#### Returns

`Psr\Http\Message\StreamInterface` &#124; `null` — The request body stream containing JSON data, or null for operations without body content

### getHeaders

```php
public function getHeaders(): array
```

Get the request headers.

Returns an associative array of HTTP headers that should be included with the request. This typically includes content-type headers, authentication headers, and any custom headers required for specific API operations.

Headers are merged with default headers provided by the RequestManager, with context-specific headers taking precedence over defaults. Common headers include Content-Type for JSON requests and Authorization for API authentication.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L88)

#### Returns

`array`&lt;`string`, `string`&gt; — Associative array mapping header names to their values

### getMethod

```php
public function getMethod(): OpenFGA\Network\RequestMethod
```

Get the HTTP method for the request.

Returns the HTTP method that should be used for this API operation. Different OpenFGA operations use different HTTP methods based on their semantic meaning:

- GET for reading data (listing stores, reading relationships)
- POST for creating or querying (authorization checks, writing relationships)
- PUT for updating existing resources
- DELETE for removing resources

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L97)

#### Returns

[`RequestMethod`](RequestMethod.md) — The HTTP method enum value indicating the request type

### getUrl

```php
public function getUrl(): string
```

Get the URL for the request.

Returns the target URL path for this API operation. This is typically a relative path that gets combined with the base API URL to form the complete request URL. For example, "/stores" for listing stores or "/stores/{store_id}/check" for authorization checks.

The URL may contain path parameters that have been resolved with actual values (like store IDs or model IDs) before being included in the context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L106)

#### Returns

`string` — The target URL path for the API operation

### isResendable

```php
public function isResendable(): bool
```

Tell whether the request may be sent again after a transport error.

A request that is safe to repeat, such as a check or a listing, may be handed to the retry strategy, and is also sent again after a 408, 422, 502, 503 or 504. Anything else is not sent again after a transport error or those statuses, because the server may have applied the first attempt even though its answer never arrived; it is sent again only after a 429, as retriesResponses() allows.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L122)

#### Returns

`bool` — True when the request may be sent again after a transport error, false when it may not

### maxResponseBytes

```php
public function maxResponseBytes(): int|null
```

Read the size ceiling of this operation's answer.

An operation whose valid answers are always small, such as a check, sets one, so a server that answers with something huge can't exhaust memory. The response is held to the smaller of this and the client's `httpMaxResponseBytes`.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L136)

#### Returns

`int` &#124; `null` — The most bytes to read of the response (for example 1048576), or null for the client's limit alone

### retriesResponses

```php
public function retriesResponses(): bool
```

Tell whether a refused or unavailable response may be answered by sending the request again.

When the server answers 429, the request manager waits as long as the `Retry-After` header asks, up to 30 seconds, and sends the request again, up to `httpMaxRetries` times. A request that is safe to repeat is also sent again after a 408, 422, 502, 503 or 504. A chunk of a non-transactional write says no, because the write retries each chunk itself.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L152)

#### Returns

`bool` — True when the request manager may retry a refused response, false when it returns the first one

### useApiUrl

```php
public function useApiUrl(): bool
```

Determine if the API URL should be used as a prefix.

Controls whether the base API URL should be prepended to the request URL. Most OpenFGA API operations use the standard API base URL, but some operations (like health checks or custom endpoints) might use alternative base URLs or absolute URLs.

When true, the RequestManager will prepend the configured API base URL to the request URL. When false, the URL is used as-is, allowing for complete URL override when necessary.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestContext.php#L161)

#### Returns

`bool` — True if the API base URL should be prepended to the request URL, false to use the URL as-is
