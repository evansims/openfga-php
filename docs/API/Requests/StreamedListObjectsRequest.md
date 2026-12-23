# StreamedListObjectsRequest

Request for streaming objects that a user has a specific relationship with.

This request finds all objects of a given type where the specified user has the requested relationship, returning results as a stream for efficient processing of large datasets. It's useful for building resource lists, dashboards, or any interface that shows what a user can access when dealing with thousands of objects.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getConsistency()`](#getconsistency)
  - [`getContext()`](#getcontext)
  - [`getContextualTuples()`](#getcontextualtuples)
  - [`getModel()`](#getmodel)
  - [`getRelation()`](#getrelation)
  - [`getRequest()`](#getrequest)
  - [`getStore()`](#getstore)
  - [`getType()`](#gettype)
  - [`getUser()`](#getuser)

</details>

## Namespace

`OpenFGA\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php)

## Implements

- [`StreamedListObjectsRequestInterface`](StreamedListObjectsRequestInterface.md)
- [`RequestInterface`](RequestInterface.md)

## Related Classes

- [StreamedListObjectsResponse](../Responses/StreamedListObjectsResponse.md) (response)
- [StreamedListObjectsRequestInterface](../Requests/StreamedListObjectsRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    string $store,
    string $type,
    string $relation,
    string $user,
    ?string $model = null,
    ?object $context = null,
    ?OpenFGA\Models\Collections\TupleKeysInterface $contextualTuples = null,
    ?OpenFGA\Models\Enums\Consistency $consistency = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L52)

#### Parameters

| Name                | Type                                                                              | Description                        |
| ------------------- | --------------------------------------------------------------------------------- | ---------------------------------- |
| `$store`            | `string`                                                                          | The store ID                       |
| `$type`             | `string`                                                                          | The object type                    |
| `$relation`         | `string`                                                                          | The relation                       |
| `$user`             | `string`                                                                          | The user                           |
| `$model`            | `string` &#124; `null`                                                            | Authorization model ID (optional)  |
| `$context`          | `object` &#124; `null`                                                            | Context object (optional)          |
| `$contextualTuples` | [`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` | Contextual tuples (optional)       |
| `$consistency`      | [`Consistency`](../Models/Enums/Consistency.md) &#124; `null`                     | Consistency requirement (optional) |

#### Throws

- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If the store ID, type, relation, user, or model ID (when provided) is empty, or the store ID is "." or ".."
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getConsistency

```php
public function getConsistency(): ?OpenFGA\Models\Enums\Consistency
```

Get the consistency requirement for this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L89)

#### Returns

[`Consistency`](../Models/Enums/Consistency.md) &#124; `null` — The consistency requirement, or null if not specified

### getContext

```php
public function getContext(): ?object
```

Get the context object for this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L98)

#### Returns

`object` &#124; `null` — The context object, or null if not specified

### getContextualTuples

```php
public function getContextualTuples(): ?OpenFGA\Models\Collections\TupleKeysInterface
```

Get the contextual tuples for this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L107)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — The contextual tuples collection, or null if not specified

### getModel

```php
public function getModel(): ?string
```

Get the authorization model ID for this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L116)

#### Returns

`string` &#124; `null` — The authorization model ID, or null for the store's latest model

### getRelation

```php
public function getRelation(): string
```

Get the relation name for this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L125)

#### Returns

`string` — The relation name to check

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L136)

#### Parameters

| Name             | Type                                      | Description                                                                 |
| ---------------- | ----------------------------------------- | --------------------------------------------------------------------------- |
| `$streamFactory` | `Psr\Http\Message\StreamFactoryInterface` | PSR-7 stream factory for creating request body streams from serialized data |

#### Returns

[`RequestContext`](../Network/RequestContext.md) — The prepared request context containing HTTP method, URL, headers, and body ready for execution

#### Throws

- `JsonException` — If request serialization fails
- `InvalidArgumentException` — If request parameters are invalid
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If request validation fails or required parameters are missing

### getStore

```php
public function getStore(): string
```

Get the store ID for this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L164)

#### Returns

`string` — The store ID

### getType

```php
public function getType(): string
```

Get the object type for this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L173)

#### Returns

`string` — The object type to list

### getUser

```php
public function getUser(): string
```

Get the user identifier for this request.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/StreamedListObjectsRequest.php#L182)

#### Returns

`string` — The user identifier
