# GetAuthorizationModelRequest

Request for retrieving a specific authorization model by its ID.

This request fetches the complete definition of an authorization model, including all type definitions, relations, and conditions. It's useful for inspecting model configurations, debugging, and model management.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getModel()`](#getmodel)
  - [`getRequest()`](#getrequest)
  - [`getStore()`](#getstore)

</details>

## Namespace

`OpenFGA\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Requests/GetAuthorizationModelRequest.php)

## Implements

- [`GetAuthorizationModelRequestInterface`](GetAuthorizationModelRequestInterface.md)
- [`RequestInterface`](RequestInterface.md)

## Related Classes

- [GetAuthorizationModelResponse](../Responses/GetAuthorizationModelResponse.md) (response)
- [GetAuthorizationModelRequestInterface](../Requests/GetAuthorizationModelRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(string $store, string $model)
```

Create a new authorization model retrieval request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/GetAuthorizationModelRequest.php#L38)

#### Parameters

| Name     | Type     | Description                                            |
| -------- | -------- | ------------------------------------------------------ |
| `$store` | `string` | The ID of the store containing the authorization model |
| `$model` | `string` | The ID of the authorization model to retrieve          |

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the store ID or model ID is empty, "." or ".."
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getModel

```php
public function getModel(): string
```

Get the authorization model ID to retrieve.

Specifies which version of the authorization model should be fetched from the store. Each model has a unique identifier that allows you to retrieve specific versions even as new models are created.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/GetAuthorizationModelRequest.php#L59)

#### Returns

`string` — The unique identifier of the authorization model to retrieve

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/GetAuthorizationModelRequest.php#L68)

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

Get the store ID containing the authorization model.

Identifies which OpenFGA store contains the authorization model to retrieve. Each store can contain multiple model versions, and this specifies which store context to search within.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/GetAuthorizationModelRequest.php#L82)

#### Returns

`string` — The store ID containing the authorization model to retrieve
