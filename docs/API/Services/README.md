# Services

[API Documentation](../README.md) > Services

Business logic services that orchestrate between repositories and external systems.

**Total Components:** 20

## Interfaces

| Name | Description |
|------|-------------|
| [`AssertionServiceInterface`](./AssertionServiceInterface.md) | Service interface for managing OpenFGA authorization model assertions. This service provides... |
| [`AuthenticationServiceInterface`](./AuthenticationServiceInterface.md) | Service interface for managing authentication in OpenFGA operations. This service abstracts... |
| [`AuthorizationServiceInterface`](./AuthorizationServiceInterface.md) | Service interface for authorization operations. This interface defines methods for all... |
| [`HttpServiceInterface`](./HttpServiceInterface.md) | Service for handling HTTP communication. This service abstracts HTTP operations from the Client... |
| [`ModelServiceInterface`](./ModelServiceInterface.md) | Service interface for managing OpenFGA authorization models. This service provides... |
| [`RenewingAuthenticationServiceInterface`](./RenewingAuthenticationServiceInterface.md) | Authentication service that can replace a token the API refused. A token can be revoked before it... |
| [`StoreServiceInterface`](./StoreServiceInterface.md) | Service interface for high-level store operations. This interface provides a business-focused... |
| [`TelemetryServiceInterface`](./TelemetryServiceInterface.md) | Service interface for managing telemetry and observability in OpenFGA operations. This service... |
| [`TupleFilterServiceInterface`](./TupleFilterServiceInterface.md) | Service for filtering and deduplicating tuple operations. Use it before sending a write request... |
| [`TupleServiceInterface`](./TupleServiceInterface.md) | Service interface for managing OpenFGA relationship tuples. This service provides... |

## Classes

| Name | Description |
|------|-------------|
| [`AssertionService`](./AssertionService.md) | Service implementation for managing OpenFGA authorization model assertions. Provides... |
| [`AuthenticationService`](./AuthenticationService.md) | Service implementation for managing authentication in OpenFGA operations. This service... |
| [`AuthorizationService`](./AuthorizationService.md) | Service implementation for authorization operations. This service handles all... |
| [`EventAwareTelemetryService`](./EventAwareTelemetryService.md) | Event-aware telemetry service that emits domain events. This service extends the base... |
| [`HttpService`](./HttpService.md) | Default implementation of HttpServiceInterface. This implementation delegates to RequestManager... |
| [`ModelService`](./ModelService.md) | Service implementation for managing OpenFGA authorization models. Provides business-focused... |
| [`StoreService`](./StoreService.md) | Service implementation for high-level store operations. This service provides business-focused... |
| [`TelemetryService`](./TelemetryService.md) | Service implementation for managing telemetry and observability in OpenFGA operations. Provides a... |
| [`TupleFilterService`](./TupleFilterService.md) | Default implementation of TupleFilterServiceInterface. Deduplicates writes on the whole tuple... |
| [`TupleService`](./TupleService.md) | Service implementation for managing OpenFGA relationship tuples. Provides business-focused... |

---

[← Back to API Documentation](../README.md)
