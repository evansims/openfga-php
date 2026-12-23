# Services

[API Documentation](../README.md) > Services

Business logic services that orchestrate between repositories and external systems.

**Total Components:** 20

## Interfaces

| Name | Description |
|------|-------------|
| [`AssertionServiceInterface`](./AssertionServiceInterface.md) | Service interface for managing OpenFGA authorization model assertions. |
| [`AuthenticationServiceInterface`](./AuthenticationServiceInterface.md) | Service interface for managing authentication in OpenFGA operations. |
| [`AuthorizationServiceInterface`](./AuthorizationServiceInterface.md) | Service interface for authorization operations. |
| [`HttpServiceInterface`](./HttpServiceInterface.md) | Service for handling HTTP communication. |
| [`ModelServiceInterface`](./ModelServiceInterface.md) | Service interface for managing OpenFGA authorization models. |
| [`RenewingAuthenticationServiceInterface`](./RenewingAuthenticationServiceInterface.md) | Authentication service that can replace a token the API refused. |
| [`StoreServiceInterface`](./StoreServiceInterface.md) | Service interface for high-level store operations. |
| [`TelemetryServiceInterface`](./TelemetryServiceInterface.md) | Service interface for managing telemetry and observability in OpenFGA operations. |
| [`TupleFilterServiceInterface`](./TupleFilterServiceInterface.md) | Service for filtering and deduplicating tuple operations. |
| [`TupleServiceInterface`](./TupleServiceInterface.md) | Service interface for managing OpenFGA relationship tuples. |

## Classes

| Name | Description |
|------|-------------|
| [`AssertionService`](./AssertionService.md) | Service implementation for managing OpenFGA authorization model assertions. |
| [`AuthenticationService`](./AuthenticationService.md) | Service implementation for managing authentication in OpenFGA operations. |
| [`AuthorizationService`](./AuthorizationService.md) | Service implementation for authorization operations. |
| [`EventAwareTelemetryService`](./EventAwareTelemetryService.md) | Event-aware telemetry service that emits domain events. |
| [`HttpService`](./HttpService.md) | Default implementation of HttpServiceInterface. |
| [`ModelService`](./ModelService.md) | Service implementation for managing OpenFGA authorization models. |
| [`StoreService`](./StoreService.md) | Service implementation for high-level store operations. |
| [`TelemetryService`](./TelemetryService.md) | Service implementation for managing telemetry and observability in OpenFGA operations. |
| [`TupleFilterService`](./TupleFilterService.md) | Default implementation of TupleFilterServiceInterface. |
| [`TupleService`](./TupleService.md) | Service implementation for managing OpenFGA relationship tuples. |

---

[← Back to API Documentation](../README.md)
