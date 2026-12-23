# SubjectSearchRequestInterface

Finds the subjects that may perform an action on a resource, the AuthZEN way.

This is AuthZEN's Subject Search API: give a resource, an action and the type of subject to find, such as every `user` who is a `viewer` of `document` `roadmap`. Results come a page at a time.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php)

## Implements

- [`RequestInterface`](../../Requests/RequestInterface.md)

## Related Classes

- [SubjectSearchResponseInterface](../../AuthZen/Responses/SubjectSearchResponseInterface.md) (response)
- [SubjectSearchRequest](../../AuthZen/Requests/SubjectSearchRequest.md) (implementation)

## Methods

### getAction

```php
public function getAction(): ActionInterface
```

Get the action the subjects may perform.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php#L30)

#### Returns

[`ActionInterface`](../../AuthZen/Models/ActionInterface.md) — The action, whose name is a relation in your model, for example `viewer`

### getContext

```php
public function getContext(): object|null
```

Get the values for conditions in your model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php#L39)

#### Returns

`object` &#124; `null` — The context, for example `(object) ['ip' => '10.0.0.1']`, or null when none is sent

### getModel

```php
public function getModel(): string|null
```

Get the authorization model the request is pinned to.

The model ID is sent as the `Openfga-Authorization-Model-Id` header.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php#L50)

#### Returns

`string` &#124; `null` — The authorization model ID, or null for the store's latest model

### getPageLimit

```php
public function getPageLimit(): int|null
```

Get the most results the page may hold.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php#L59)

#### Returns

`int` &#124; `null` — The page limit, or null for the server's default

### getPageToken

```php
public function getPageToken(): string|null
```

Get the token of the page to fetch.

Pass the next token of the previous page to fetch the page after it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php#L70)

#### Returns

`string` &#124; `null` — The page token, or null for the first page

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

### getResource

```php
public function getResource(): ResourceInterface
```

Get the resource the subjects may act on.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php#L79)

#### Returns

[`ResourceInterface`](../../AuthZen/Models/ResourceInterface.md) — The resource, for example `document` `roadmap`

### getStore

```php
public function getStore(): string
```

Get the store to query.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php#L88)

#### Returns

`string` — The store ID

### getSubject

```php
public function getSubject(): SubjectFilterInterface
```

Get the type of subject to find.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/SubjectSearchRequestInterface.php#L97)

#### Returns

[`SubjectFilterInterface`](../../AuthZen/Models/SubjectFilterInterface.md) — The subject filter, for example the type `user`
