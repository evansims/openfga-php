# HttpService

Default implementation of HttpServiceInterface.

This implementation delegates to RequestManager for actual HTTP operations, providing a clean abstraction layer between the Client and network concerns. It emits events for telemetry and observability without direct coupling.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getLastRequest()`](#getlastrequest)
  - [`getLastResponse()`](#getlastresponse)
  - [`send()`](#send)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpService.php)

## Implements

- [`HttpServiceInterface`](HttpServiceInterface.md)

## Related Classes

- [HttpServiceInterface](../Services/HttpServiceInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    RequestManagerInterface $requestManager,
    EventDispatcherInterface|null $eventDispatcher = null,
    int $maxResponseBytes = 16777216,
)
```

Create a new HttpService instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpService.php#L95)

#### Parameters

| Name                | Type                                                                              | Description                                                                                                                                                                                  |
| ------------------- | --------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `$requestManager`   | [`RequestManagerInterface`](../Network/RequestManagerInterface.md)                | The request manager for handling HTTP operations                                                                                                                                             |
| `$eventDispatcher`  | [`EventDispatcherInterface`](../Events/EventDispatcherInterface.md) &#124; `null` | Optional event dispatcher for telemetry events                                                                                                                                               |
| `$maxResponseBytes` | `positive-int`                                                                    | Largest body to read, in bytes (for example 1048576); an operation whose answers are always small has a lower ceiling of its own, and a streamed list of objects answered with 200 is exempt |

### getLastRequest

```php
public function getLastRequest(): ?Psr\Http\Message\RequestInterface
```

Get the last HTTP request sent.

Returns the most recent HTTP request this service sent, useful for debugging and error reporting. A call that fails before its request is sent, such as one whose authentication fails while the request is built, leaves it as it was. The returned request shows `[redacted]` in place of credential headers, so it is for inspection and not for sending again. A token request to an identity provider is never recorded here.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpService.php#L106)

#### Returns

`Psr\Http\Message\RequestInterface` &#124; `null` — The last request sent, or null if none has been sent

### getLastResponse

```php
public function getLastResponse(): ?Psr\Http\Message\ResponseInterface
```

Get the HTTP response to the last request sent.

Returns the response to the request that getLastRequest() returns, useful for debugging and error reporting. A response with an error status, or with a body over the size limit, is still recorded. When that request got no response, for example because the connection failed, this is null. A call that fails before its request is sent leaves getLastRequest() and getLastResponse() as they were. A token request to an identity provider, and its response, are never recorded here.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpService.php#L115)

#### Returns

`Psr\Http\Message\ResponseInterface` &#124; `null` — The response to the last request sent, or null if it got none

### send

```php
public function send(OpenFGA\Requests\RequestInterface $request): Psr\Http\Message\ResponseInterface
```

Send an HTTP request.

Sends a request to the OpenFGA API and returns the response. This method handles all HTTP-level concerns including authentication, retries, and error handling. A response body larger than the configured limit fails with a NetworkException (NetworkError::Unexpected) whose context message names the limit; a streamed list of objects answered with 200 is exempt.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpService.php#L129)

#### Parameters

| Name       | Type                                                  | Description                 |
| ---------- | ----------------------------------------------------- | --------------------------- |
| `$request` | [`RequestInterface`](../Requests/RequestInterface.md) | The OpenFGA request to send |

#### Returns

`Psr\Http\Message\ResponseInterface` — The HTTP response

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If request processing fails
- `InvalidArgumentException` — If request parameters are invalid
- `JsonException` — If request serialization fails
- `Throwable` — If an unexpected error occurs
- [`NetworkException`](../Exceptions/NetworkException.md) — For network-related errors
