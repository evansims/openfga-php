# EvaluationsRequest

Request for a batch of AuthZEN access evaluations that share defaults.

The request is sent to `POST /stores/{store_id}/access/v1/evaluations`. The defaults are sent once, each evaluation with only what it sets, and the semantic, when given, as `options.evaluations_semantic`. A model ID, when given, is sent as the `Openfga-Authorization-Model-Id` header.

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

[View source code](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php)

## Implements

- [`EvaluationsRequestInterface`](EvaluationsRequestInterface.md)
- [`RequestInterface`](../../Requests/RequestInterface.md)

## Related Classes

- [EvaluationsResponse](../../AuthZen/Responses/EvaluationsResponse.md) (response)
- [EvaluationsRequestInterface](../../AuthZen/Requests/EvaluationsRequestInterface.md) (interface)

## Methods

### Constructor

```php
public function __construct(
    string $store,
    EvaluationItemsInterface $evaluations,
    SubjectInterface|null $subject = null,
    ActionInterface|null $action = null,
    ResourceInterface|null $resource = null,
    object|null $context = null,
    EvaluationsSemantic|null $semantic = null,
    string|null $model = null,
)
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L58)

#### Parameters

| Name           | Type                                                                                       | Description                                                                                                                       |
| -------------- | ------------------------------------------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------------------------- |
| `$store`       | `string`                                                                                   | The store ID                                                                                                                      |
| `$evaluations` | [`EvaluationItemsInterface`](../../AuthZen/Models/Collections/EvaluationItemsInterface.md) | The evaluations, each setting only what differs from the defaults, for example `new EvaluationItem(action: new Action('editor'))` |
| `$subject`     | [`SubjectInterface`](../../AuthZen/Models/SubjectInterface.md) &#124; `null`               | The subject every evaluation uses unless it sets its own                                                                          |
| `$action`      | [`ActionInterface`](../../AuthZen/Models/ActionInterface.md) &#124; `null`                 | The action every evaluation uses unless it sets its own                                                                           |
| `$resource`    | [`ResourceInterface`](../../AuthZen/Models/ResourceInterface.md) &#124; `null`             | The resource every evaluation uses unless it sets its own                                                                         |
| `$context`     | `object` &#124; `null`                                                                     | Values for conditions every evaluation uses unless it sets its own; sent as `json_encode()` writes it, as for `check()`           |
| `$semantic`    | [`EvaluationsSemantic`](../../AuthZen/Models/Enums/EvaluationsSemantic.md) &#124; `null`   | How the server proceeds after each decision, or null for its default of running every evaluation                                  |
| `$model`       | `string` &#124; `null`                                                                     | The authorization model ID, or null for the store's latest model                                                                  |

#### Throws

- [`ClientThrowable`](../../Exceptions/ClientThrowable.md) — If the store ID or the model ID (when given) is empty, or the store ID is "." or ".."
- `InvalidArgumentException` — If message translation parameters are invalid
- `ReflectionException` — If exception location capture fails

### getAction

```php
public function getAction(): ?OpenFGA\AuthZen\Models\ActionInterface
```

Get the action every evaluation uses unless it sets its own.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L85)

#### Returns

[`ActionInterface`](../../AuthZen/Models/ActionInterface.md) &#124; `null` — The default action, or null when there is none

### getContext

```php
public function getContext(): ?object
```

Get the values for conditions in your model.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L96)

#### Returns

`object` &#124; `null` — The context, for example `(object) ['ip' => '10.0.0.1']`, or null when none is sent

### getEvaluations

```php
public function getEvaluations(): OpenFGA\AuthZen\Models\Collections\EvaluationItemsInterface
```

Get the evaluations to run.

Each evaluation sets only what differs from the request, and the results come back in the same order.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L107)

#### Returns

[`EvaluationItemsInterface`](../../AuthZen/Models/Collections/EvaluationItemsInterface.md) — The evaluations

### getModel

```php
public function getModel(): ?string
```

Get the authorization model the request is pinned to.

The model ID is sent as the `Openfga-Authorization-Model-Id` header.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L118)

#### Returns

`string` &#124; `null` — The authorization model ID, or null for the store's latest model

### getRequest

```php
public function getRequest(Psr\Http\Message\StreamFactoryInterface $streamFactory): OpenFGA\Network\RequestContext
```

Build a request context for HTTP execution.

Transforms the request object into a standardized HTTP request context that can be executed by the OpenFGA HTTP client. This method handles all aspects of request preparation including parameter serialization, URL construction, header configuration, and body stream creation.

The method validates that all required parameters are present and properly formatted, serializes complex objects to JSON, constructs the appropriate API endpoint URL, and creates the necessary HTTP message body streams.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L131)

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
public function getResource(): ?OpenFGA\AuthZen\Models\ResourceInterface
```

Get the resource every evaluation uses unless it sets its own.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L158)

#### Returns

[`ResourceInterface`](../../AuthZen/Models/ResourceInterface.md) &#124; `null` — The default resource, or null when there is none

### getSemantic

```php
public function getSemantic(): ?OpenFGA\AuthZen\Models\Enums\EvaluationsSemantic
```

Get how the server proceeds after each decision.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L169)

#### Returns

[`EvaluationsSemantic`](../../AuthZen/Models/Enums/EvaluationsSemantic.md) &#124; `null` — The semantic, or null for the server's default of running every evaluation

### getStore

```php
public function getStore(): string
```

Get the store to query.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L180)

#### Returns

`string` — The store ID

### getSubject

```php
public function getSubject(): ?OpenFGA\AuthZen\Models\SubjectInterface
```

Get the subject every evaluation uses unless it sets its own.

[View source](https://github.com/evansims/openfga-php/blob/main/src/AuthZen/Requests/EvaluationsRequest.php#L191)

#### Returns

[`SubjectInterface`](../../AuthZen/Models/SubjectInterface.md) &#124; `null` — The default subject, or null when there is none
