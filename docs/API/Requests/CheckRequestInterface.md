# CheckRequestInterface

Interface for authorization check request specifications.

This interface defines the contract for creating authorization check requests that determine whether a user has a specific relationship with an object. It's the core interface for implementing permission verification in applications.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getAuthorizationModel()`](#getauthorizationmodel)
  - [`getConsistency()`](#getconsistency)
  - [`getContext()`](#getcontext)
  - [`getContextualTuples()`](#getcontextualtuples)
  - [`getRequest()`](#getrequest)
  - [`getStore()`](#getstore)
  - [`getTrace()`](#gettrace)
  - [`getTupleKey()`](#gettuplekey)

</details>

## Namespace

`OpenFGA\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Requests/CheckRequestInterface.php)

## Implements

- [`RequestInterface`](RequestInterface.md)

## Related Classes

- [CheckResponseInterface](../Responses/CheckResponseInterface.md) (response)
- [CheckRequest](../Requests/CheckRequest.md) (implementation)

## Methods

### getAuthorizationModel

```php
public function getAuthorizationModel(): string|null
```

Get the authorization model ID to use for the check.

This specifies which version of the authorization model should be used when evaluating the permission check. Using a specific model ID ensures consistent results; null lets the server use the store's latest model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/CheckRequestInterface.php#L31)

#### Returns

`string` &#124; `null` — The authorization model ID for permission evaluation, or null for the store's latest model

### getConsistency

```php
public function getConsistency(): Consistency|null
```

Get the consistency level for the check operation.

This determines the read consistency requirement for the check operation, allowing you to balance between read performance and data consistency based on your application's needs.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/CheckRequestInterface.php#L41)

#### Returns

[`Consistency`](../Models/Enums/Consistency.md) &#124; `null` — The consistency level, or null to use the default consistency setting

### getContext

```php
public function getContext(): object|null
```

Get additional context data for conditional evaluation.

This provides contextual information that can be used in conditional expressions within the authorization model, enabling dynamic permission evaluation based on runtime data.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/CheckRequestInterface.php#L51)

#### Returns

`object` &#124; `null` — The context object containing additional data for evaluation, or null if no context is provided

### getContextualTuples

```php
public function getContextualTuples(): TupleKeysInterface|null
```

Get additional tuples to consider during the check.

These contextual tuples are temporarily added to the authorization data during evaluation, allowing you to test permission scenarios with hypothetical or pending relationship changes.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/CheckRequestInterface.php#L61)

#### Returns

[`TupleKeysInterface`](../Models/Collections/TupleKeysInterface.md) &#124; `null` — Additional relationship tuples for evaluation, or null if none provided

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

[`RequestContext`](../Network/RequestContext.md) — The prepared request context containing HTTP method, URL, headers, and body ready for execution

#### Throws

- `InvalidArgumentException` — If request parameters are invalid
- `JsonException` — If request serialization fails
- [`ClientThrowable`](../Exceptions/ClientThrowable.md) — If request validation fails or required parameters are missing

### getStore

```php
public function getStore(): string
```

Get the store ID containing the authorization data.

This identifies which OpenFGA store contains the relationship tuples and configuration to use for the permission check.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/CheckRequestInterface.php#L71)

#### Returns

`string` — The store ID containing the authorization data

### getTrace

```php
public function getTrace(): bool|null
```

Get whether to include evaluation trace in the response.

When enabled, the response will include detailed information about how the permission decision was reached, which is useful for debugging authorization logic.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/CheckRequestInterface.php#L81)

#### Returns

`bool` &#124; `null` — Whether to include trace information, or null to use the default setting

### getTupleKey

```php
public function getTupleKey(): TupleKeyInterface
```

Get the relationship tuple to check for permission.

This defines the specific relationship (user, object, relation) to evaluate for authorization. For example, checking if "user:alice" has "can_view" permission on "document:readme." The tuple is sent by its user, relation and object; a condition on it is not sent, because the API does not take one. Pass the values a condition needs as the check's context.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Requests/CheckRequestInterface.php#L93)

#### Returns

[`TupleKeyInterface`](../Models/TupleKeyInterface.md) — The relationship tuple specifying what permission to check
