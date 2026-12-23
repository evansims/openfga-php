# OpenTelemetryProvider

OpenTelemetry implementation for OpenFGA SDK observability.

This class provides comprehensive telemetry capabilities for the OpenFGA SDK using OpenTelemetry APIs. It creates structured traces for all operations, records performance metrics, and tracks reliability indicators such as retry attempts.

The implementation follows OpenTelemetry semantic conventions for HTTP clients and RPC operations, ensuring compatibility with standard observability tools and platforms. All telemetry is optional and gracefully degrades when OpenTelemetry is not configured.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Implements](#implements)
- [Methods](#methods)
  - [Constructor](#constructor)
  - [`endHttpRequest()`](#endhttprequest)
  - [`endOperation()`](#endoperation)
  - [`recordAuthenticationEvent()`](#recordauthenticationevent)
  - [`recordCircuitBreakerState()`](#recordcircuitbreakerstate)
  - [`recordOperationMetrics()`](#recordoperationmetrics)
  - [`recordRetryAttempt()`](#recordretryattempt)
  - [`recordSpan()`](#recordspan)
  - [`startHttpRequest()`](#starthttprequest)
  - [`startOperation()`](#startoperation)

</details>

## Namespace

`OpenFGA\Observability`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php)

## Implements

- [`TelemetryInterface`](TelemetryInterface.md)

## Methods

### Constructor

```php
public function __construct(object $tracer, object $meter)
```

Create a new OpenTelemetry provider for OpenFGA SDK observability.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L99)

#### Parameters

| Name      | Type     | Description                                   |
| --------- | -------- | --------------------------------------------- |
| `$tracer` | `object` | The OpenTelemetry tracer for creating spans   |
| `$meter`  | `object` | The OpenTelemetry meter for recording metrics |

### endHttpRequest

```php
public function endHttpRequest(
    ?object $span,
    ?Psr\Http\Message\ResponseInterface $response = null,
    ?Throwable $exception = null,
): void
```

End tracing for an HTTP request.

Completes the HTTP request span, recording the response status and any errors that occurred. The span should include standard HTTP response attributes such as status code and response size.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L188)

#### Parameters

| Name         | Type                                               | Description                                         |
| ------------ | -------------------------------------------------- | --------------------------------------------------- |
| `$span`      | `object` &#124; `null`                             | The span identifier returned by startHttpRequest()  |
| `$response`  | `Psr\Http\Message\ResponseInterface` &#124; `null` | The HTTP response received, if any                  |
| `$exception` | `Throwable` &#124; `null`                          | Optional exception that occurred during the request |

#### Returns

`void`

### endOperation

```php
public function endOperation(
    ?object $span,
    bool $success,
    ?Throwable $exception = null,
    array $attributes = [],
): void
```

End tracing for an OpenFGA API operation.

Completes the trace span started with startOperation(), recording the operation outcome and any relevant metrics. If an exception occurred during the operation, it should be recorded in the span.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L262)

#### Parameters

| Name          | Type                             | Description                                           |
| ------------- | -------------------------------- | ----------------------------------------------------- |
| `$span`       | `object` &#124; `null`           | The span identifier returned by startOperation()      |
| `$success`    | `bool`                           | Whether the operation completed successfully          |
| `$exception`  | `Throwable` &#124; `null`        | Optional exception that occurred during the operation |
| `$attributes` | `array`&lt;`string`, `mixed`&gt; | Additional attributes to record                       |

#### Returns

`void`

### recordAuthenticationEvent

```php
public function recordAuthenticationEvent(
    string $event,
    bool $success,
    float $duration,
    array $attributes = [],
): void
```

Record authentication events.

Records metrics and traces related to authentication flows, including token acquisition, refresh operations, and authentication failures. This helps monitor authentication performance and troubleshoot auth issues.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L283)

#### Parameters

| Name          | Type                             | Description                                                                      |
| ------------- | -------------------------------- | -------------------------------------------------------------------------------- |
| `$event`      | `string`                         | The authentication event type ('token_request', 'token_refresh', 'auth_failure') |
| `$success`    | `bool`                           | Whether the authentication event was successful                                  |
| `$duration`   | `float`                          | The duration of the authentication operation in seconds                          |
| `$attributes` | `array`&lt;`string`, `mixed`&gt; | Additional event attributes                                                      |

#### Returns

`void`

### recordCircuitBreakerState

```php
public function recordCircuitBreakerState(
    string $endpoint,
    string $state,
    int $failures,
    float $failureRate,
): void
```

Record circuit breaker state changes.

Records metrics about circuit breaker state transitions and failure rates. This helps monitor the health of individual API endpoints and the SDK's resilience mechanisms.

The client has no circuit breaker and never calls this, so `openfga.circuit_breaker.state_changes.total` is emitted only when your own code calls it.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L325)

#### Parameters

| Name           | Type     | Description                                                   |
| -------------- | -------- | ------------------------------------------------------------- |
| `$endpoint`    | `string` | The API endpoint this circuit breaker protects                |
| `$state`       | `string` | The new circuit breaker state ('open', 'closed', 'half_open') |
| `$failures`    | `int`    | The current failure count                                     |
| `$failureRate` | `float`  | The current failure rate (0.0 to 1.0)                         |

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

Record performance metrics for OpenFGA operations.

Records timing and throughput metrics for OpenFGA API operations, allowing monitoring of operation latency and identifying performance bottlenecks or degradations.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L366)

#### Parameters

| Name          | Type                                                                                                    | Description                       |
| ------------- | ------------------------------------------------------------------------------------------------------- | --------------------------------- |
| `$operation`  | `string`                                                                                                | The OpenFGA operation name        |
| `$duration`   | `float`                                                                                                 | The operation duration in seconds |
| `$store`      | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store being operated on       |
| `$model`      | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model used      |
| `$attributes` | `array`&lt;`string`, `mixed`&gt;                                                                        | Additional metric attributes      |

#### Returns

`void`

### recordRetryAttempt

```php
public function recordRetryAttempt(
    string $endpoint,
    int $attempt,
    int $delayMs,
    string $outcome,
    ?Throwable $exception = null,
): void
```

Record retry attempt metrics.

Records metrics about retry attempts, including the retry count, delay, and eventual outcome. This helps track the reliability and performance of API requests under various network conditions.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L397)

#### Parameters

| Name         | Type                      | Description                                                 |
| ------------ | ------------------------- | ----------------------------------------------------------- |
| `$endpoint`  | `string`                  | The API endpoint being retried                              |
| `$attempt`   | `int`                     | The current attempt number (1-based)                        |
| `$delayMs`   | `int`                     | The delay before this attempt in milliseconds               |
| `$outcome`   | `string`                  | The outcome of this attempt ('success', 'failure', 'retry') |
| `$exception` | `Throwable` &#124; `null` | Optional exception from this attempt                        |

#### Returns

`void`

### recordSpan

```php
public function recordSpan(string $name, array $attributes = []): void
```

Record a telemetry span with attributes.

Records a complete telemetry span for events that don't require start/end semantics. This is useful for event-driven telemetry where the event represents a point in time rather than a duration.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L445)

#### Parameters

| Name          | Type                             | Description     |
| ------------- | -------------------------------- | --------------- |
| `$name`       | `string`                         | The span name   |
| `$attributes` | `array`&lt;`string`, `mixed`&gt; | Span attributes |

#### Returns

`void`

### startHttpRequest

```php
public function startHttpRequest(Psr\Http\Message\RequestInterface $request): object
```

Start tracing an HTTP request.

Creates a new trace span for an outgoing HTTP request to the OpenFGA API. The span should follow OpenTelemetry semantic conventions for HTTP client operations, including standard HTTP attributes.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L469)

#### Parameters

| Name       | Type                                | Description                 |
| ---------- | ----------------------------------- | --------------------------- |
| `$request` | `Psr\Http\Message\RequestInterface` | The HTTP request being sent |

#### Returns

`object` — A span identifier or context that can be passed to endHttpRequest()

#### Throws

- `InvalidArgumentException` — If the PSR-7 implementation rejects an emptied URI part

### startOperation

```php
public function startOperation(
    string $operation,
    OpenFGA\Models\StoreInterface|string $store,
    OpenFGA\Models\AuthorizationModelInterface|string|null $model = null,
    array $attributes = [],
): object
```

Start tracing an OpenFGA API operation.

Creates a new trace span for a high-level OpenFGA operation such as check, expand, or write operations. The span should include relevant attributes such as store ID, authorization model ID, and operation-specific metadata.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/OpenTelemetryProvider.php#L507)

#### Parameters

| Name          | Type                                                                                                    | Description                                                                |
| ------------- | ------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| `$operation`  | `string`                                                                                                | The OpenFGA operation name (for example 'check', 'expand', 'write_tuples') |
| `$store`      | [`StoreInterface`](../Models/StoreInterface.md) &#124; `string`                                         | The store being operated on                                                |
| `$model`      | [`AuthorizationModelInterface`](../Models/AuthorizationModelInterface.md) &#124; `string` &#124; `null` | The authorization model being used                                         |
| `$attributes` | `array`&lt;`string`, `mixed`&gt;                                                                        | Additional span attributes                                                 |

#### Returns

`object` — A span identifier or context that can be passed to endOperation()
