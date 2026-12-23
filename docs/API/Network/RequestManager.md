# RequestManager

Concrete implementation of HTTP request management for OpenFGA API communication.

This class provides the core HTTP communication layer for the OpenFGA SDK, handling all aspects of request construction, execution, and response processing. It integrates with PSR-7 HTTP message interfaces and PSR-18 HTTP clients to provide a flexible, testable HTTP transport layer.

The RequestManager manages:

- PSR-17 factory auto-discovery and configuration
- HTTP client configuration and request execution
- Authentication header management
- Request URL construction and routing
- Error response parsing and exception handling
- User-Agent header management for SDK identification

The implementation uses lazy initialization for PSR components, automatically discovering suitable implementations when not explicitly provided. This ensures compatibility with a wide range of HTTP libraries while maintaining optimal performance.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`executeParallel()`](#executeparallel)
  - [`getHttpClient()`](#gethttpclient)
  - [`getHttpRequestFactory()`](#gethttprequestfactory)
  - [`getHttpResponseFactory()`](#gethttpresponsefactory)
  - [`getHttpStreamFactory()`](#gethttpstreamfactory)
  - [`handleResponseException()`](#handleresponseexception)
  - [`request()`](#request)
  - [`send()`](#send)

</details>

## Namespace

`OpenFGA\Network`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php)

## Implements

- [`RequestManagerInterface`](RequestManagerInterface.md)

## Related Classes

- [RequestManagerInterface](../Network/RequestManagerInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    string $url,
    int $maxRetries,
    string|null $authorizationHeader = null,
    ClientInterface|null $httpClient = null,
    ResponseFactoryInterface|null $httpResponseFactory = null,
    StreamFactoryInterface|null $httpStreamFactory = null,
    RequestFactoryInterface|null $httpRequestFactory = null,
    TelemetryInterface|null $telemetry = null,
    HttpClientInterface|null $httpClientWrapper = null,
    RetryStrategyInterface|null $retryStrategy = null,
    ConcurrentExecutorInterface|null $concurrentExecutor = null,
    AuthenticationServiceInterface|null $authenticationService = null,
    float|null $maxRetryAfterWait = 90.0,
)
```

Create a new RequestManager for OpenFGA API communication.

Constructs a request manager with the specified configuration for communicating with the OpenFGA API. PSR components can be explicitly provided for testing or specific HTTP client requirements, or left null for automatic discovery.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L180)

#### Parameters

| Name                     | Type                                                                                            | Description                                                                                                                                                                                                                                                                         |
| ------------------------ | ----------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$url`                   | `string`                                                                                        | The base URL for the OpenFGA API endpoint                                                                                                                                                                                                                                           |
| `$maxRetries`            | `int`                                                                                           | Maximum number of retry attempts for failed requests                                                                                                                                                                                                                                |
| `$authorizationHeader`   | `string` &#124; `null`                                                                          | Optional Authorization header value for API authentication (deprecated - use authenticationService)                                                                                                                                                                                 |
| `$httpClient`            | `Psr\Http\Client\ClientInterface` &#124; `null`                                                 | Optional PSR-18 HTTP client, auto-discovered if not provided                                                                                                                                                                                                                        |
| `$httpResponseFactory`   | `Psr\Http\Message\ResponseFactoryInterface` &#124; `null`                                       | Optional PSR-17 response factory, auto-discovered if not provided                                                                                                                                                                                                                   |
| `$httpStreamFactory`     | `Psr\Http\Message\StreamFactoryInterface` &#124; `null`                                         | Optional PSR-17 stream factory, auto-discovered if not provided                                                                                                                                                                                                                     |
| `$httpRequestFactory`    | `Psr\Http\Message\RequestFactoryInterface` &#124; `null`                                        | Optional PSR-17 request factory, auto-discovered if not provided                                                                                                                                                                                                                    |
| `$telemetry`             | [`TelemetryInterface`](../Observability/TelemetryInterface.md) &#124; `null`                    | Optional telemetry provider that records requests and retries; null records nothing                                                                                                                                                                                                 |
| `$httpClientWrapper`     | [`HttpClientInterface`](HttpClientInterface.md) &#124; `null`                                   | Optional HTTP client wrapper                                                                                                                                                                                                                                                        |
| `$retryStrategy`         | [`RetryStrategyInterface`](RetryStrategyInterface.md) &#124; `null`                             | Optional retry strategy                                                                                                                                                                                                                                                             |
| `$concurrentExecutor`    | [`ConcurrentExecutorInterface`](ConcurrentExecutorInterface.md) &#124; `null`                   | Optional concurrent executor                                                                                                                                                                                                                                                        |
| `$authenticationService` | [`AuthenticationServiceInterface`](../Services/AuthenticationServiceInterface.md) &#124; `null` | Optional authentication service for dynamic header resolution                                                                                                                                                                                                                       |
| `$maxRetryAfterWait`     | `float` &#124; `null`                                                                           | The most seconds one API request may wait in all before resending refused responses (for example 2.0), counting the waits of any token request made for it; 90 seconds by default, null for no limit, and a negative or NaN value is treated as 0, which turns response retries off |

### executeParallel

```php
public function executeParallel(
    array<callable(): (FailureInterface|SuccessInterface)> $tasks,
    int $maxParallelRequests,
    bool $stopOnFirstError,
): array<FailureInterface|SuccessInterface>
```

Execute multiple tasks concurrently using Fibers.

This method creates and manages Fibers for concurrent execution of the provided tasks. It respects the maximum parallelism limit and efficiently schedules fiber execution to maximize throughput.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L299)

#### Parameters

| Name                   | Type                                                              | Description                            |
| ---------------------- | ----------------------------------------------------------------- | -------------------------------------- |
| `$tasks`               | `array`&lt;`callable(): (FailureInterface\|SuccessInterface)`&gt; | Array of tasks to execute concurrently |
| `$maxParallelRequests` | `int`                                                             | Maximum concurrent requests            |
| `$stopOnFirstError`    | `bool`                                                            | Whether to stop on first error         |

#### Returns

`array`&lt;[`FailureInterface`](../Results/FailureInterface.md) &#124; [`SuccessInterface`](../Results/SuccessInterface.md)&gt; — Results from all tasks in the same order as input

#### Throws

- `Throwable` — If task execution fails

### getHttpClient

```php
public function getHttpClient(): Psr\Http\Client\ClientInterface
```

Get the configured PSR-18 HTTP client.

Returns the HTTP client instance used for executing requests to the OpenFGA API. The client handles the actual network communication and can be any PSR-18 compatible implementation such as Guzzle, cURL, or others. If no client was explicitly provided during construction, the RequestManager will attempt to discover one automatically using PSR Discovery.

The HTTP client is responsible for network-level concerns including connection management, SSL/TLS handling, timeout enforcement, and low-level HTTP protocol implementation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L332)

#### Returns

`Psr\Http\Client\ClientInterface` — The PSR-18 HTTP client instance for executing requests

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- `LogicException` — If the held HTTP client is not a PSR-18 client
- `ReflectionException` — If exception location capture fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If no HTTP client is configured and auto-discovery fails

### getHttpRequestFactory

```php
public function getHttpRequestFactory(): Psr\Http\Message\RequestFactoryInterface
```

Get the configured PSR-17 HTTP request factory.

Returns the factory used for creating PSR-7 HTTP request objects. This factory is used to construct HTTP requests from OpenFGA request contexts, including setting the appropriate method, URI, headers, and body content.

If no factory was explicitly provided during construction, the RequestManager will attempt to discover one automatically using PSR Discovery.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L356)

#### Returns

`Psr\Http\Message\RequestFactoryInterface` — The PSR-17 factory for creating HTTP request objects

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If no request factory is configured and auto-discovery fails

### getHttpResponseFactory

```php
public function getHttpResponseFactory(): Psr\Http\Message\ResponseFactoryInterface
```

Get the configured PSR-17 HTTP response factory.

Returns the factory used for creating PSR-7 HTTP response objects. This is primarily used for testing and mocking scenarios where custom responses need to be constructed programmatically.

If no factory was explicitly provided during construction, the RequestManager will attempt to discover one automatically using PSR Discovery.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L378)

#### Returns

`Psr\Http\Message\ResponseFactoryInterface` — The PSR-17 factory for creating HTTP response objects

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If no response factory is configured and auto-discovery fails

### getHttpStreamFactory

```php
public function getHttpStreamFactory(): Psr\Http\Message\StreamFactoryInterface
```

Get the configured PSR-17 HTTP stream factory.

Returns the factory used for creating PSR-7 stream objects for HTTP message bodies. This factory is used to convert request data (such as JSON payloads) into stream objects that can be attached to HTTP requests.

If no factory was explicitly provided during construction, the RequestManager will attempt to discover one automatically using PSR Discovery.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L400)

#### Returns

`Psr\Http\Message\StreamFactoryInterface` — The PSR-17 factory for creating HTTP message body streams

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If no stream factory is configured and auto-discovery fails

### handleResponseException

```php
public static function handleResponseException(
    Psr\Http\Message\ResponseInterface $response,
    ?Psr\Http\Message\RequestInterface $request = null,
): never
```

Handle error responses by throwing appropriate exceptions.

Analyzes HTTP error responses to determine the specific type of error and throws the most appropriate exception with comprehensive context information. This method processes:

- HTTP status codes (400, 401, 403, 404, 409, 422, 500, etc.)
- Error response bodies containing detailed error information
- OpenFGA-specific error codes and messages
- Request context for debugging purposes

The method provides structured error information that applications can use for error handling, user messaging, and debugging. Different exception types are thrown based on the error category to enable appropriate handling strategies. The exception's `context()` holds the server's message under `error` (or the raw body when it has no string `message`) and its error code under `code` when the body has a string `code`.

Common error scenarios include:

- 400 Bad Request: Invalid request parameters or malformed data
- 401 Unauthorized: Missing or invalid authentication credentials
- 403 Forbidden: Valid credentials but insufficient permissions
- 404 Not Found: Requested resource (store, model) does not exist
- 409 Conflict: Request conflicts with current resource state
- 422 Unprocessable Entity: Request timeout or processing limits exceeded
- 500 Internal Server Error: Server-side processing failures

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L247)

#### Parameters

| Name        | Type                                              | Description                                                    |
| ----------- | ------------------------------------------------- | -------------------------------------------------------------- |
| `$response` | `Psr\Http\Message\ResponseInterface`              | The HTTP error response to analyze and convert to an exception |
| `$request`  | `Psr\Http\Message\RequestInterface` &#124; `null` | Optional request context for enhanced error reporting          |

#### Returns

`never` — This method always throws an exception and never returns normally

#### Throws

- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — For all HTTP error status codes with detailed error context, request information, and suggested remediation

### request

```php
public function request(OpenFGA\Requests\RequestInterface $request): Psr\Http\Message\RequestInterface
```

Convert an OpenFGA request into a PSR-7 HTTP request.

Transforms high-level OpenFGA API requests into standardized PSR-7 HTTP requests that can be executed by any PSR-18 compliant HTTP client. This process includes:

- Building the complete request URL from the base API URL and endpoint path
- Setting appropriate HTTP method based on the operation type
- Adding authentication headers using configured credentials
- Serializing request data to JSON and creating appropriate body streams
- Setting required headers (Content-Type, User-Agent, etc.)

The conversion process ensures that all OpenFGA API requirements are met, including proper content negotiation, authentication, and request formatting according to the OpenFGA API specification. When the request's context says it is resendable, the returned PSR-7 request is remembered as one that send() may hand to the retry strategy.

The PSR-7 request carries at most one Authorization header: the configured credentials' when there are any, otherwise the one the request's context carries. A value the PSR-7 library rejects fails with an AuthenticationException that does not hold it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L425)

