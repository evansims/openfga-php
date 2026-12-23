# ResourceSearchRequest

Request for an AuthZEN resource search: which resources of a type may this subject perform this action on?

The request is sent to `POST /stores/{store_id}/access/v1/search/resource`. A page token or limit, when given, is sent as `page`; a model ID, when given, as the `Openfga-Authorization-Model-Id` header. The SDK fetches one page per request: pass the next token of a page to fetch the page after it.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getAction()`](#getaction)
  - [`getContext()`](#getcontext)
  - [`getModel()`](#getmodel)
  - [`getPageLimit()`](#getpagelimit)
  - [`getPageToken()`](#getpagetoken)
  - [`getRequest()`](#getrequest)
  - [`getResource()`](#getresource)
  - [`getStore()`](#getstore)
  - [`getSubject()`](#getsubject)

</details>

## Namespace

`OpenFGA\AuthZen\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php)

## Implements

- [`ResourceSearchRequestInterface`](ResourceSearchRequestInterface.md)
- [`RequestInterface`](../../Requests/RequestInterface.md)

## Related Classes

- [ResourceSearchResponse](../../AuthZen/Responses/ResourceSearchResponse.md) (response)
- [ResourceSearchRequestInterface](../../AuthZen/Requests/ResourceSearchRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    string $store,
    SubjectInterface $subject,
    ActionInterface $action,
    ResourceFilterInterface $resource,
    object|null $context = null,
    string|null $pageToken = null,
    int|null $pageLimit = null,
    string|null $model = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L56)

#### Parameters

| Name         | Type                                                                         | Description                                                                                                             |
| ------------ | ---------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| `$store`     | `string`                                                                     | The store ID                                                                                                            |
| `$subject`   | [`SubjectInterface`](../../AuthZen/Models/SubjectInterface.md)               | The subject asking for access, for example `new Subject('user', 'anne')`                                                |
| `$action`    | [`ActionInterface`](../../AuthZen/Models/ActionInterface.md)                 | The action the subject may perform, for example `new Action('viewer')`                                                  |
| `$resource`  | [`ResourceFilterInterface`](../../AuthZen/Models/ResourceFilterInterface.md) | The type of resource to find, for example `new ResourceFilter('document')`                                              |
| `$context`   | `object` &#124; `null`                                                       | Values for conditions, for example `(object) ['ip' => '10.0.0.1']`; sent as `json_encode()` writes it, as for `check()` |
| `$pageToken` | `string` &#124; `null`                                                       | The next token of the previous page, or null for the first page                                                         |
| `$pageLimit` | `int` &#124; `null`                                                          | The most results the page may hold, from 1 to 1000, or null for the server's default                                    |
| `$model`     | `string` &#124; `null`                                                       | The authorization model ID, or null for the store's latest model                                                        |

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the store ID or the model ID (when given) is empty, the store ID is "." or "..", or the page limit is outside 1 to 1000
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getAction

```php
public function getAction(): OpenFGA\AuthZen\Models\ActionInterface
```

Get the action the subject may perform.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L85)

#### Returns

[`ActionInterface`](../../AuthZen/Models/ActionInterface.md) — The action, whose name is a relation in your model, for example `viewer`

### getContext

```php
public function getContext(): ?object
```

Get the values for conditions in your model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L96)

#### Returns

`object` &#124; `null` — The context, for example `(object) ['ip' => '10.0.0.1']`, or null when none is sent

### getModel

```php
public function getModel(): ?string
```

Get the authorization model the request is pinned to.

The model ID is sent as the `Openfga-Authorization-Model-Id` header.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L107)

#### Returns

`string` &#124; `null` — The authorization model ID, or null for the store's latest model

### getPageLimit

```php
public function getPageLimit(): ?int
```

Get the most results the page may hold.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L118)

#### Returns

`int` &#124; `null` — The page limit, or null for the server's default

### getPageToken

```php
public function getPageToken(): ?string
```

Get the token of the page to fetch.

Pass the next token of the previous page to fetch the page after it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L129)

#### Returns

`string` &#124; `null` — The page token, or null for the first page

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L142)

#### Parameters

| Name             | Type                                      | Description                                                                 |
| ---------------- | ----------------------------------------- | --------------------------------------------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface` | PSR-7 stream factory for creating request body streams from serialized data |

#### Returns

[`RequestContext`](../../Network/RequestContext.md) — The prepared request context containing HTTP method, URL, headers, and body ready for execution

#### Throws

- `JsonException` — If the body cannot be encoded as JSON
- `InvalidArgumentException` — If request parameters are invalid
- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If request validation fails or required parameters are missing

### getResource

```php
public function getResource(): OpenFGA\AuthZen\Models\ResourceFilterInterface
```

Get the type of resource to find.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L168)

#### Returns

[`ResourceFilterInterface`](../../AuthZen/Models/ResourceFilterInterface.md) — The resource filter, for example the type `document`

### getStore

```php
public function getStore(): string
```

Get the store to query.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L179)

#### Returns

`string` — The store ID

### getSubject

```php
public function getSubject(): OpenFGA\AuthZen\Models\SubjectInterface
```

Get the subject asking for access.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/ResourceSearchRequest.php#L190)

#### Returns

[`SubjectInterface`](../../AuthZen/Models/SubjectInterface.md) — The subject, for example `user` `anne`
