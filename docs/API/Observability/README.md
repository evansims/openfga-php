# Observability

[API Documentation](../README.md) > Observability

Telemetry providers and monitoring integrations for operational visibility.

**Total Components:** 5

## Interfaces

| Name | Description |
|------|-------------|
| [`TelemetryEventListenerInterface`](./TelemetryEventListenerInterface.md) | Interface for event listeners that forward domain events to telemetry providers. |
| [`TelemetryInterface`](./TelemetryInterface.md) | Interface for OpenTelemetry integration in the OpenFGA SDK. |

## Classes

| Name | Description |
|------|-------------|
| [`OpenTelemetryProvider`](./OpenTelemetryProvider.md) | OpenTelemetry implementation for OpenFGA SDK observability. |
| [`TelemetryEventListener`](./TelemetryEventListener.md) | Event listener that forwards domain events to the telemetry provider. |
| [`TelemetryFactory`](./TelemetryFactory.md) | Factory for creating telemetry providers with OpenTelemetry integration. |

---

[← Back to API Documentation](../README.md)
