# ConfigurationRequestInterface

Reads a store's AuthZEN configuration: the Policy Decision Point and the endpoints it serves.

This is AuthZEN's PDP metadata discovery. OpenFGA serves it per store, so the endpoints it returns are absolute URLs for that store. Use it to point an AuthZEN client or gateway at OpenFGA without hard-coding its URLs.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getRequest()`](#getrequest)
  - [`getStore()`](#getstore)

</details>

## Namespace

`OpenFGA\AuthZen\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ConfigurationRequestInterface.php)

## Implements

- [`RequestInterface`](../../Requests/RequestInterface.md)

## Related Classes

- [ConfigurationResponseInterface](../../AuthZen/Responses/ConfigurationResponseInterface.md) (response)
- [ConfigurationRequest](../../AuthZen/Requests/ConfigurationRequest.md) (implementation)

## Methods

### getRequest

```php
public function getRequest(StreamFactoryInterface $streamFactory): RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/RequestInterface.php#L57)

#### Parameters

| Name             | Type                                      | Description                                                                 |
| ---------------- | ----------------------------------------- | --------------------------------------------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface` | PSR-7 stream factory for creating request body streams from serialized data |

#### Returns

[`RequestContext`](../../Network/RequestContext.md) — The prepared request context containing HTTP method, URL, headers, and body ready for execution

#### Throws

- `InvalidArgumentException` — If request parameters are invalid
- `JsonException` — If request serialization fails
- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If request validation fails or required parameters are missing

### getStore

```php
public function getStore(): string
```

Get the store whose configuration to read.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ConfigurationRequestInterface.php#L29)

#### Returns

`string` — The store ID
