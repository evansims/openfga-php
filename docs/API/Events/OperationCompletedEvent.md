# OperationCompletedEvent

Event fired when a high-level operation completes.

This event tracks the completion of business operations with success/failure information.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`getContext()`](#getcontext)
  - [`getEventId()`](#geteventid)
  - [`getEventType()`](#geteventtype)
  - [`getException()`](#getexception)
  - [`getModelId()`](#getmodelid)
  - [`getOccurredAt()`](#getoccurredat)
  - [`getOperation()`](#getoperation)
  - [`getPayload()`](#getpayload)
  - [`getResult()`](#getresult)
  - [`getStoreId()`](#getstoreid)
  - [`isPropagationStopped()`](#ispropagationstopped)
  - [`isSuccessful()`](#issuccessful)
  - [`stopPropagation()`](#stoppropagation)

</details>

## Namespace

`OpenFGA\Events`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php)

## Implements

- [`EventInterface`](EventInterface.md)

## Methods

### Constructor

```php
public function __construct(
    string $operation,
    bool $success,
    ?Throwable $exception = null,
    ?string $storeId = null,
    ?string $modelId = null,
    array<string, mixed> $context = [],
    mixed $result = null,
)
```

Create a new operation completed event.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php#L29)

#### Parameters

| Name         | Type                             | Description                                                                |
| ------------ | -------------------------------- | -------------------------------------------------------------------------- |
| `$operation` | `string`                         | The OpenFGA operation name (for example, 'check', 'write')                 |
| `$success`   | `bool`                           | Whether the operation succeeded                                            |
| `$exception` | `Throwable` &#124; `null`        | The error the operation failed with, or null when it succeeded             |
| `$storeId`   | `string` &#124; `null`           | The store ID for the operation, or null if not applicable                  |
| `$modelId`   | `string` &#124; `null`           | The model ID for the operation, or null if not applicable                  |
| `$context`   | `array`&lt;`string`, `mixed`&gt; | Attributes recorded with the operation, by name                            |
| `$result`    | `mixed`                          | The result of the operation, typically a response object, or null for none |

### getContext

```php
public function getContext(): array<string, mixed>
```

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php#L52)

#### Returns

`array`&lt;`string`, `mixed`&gt;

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

### getException

```php
public function getException(): Throwable|null
```

Get the exception if the operation failed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php#L62)

#### Returns

`Throwable` &#124; `null` — The exception or null if the operation succeeded

### getModelId

```php
public function getModelId(): string|null
```

Get the model ID for the operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php#L72)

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

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php#L82)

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

### getResult

```php
public function getResult(): mixed
```

Get the result of the operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php#L92)

#### Returns

`mixed` — The operation result (typically a Response object) or null if failed

### getStoreId

```php
public function getStoreId(): string|null
```

Get the store ID for the operation.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php#L102)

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

### isSuccessful

```php
public function isSuccessful(): bool
```

Check if the operation completed successfully.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/OperationCompletedEvent.php#L112)

#### Returns

`bool` — True if the operation succeeded, false otherwise

### stopPropagation

```php
public function stopPropagation(): void
```

Stop event propagation to remaining listeners.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Events/AbstractEvent.php#L85)

#### Returns

`void`
