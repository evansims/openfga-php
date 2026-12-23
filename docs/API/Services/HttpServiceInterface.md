# HttpServiceInterface

Service for handling HTTP communication.

This service abstracts HTTP operations from the Client class, providing a clean interface for sending requests and managing HTTP-related state like last request/response tracking.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getLastRequest()`](#getlastrequest)
  - [`getLastResponse()`](#getlastresponse)
  - [`send()`](#send)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpServiceInterface.php)

## Related Classes

- [HttpService](../Services/HttpService.md) (implementation)

## Methods

### getLastRequest

```php
public function getLastRequest(): Psr\Http\Message\RequestInterface|null
```

Get the last HTTP request sent.

Returns the most recent HTTP request this service sent, useful for debugging and error reporting. A call that fails before its request is sent, such as one whose authentication fails while the request is built, leaves it as it was. The returned request shows `[redacted]` in place of credential headers, so it is for inspection and not for sending again. A token request to an identity provider is never recorded here.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpServiceInterface.php#L32)

#### Returns

`Psr\Http\Message\RequestInterface` &#124; `null` — The last request sent, or null if none has been sent

### getLastResponse

```php
public function getLastResponse(): Psr\Http\Message\ResponseInterface|null
```

Get the HTTP response to the last request sent.

Returns the response to the request that getLastRequest() returns, useful for debugging and error reporting. A response with an error status, or with a body over the size limit, is still recorded. When that request got no response, for example because the connection failed, this is null. A call that fails before its request is sent leaves getLastRequest() and getLastResponse() as they were. A token request to an identity provider, and its response, are never recorded here.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpServiceInterface.php#L46)

#### Returns

`Psr\Http\Message\ResponseInterface` &#124; `null` — The response to the last request sent, or null if it got none

### send

```php
public function send(RequestInterface $request): Psr\Http\Message\ResponseInterface
```

Send an HTTP request.

Sends a request to the OpenFGA API and returns the response. This method handles all HTTP-level concerns including authentication, retries, and error handling. A response body larger than the configured limit fails with a NetworkException (NetworkError::Unexpected) whose context message names the limit; a streamed list of objects answered with 200 is exempt.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/HttpServiceInterface.php#L64)

#### Parameters

| Name       | Type                                                  | Description                 |
| ---------- | ----------------------------------------------------- | --------------------------- |
| `$request` | [`RequestInterface`](../Requests/RequestInterface.md) | The OpenFGA request to send |

#### Returns

`Psr\Http\Message\ResponseInterface` — The HTTP response

#### Throws

- [`NetworkException`](../Exceptions/NetworkException.md) — For network-related errors
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — For other client errors
