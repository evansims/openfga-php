# Events

[API Documentation](../README.md) > Events

Event system for cross-cutting concerns like logging and metrics collection.

**Total Components:** 7

## Interfaces

| Name | Description |
|------|-------------|
| [`EventDispatcherInterface`](./EventDispatcherInterface.md) | Event dispatcher interface for handling domain events. |
| [`EventInterface`](./EventInterface.md) | Base interface for all domain events. |

## Classes

| Name | Description |
|------|-------------|
| [`EventDispatcher`](./EventDispatcher.md) | Simple event dispatcher implementation. |
| [`HttpRequestSentEvent`](./HttpRequestSentEvent.md) | Event fired when an HTTP request is sent to the OpenFGA API. |
| [`HttpResponseReceivedEvent`](./HttpResponseReceivedEvent.md) | Event fired when an HTTP response is received from the OpenFGA API. |
| [`OperationCompletedEvent`](./OperationCompletedEvent.md) | Event fired when a high-level operation completes. |
| [`OperationStartedEvent`](./OperationStartedEvent.md) | Event fired when a high-level operation starts. |

---

[← Back to API Documentation](../README.md)
