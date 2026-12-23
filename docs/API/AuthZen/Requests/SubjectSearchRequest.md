# SubjectSearchRequest

Request for an AuthZEN subject search: which subjects of a type may perform this action on this resource?

The request is sent to `POST /stores/{store_id}/access/v1/search/subject`. A page token or limit, when given, is sent as `page`; a model ID, when given, as the `Openfga-Authorization-Model-Id` header. The SDK fetches one page per request: pass the next token of a page to fetch the page after it.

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php)

## Implements

- [`SubjectSearchRequestInterface`](SubjectSearchRequestInterface.md)
- [`RequestInterface`](../../Requests/RequestInterface.md)

## Related Classes

- [SubjectSearchResponse](../../AuthZen/Responses/SubjectSearchResponse.md) (response)
- [SubjectSearchRequestInterface](../../AuthZen/Requests/SubjectSearchRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    string $store,
    ResourceInterface $resource,
    ActionInterface $action,
    SubjectFilterInterface $subject,
    object|null $context = null,
    string|null $pageToken = null,
    int|null $pageLimit = null,
    string|null $model = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L55)

#### Parameters

| Name         | Type                                                                       | Description                                                                                                             |
| ------------ | -------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| `$store`     | `string`                                                                   | The store ID                                                                                                            |
| `$resource`  | [`ResourceInterface`](../../AuthZen/Models/ResourceInterface.md)           | The resource the subjects may act on, for example `new Resource('document', 'roadmap')`                                 |
| `$action`    | [`ActionInterface`](../../AuthZen/Models/ActionInterface.md)               | The action the subjects may perform, for example `new Action('viewer')`                                                 |
| `$subject`   | [`SubjectFilterInterface`](../../AuthZen/Models/SubjectFilterInterface.md) | The type of subject to find, for example `new SubjectFilter('user')`                                                    |
| `$context`   | `object` &#124; `null`                                                     | Values for conditions, for example `(object) ['ip' => '10.0.0.1']`; sent as `json_encode()` writes it, as for `check()` |
| `$pageToken` | `string` &#124; `null`                                                     | The next token of the previous page, or null for the first page                                                         |
| `$pageLimit` | `int` &#124; `null`                                                        | The most results the page may hold, from 1 to 1000, or null for the server's default                                    |
| `$model`     | `string` &#124; `null`                                                     | The authorization model ID, or null for the store's latest model                                                        |

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the store ID or the model ID (when given) is empty, the store ID is "." or "..", or the page limit is outside 1 to 1000
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getAction

```php
public function getAction(): OpenFGA\AuthZen\Models\ActionInterface
```

Get the action the subjects may perform.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L84)

#### Returns

[`ActionInterface`](../../AuthZen/Models/ActionInterface.md) — The action, whose name is a relation in your model, for example `viewer`

### getContext

```php
public function getContext(): ?object
```

Get the values for conditions in your model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L95)

#### Returns

`object` &#124; `null` — The context, for example `(object) ['ip' => '10.0.0.1']`, or null when none is sent

### getModel

```php
public function getModel(): ?string
```

Get the authorization model the request is pinned to.

The model ID is sent as the `Openfga-Authorization-Model-Id` header.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L106)

#### Returns

`string` &#124; `null` — The authorization model ID, or null for the store's latest model

### getPageLimit

```php
public function getPageLimit(): ?int
```

Get the most results the page may hold.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L117)

#### Returns

`int` &#124; `null` — The page limit, or null for the server's default

### getPageToken

```php
public function getPageToken(): ?string
```

Get the token of the page to fetch.

Pass the next token of the previous page to fetch the page after it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L128)

#### Returns

`string` &#124; `null` — The page token, or null for the first page

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L141)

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
public function getResource(): OpenFGA\AuthZen\Models\ResourceInterface
```

Get the resource the subjects may act on.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L167)

#### Returns

[`ResourceInterface`](../../AuthZen/Models/ResourceInterface.md) — The resource, for example `document` `roadmap`

### getStore

```php
public function getStore(): string
```

Get the store to query.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L178)

#### Returns

`string` — The store ID

### getSubject

```php
public function getSubject(): OpenFGA\AuthZen\Models\SubjectFilterInterface
```

Get the type of subject to find.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequest.php#L189)

#### Returns

[`SubjectFilterInterface`](../../AuthZen/Models/SubjectFilterInterface.md) — The subject filter, for example the type `user`
