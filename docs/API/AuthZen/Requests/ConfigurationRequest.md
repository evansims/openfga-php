# ConfigurationRequest

Request for a store's AuthZEN configuration.

The request is sent to `GET /.well-known/authzen-configuration/{store_id}` without a body.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getRequest()`](#getrequest)
  - [`getStore()`](#getstore)

</details>

## Namespace

`OpenFGA\AuthZen\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ConfigurationRequest.php)

## Implements

- [`ConfigurationRequestInterface`](ConfigurationRequestInterface.md)
- [`RequestInterface`](../../Requests/RequestInterface.md)

## Related Classes

- [ConfigurationResponse](../../AuthZen/Responses/ConfigurationResponse.md) (response)
- [ConfigurationRequestInterface](../../AuthZen/Requests/ConfigurationRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(string $store)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ConfigurationRequest.php#L38)

#### Parameters

| Name     | Type     | Description  |
| -------- | -------- | ------------ |
| `$store` | `string` | The store ID |

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the store ID is empty, ".", or ".."
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ConfigurationRequest.php#L54)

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ConfigurationRequest.php#L70)

#### Returns

`string` — The store ID
