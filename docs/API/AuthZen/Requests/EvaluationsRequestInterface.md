# EvaluationsRequestInterface

Asks several AuthZEN access questions in one request.

This is AuthZEN's Access Evaluations API. Set the subject, action, resource and context the evaluations share once on the request, and give each evaluation only what differs, such as another action. The results come back in the order of the evaluations. Choose a semantic to let the server stop at the first denial or the first permit.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`getAction()`](#getaction)
  - [`getContext()`](#getcontext)
  - [`getEvaluations()`](#getevaluations)
  - [`getModel()`](#getmodel)
  - [`getRequest()`](#getrequest)
  - [`getResource()`](#getresource)
  - [`getSemantic()`](#getsemantic)
  - [`getStore()`](#getstore)
  - [`getSubject()`](#getsubject)

</details>

## Namespace

`OpenFGA\AuthZen\Requests`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php)

## Implements

- [`RequestInterface`](../../Requests/RequestInterface.md)

## Related Classes

- [EvaluationsResponseInterface](../../AuthZen/Responses/EvaluationsResponseInterface.md) (response)
- [EvaluationsRequest](../../AuthZen/Requests/EvaluationsRequest.md) (implementation)

## Methods

### getAction

```php
public function getAction(): ActionInterface|null
```

Get the action every evaluation uses unless it sets its own.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php#L34)

#### Returns

[`ActionInterface`](../../AuthZen/Models/ActionInterface.md) &#124; `null` — The default action, or null when there is none

### getContext

```php
public function getContext(): object|null
```

Get the values for conditions in your model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php#L43)

#### Returns

`object` &#124; `null` — The context, for example `(object) ['ip' => '10.0.0.1']`, or null when none is sent

### getEvaluations

```php
public function getEvaluations(): EvaluationItemsInterface
```

Get the evaluations to run.

Each evaluation sets only what differs from the request, and the results come back in the same order.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php#L54)

#### Returns

[`EvaluationItemsInterface`](../../AuthZen/Models/Collections/EvaluationItemsInterface.md) — The evaluations

### getModel

```php
public function getModel(): string|null
```

Get the authorization model the request is pinned to.

The model ID is sent as the `Openfga-Authorization-Model-Id` header.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php#L65)

#### Returns

`string` &#124; `null` — The authorization model ID, or null for the store's latest model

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
public function getResource(): ResourceInterface|null
```

Get the resource every evaluation uses unless it sets its own.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php#L74)

#### Returns

[`ResourceInterface`](../../AuthZen/Models/ResourceInterface.md) &#124; `null` — The default resource, or null when there is none

### getSemantic

```php
public function getSemantic(): EvaluationsSemantic|null
```

Get how the server proceeds after each decision.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php#L83)

#### Returns

[`EvaluationsSemantic`](../../AuthZen/Models/Enums/EvaluationsSemantic.md) &#124; `null` — The semantic, or null for the server's default of running every evaluation

### getStore

```php
public function getStore(): string
```

Get the store to query.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php#L92)

#### Returns

`string` — The store ID

### getSubject

```php
public function getSubject(): SubjectInterface|null
```

Get the subject every evaluation uses unless it sets its own.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequestInterface.php#L101)

#### Returns

[`SubjectInterface`](../../AuthZen/Models/SubjectInterface.md) &#124; `null` — The default subject, or null when there is none
