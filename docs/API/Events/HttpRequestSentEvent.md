# HttpRequestSentEvent

Event fired when an HTTP request is sent to the OpenFGA API.

This event contains the outgoing request details for telemetry and debugging. It never carries credentials: both the request and the payload show the values of the Authorization, Proxy-Authorization and Cookie headers as '[redacted]'.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getEventId()`](#geteventid)
  - [`getEventType()`](#geteventtype)
  - [`getModelId()`](#getmodelid)
  - [`getOccurredAt()`](#getoccurredat)
  - [`getOperation()`](#getoperation)
  - [`getPayload()`](#getpayload)
  - [`getRequest()`](#getrequest)
  - [`getStoreId()`](#getstoreid)
  - [`isPropagationStopped()`](#ispropagationstopped)
  - [`stopPropagation()`](#stoppropagation)

</details>

## Namespace

`OpenFGA\Events`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Events/HttpRequestSentEvent.php)

## Implements

- [`EventInterface`](EventInterface.md)

## Methods

### Constructor

```php
public function __construct(
    RequestInterface $request,
    string $operation,
    string|null $storeId = null,
    string|null $modelId = null,
)
```

Create a new HTTP request sent event.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/HttpRequestSentEvent.php#L35)

#### Parameters

| Name         | Type                                | Description                                                  |
| ------------ | ----------------------------------- | ------------------------------------------------------------ |
| `$request`   | `Psr\Http\Message\RequestInterface` | The HTTP request being sent; the event keeps a redacted copy |
| `$operation` | `string`                            | The OpenFGA operation name (for example, 'check', 'write')   |
| `$storeId`   | `string` &#124; `null`              | The store ID for the operation                               |
| `$modelId`   | `string` &#124; `null`              | The model ID for the operation                               |

#### Throws

- `InvalidArgumentException` — If the PSR-7 implementation rejects a redacted header

### getEventId

```php
public function getEventId(): string
```

Get the unique identifier for this event.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/AbstractEvent.php#L40)

#### Returns

`string` — A unique identifier for the event instance

### getEventType

```php
public function getEventType(): string
```

Get the name/type of this event.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/AbstractEvent.php#L49)

#### Returns

`string` — The event type identifier

### getModelId

```php
public function getModelId(): string|null
```

Get the model ID for the operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/HttpRequestSentEvent.php#L59)

#### Returns

`string` &#124; `null` — The model ID or null if not applicable

### getOccurredAt

```php
public function getOccurredAt(): DateTimeImmutable
```

Get when this event occurred.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/AbstractEvent.php#L58)

#### Returns

`DateTimeImmutable` — The timestamp when the event was created

### getOperation

```php
public function getOperation(): string
```

Get the OpenFGA operation name.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/HttpRequestSentEvent.php#L69)

#### Returns

`string` — The operation name (for example, 'check', 'write', 'read')

### getPayload

```php
public function getPayload(): array
```

Get the event payload data.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/AbstractEvent.php#L67)

#### Returns

`array`&lt;`string`, `mixed`&gt; — The event data

### getRequest

```php
public function getRequest(): RequestInterface
```

Get the HTTP request being sent.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/HttpRequestSentEvent.php#L79)

#### Returns

`Psr\Http\Message\RequestInterface` — The PSR-7 request, with '[redacted]' in place of credential header values

### getStoreId

```php
public function getStoreId(): string|null
```

Get the store ID for the operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/HttpRequestSentEvent.php#L89)

#### Returns

`string` &#124; `null` — The store ID or null if not applicable

### isPropagationStopped

```php
public function isPropagationStopped(): bool
```

Check if event propagation should be stopped.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/AbstractEvent.php#L76)

#### Returns

`bool` — True if propagation should be stopped

### stopPropagation

```php
public function stopPropagation(): void
```

Stop event propagation to remaining listeners.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/AbstractEvent.php#L85)

#### Returns

`void`