#### Parameters

| Name       | Type                                                  | Description                                   |
| ---------- | ----------------------------------------------------- | --------------------------------------------- |
| `$request` | [`RequestInterface`](../Requests/RequestInterface.md) | The high-level OpenFGA API request to convert |

#### Returns

`Psr\Http\Message\RequestInterface` — The PSR-7 HTTP request ready for execution

#### Throws

- [`AuthenticationException`](../Exceptions/AuthenticationException.md) — If the PSR-7 library rejects the Authorization header value: the SDK's, or the request context's own when the SDK has none
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If authentication header retrieval fails
- `JsonException` — If request data serialization fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If request conversion fails due to invalid parameters, serialization errors, or configuration issues

### send

```php
public function send(Psr\Http\Message\RequestInterface $request): Psr\Http\Message\ResponseInterface
```

Send an HTTP request and return the response.

Executes the provided PSR-7 HTTP request using the configured HTTP client with comprehensive error handling and retry logic. This method handles:

- Network-level errors (connection failures, timeouts, DNS issues)
- HTTP-level errors (4xx and 5xx status codes)
- Automatic retry logic for transient failures
- Response validation and error context extraction

The method provides detailed error information for debugging, including request/response details, error codes, and suggested remediation steps when requests fail. Successful responses are returned as-is for further processing by the calling code.

Only a request that request() built from a resendable context, and that is passed here unchanged, goes to the retry strategy after a transport error, or is sent again after a 408, 422, 502, 503 or 504. A request refused with 429 is sent again whatever it is, unless request() built it from a context that does not retry responses. Retries share one budget of maxRetries, and each response retry waits as long as Retry-After asks, up to 30 seconds.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Network/RequestManager.php#L534)

#### Parameters

| Name       | Type                                | Description                       |
| ---------- | ----------------------------------- | --------------------------------- |
| `$request` | `Psr\Http\Message\RequestInterface` | The PSR-7 HTTP request to execute |

#### Returns

`Psr\Http\Message\ResponseInterface` — The HTTP response from the OpenFGA API

#### Throws

- [`ConfigurationException`](../Exceptions/ConfigurationException.md) — If no PSR-18 HTTP client was given and none can be discovered
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails
- `Throwable` — If the request fails and cannot be recovered
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the request fails due to client configuration, authentication, validation issues, network connectivity, server errors, or API-level failures
