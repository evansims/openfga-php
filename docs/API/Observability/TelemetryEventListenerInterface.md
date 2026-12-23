# TelemetryEventListenerInterface

Interface for event listeners that forward domain events to telemetry providers.

This interface defines the contract for handling telemetry-related events throughout the OpenFGA client lifecycle, enabling observability without tightly coupling business logic to telemetry concerns.

<details>
<summary><strong>Table of Contents</strong></summary>

- [Namespace](#namespace)
- [Source](#source)
- [Related Classes](#related-classes)
- [Methods](#methods)
  - [`onHttpRequestSent()`](#onhttprequestsent)
  - [`onHttpResponseReceived()`](#onhttpresponsereceived)
  - [`onOperationCompleted()`](#onoperationcompleted)
  - [`onOperationStarted()`](#onoperationstarted)

</details>

## Namespace

`OpenFGA\Observability`

## Source

[View source code](https://github.com/evansims/openfga-php/blob/main/src/Observability/TelemetryEventListenerInterface.php)

## Related Classes

- [TelemetryEventListener](../Observability/TelemetryEventListener.md) (implementation)

## Methods

### onHttpRequestSent

```php
public function onHttpRequestSent(HttpRequestSentEvent $event): void
```

Handle HTTP request sent events.

Records telemetry data when an HTTP request is sent, including request method, URL, body size, and OpenFGA-specific context like operation, store ID, and model ID.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/TelemetryEventListenerInterface.php#L27)

#### Parameters

| Name     | Type                                                        | Description                 |
| -------- | ----------------------------------------------------------- | --------------------------- |
| `$event` | [`HttpRequestSentEvent`](../Events/HttpRequestSentEvent.md) | The HTTP request sent event |

#### Returns

`void`

### onHttpResponseReceived

```php
public function onHttpResponseReceived(HttpResponseReceivedEvent $event): void
```

Handle HTTP response received events.

Records telemetry data when an HTTP response is received, including response status, body size, and any exception information if the request failed.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/TelemetryEventListenerInterface.php#L38)

#### Parameters

| Name     | Type                                                                  | Description                      |
| -------- | --------------------------------------------------------------------- | -------------------------------- |
| `$event` | [`HttpResponseReceivedEvent`](../Events/HttpResponseReceivedEvent.md) | The HTTP response received event |

#### Returns

`void`

### onOperationCompleted

```php
public function onOperationCompleted(OperationCompletedEvent $event): void
```

Handle operation completed events.

The `openfga.{operation}` span that TelemetryInterface::startOperation() starts, and TelemetryInterface::endOperation() ends, covers the operation, so the SDK's listener records no span for this event. Your own listener may use it, for example to log the operation's outcome.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/TelemetryEventListenerInterface.php#L50)

#### Parameters

| Name     | Type                                                              | Description                   |
| -------- | ----------------------------------------------------------------- | ----------------------------- |
| `$event` | [`OperationCompletedEvent`](../Events/OperationCompletedEvent.md) | The operation completed event |

#### Returns

`void`

### onOperationStarted

```php
public function onOperationStarted(OperationStartedEvent $event): void
```

Handle operation started events.

The `openfga.{operation}` span that TelemetryInterface::startOperation() starts covers the operation, so the SDK's listener records no span for this event. Your own listener may use it, for example to log that the operation began.

[View source](https://github.com/evansims/openfga-php/blob/main/src/Observability/TelemetryEventListenerInterface.php#L62)

#### Parameters

| Name     | Type                                                          | Description                 |
| -------- | ------------------------------------------------------------- | --------------------------- |
| `$event` | [`OperationStartedEvent`](../Events/OperationStartedEvent.md) | The operation started event |

#### Returns

`void`
