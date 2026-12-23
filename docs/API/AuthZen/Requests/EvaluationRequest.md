# EvaluationRequest

Request for an AuthZEN access evaluation: may this subject perform this action on this resource? The request is sent to `POST /stores/{store_id}/access/v1/evaluation`. A model ID, when given, is sent as the `Openfga-Authorization-Model-Id` header.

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
  - [`getRequest()`](#getrequest)
  - [`getResource()`](#getresource)
  - [`getStore()`](#getstore)
  - [`getSubject()`](#getsubject)

</details>

## Namespace

`OpenFGA\AuthZen\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationRequest.php)

## Implements

- [`EvaluationRequestInterface`](EvaluationRequestInterface.md)
- [`RequestInterface`](../../Requests/RequestInterface.md)

## Related Classes

- [EvaluationResponse](../../AuthZen/Responses/EvaluationResponse.md) (response)
- [EvaluationRequestInterface](../../AuthZen/Requests/EvaluationRequestInterface.md) (interface)

## Methods

### getAction

```php
public function getAction(): OpenFGA\AuthZen\Models\ActionInterface
```

Get the action the subject wants to perform.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationRequest.php#L75)

#### Returns

[`ActionInterface`](../../AuthZen/Models/ActionInterface.md) — The action, whose name is a relation in your model, for example `viewer`

### getContext

```php
public function getContext(): ?object
```

Get the values for conditions in your model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationRequest.php#L86)

#### Returns

`object` &#124; `null` — The context, for example `(object) ['ip' => '10.0.0.1']`, or null when none is sent

### getModel

```php
public function getModel(): ?string
```

Get the authorization model the evaluation is pinned to. The model ID is sent as the `Openfga-Authorization-Model-Id` header.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationRequest.php#L97)

#### Returns

`string` &#124; `null` — The authorization model ID, or null for the store's latest model

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution. Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation. The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationRequest.php#L110)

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

Get the resource the subject wants to act on.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationRequest.php#L136)

#### Returns

[`ResourceInterface`](../../AuthZen/Models/ResourceInterface.md) — The resource, for example `document` `roadmap`

### getStore

```php
public function getStore(): string
```

Get the store to evaluate in.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationRequest.php#L147)

#### Returns

`string` — The store ID

### getSubject

```php
public function getSubject(): OpenFGA\AuthZen\Models\SubjectInterface
```

Get the subject asking for access.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationRequest.php#L158)

#### Returns

[`SubjectInterface`](../../AuthZen/Models/SubjectInterface.md) — The subject, for example `user` `anne`
