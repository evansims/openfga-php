# EventAwareTelemetryService

Event-aware telemetry service that emits domain events.

This service extends the base TelemetryService functionality by emitting domain events for operation lifecycle, enabling decoupled observability. What the telemetry provider or an operation event listener throws while an operation starts or ends is dropped, and the other steps still run, so every started operation records its end and dispatches its OperationCompletedEvent.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`recordAuthenticationEvent()`](#recordauthenticationevent)
  - [`recordFailure()`](#recordfailure)
  - [`recordHttpRequest()`](#recordhttprequest)
  - [`recordOperationMetrics()`](#recordoperationmetrics)
  - [`recordSuccess()`](#recordsuccess)
  - [`startOperation()`](#startoperation)

</details>

## Namespace

`OpenFGA\Services`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Services/EventAwareTelemetryService.php)

## Implements

- [`TelemetryServiceInterface`](TelemetryServiceInterface.md)

## Methods

### Constructor

```php
public function __construct(TelemetryInterface|null $telemetry, EventDispatcherInterface|null $eventDispatcher = null)
```

Create a new event-aware telemetry service instance.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/EventAwareTelemetryService.php#L31)

#### Parameters

| Name               | Type                                                                              | Description                                 |
| ------------------ | --------------------------------------------------------------------------------- | ------------------------------------------- |
| `$telemetry`       | [`TelemetryInterface`](../Observability/TelemetryInterface.md) &#124; `null`      | The underlying telemetry provider           |
| `$eventDispatcher` | [`EventDispatcherInterface`](../Events/EventDispatcherInterface.md) &#124; `null` | Optional event dispatcher for domain events |

### recordAuthenticationEvent

```php
public function recordAuthenticationEvent(
    string $event,
    bool $success,
    float $duration,
    array $attributes = [],
): void
```

Record an authentication event with duration and outcome.

Tracks authentication-related operations including token acquisition, renewal, and validation. Provides insights into authentication performance and failure patterns.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/EventAwareTelemetryService.php#L41)

#### Parameters

| Name          | Type                             | Description                      |
| ------------- | -------------------------------- | -------------------------------- |
| `$event`      | `string`                         | The authentication event type    |
| `$success`    | `bool`                           | Whether the event was successful |
| `$duration`   | `float`                          | Event duration in seconds        |
| `$attributes` | `array`&lt;`string`, `mixed`&gt; | Additional event context         |

#### Returns

`void`

### recordFailure

```php
public function recordFailure(
    OpenFGA\Services\TelemetryContext $context,
    Throwable $exception,
    mixed $result = null,
): void
```

Record a failed operation with error details.

Completes an operation context with failure information, including exception details and any additional error context. This provides structured error tracking for debugging and monitoring.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/EventAwareTelemetryService.php#L54)

#### Parameters

| Name         | Type               | Description                                 |
| ------------ | ------------------ | ------------------------------------------- |
| `$context`   | `TelemetryContext` | The operation context from startOperation() |
| `$exception` | `Throwable`        | The exception that caused the failure       |
| `$result`    | `mixed`            | Optional partial result data                |

#### Returns

`void`

### recordHttpRequest

```php
public function recordHttpRequest(
    Psr\Http\Message\RequestInterface $request,
    ?Psr\Http\Message\ResponseInterface $response = null,
    ?Throwable $exception = null,
    ?float $duration = null,
): void
```

Record an HTTP request/response pair with automatic span management.

Opens a span for a request that has already finished and closes it at once with its response or error. The span does not show how long the request took. To time a request, call startHttpRequest() on the telemetry provider before you send it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/EventAwareTelemetryService.php#L98)

#### Parameters

| Name         | Type                                               | Description                      |
| ------------ | -------------------------------------------------- | -------------------------------- |
| `$request`   | `Psr\Http\Message\RequestInterface`                | The HTTP request being tracked   |
| `$response`  | `Psr\Http\Message\ResponseInterface` &#124; `null` | The HTTP response received       |
| `$exception` | `Throwable` &#124; `null`                          | Optional exception that occurred |
| `$duration`  | `float` &#124; `null`                              | Not recorded                     |

#### Returns

`void`

### recordOperationMetrics

```php
public function recordOperationMetrics(
    string $operation,
    float $duration,
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    array $attributes = [],
): void
```

Record operational metrics for performance monitoring.

Tracks operation-level metrics including timing, throughput, and contextual information about stores and models. Used for performance analysis and capacity planning.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/EventAwareTelemetryService.php#L115)

#### Parameters

| Name          | Type                                                                                                    | Description                   |
| ------------- | ------------------------------------------------------------------------------------------------------- | ----------------------------- |
| `$operation`  | `string`                                                                                                | The operation name            |
| `$duration`   | `float`                                                                                                 | Operation duration in seconds |
| `$store`      | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store context             |
| `$model`      | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | Optional model context        |
| `$attributes` | `array`&lt;`string`, `mixed`&gt;                                                                        | Additional metrics context    |

#### Returns

`void`

### recordSuccess

```php
public function recordSuccess(OpenFGA\Services\TelemetryContext $context, mixed $result = null): void
```

Record a successful operation with results.

Completes an operation context with success information and any relevant result data. This tracks successful operation patterns and performance characteristics.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/EventAwareTelemetryService.php#L129)

#### Parameters

| Name       | Type               | Description                                 |
| ---------- | ------------------ | ------------------------------------------- |
| `$context` | `TelemetryContext` | The operation context from startOperation() |
| `$result`  | `mixed`            | The operation result data                   |

#### Returns

`void`

### startOperation

```php
public function startOperation(
    string $operation,
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    array $attributes = [],
): OpenFGA\Services\TelemetryContext
```

Start tracking a business operation.

Creates a new telemetry context for tracking a complete business operation including timing, success/failure status, and contextual information. Returns a context object that should be passed to recordSuccess/recordFailure.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Services/EventAwareTelemetryService.php#L166)

#### Parameters

| Name          | Type                                                                                                    | Description                  |
| ------------- | ------------------------------------------------------------------------------------------------------- | ---------------------------- |
| `$operation`  | `string`                                                                                                | The operation name           |
| `$store`      | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store context            |
| `$model`      | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | Optional model context       |
| `$attributes` | `array`&lt;`string`, `mixed`&gt;                                                                        | Additional operation context |

#### Returns

`TelemetryContext` — Context for completing the operation tracking
