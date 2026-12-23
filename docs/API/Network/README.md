# Network

[API Documentation](../README.md) > Network

HTTP client abstractions, retry strategies, and low-level networking components.

**Total Components:** 16

## Interfaces

| Name | Description |
|------|-------------|
| [`CircuitBreakerInterface`](./CircuitBreakerInterface.md) | Circuit breaker interface for preventing cascade failures in distributed systems. This interface... |
| [`ConcurrentExecutorInterface`](./ConcurrentExecutorInterface.md) | Interface for concurrent task execution. This interface defines the contract for executing... |
| [`HttpClientInterface`](./HttpClientInterface.md) | HTTP client interface for sending HTTP requests. This interface abstracts the HTTP client... |
| [`RequestContextInterface`](./RequestContextInterface.md) | Represents the context for an HTTP request to the OpenFGA API. This interface encapsulates all... |
| [`RequestManagerInterface`](./RequestManagerInterface.md) | Manages HTTP requests and responses for OpenFGA API communication. This interface defines the... |
| [`RetryHandlerInterface`](./RetryHandlerInterface.md) | Retry handler interface for advanced HTTP request retry strategies. This interface defines the... |
| [`RetryStrategyInterface`](./RetryStrategyInterface.md) | Interface for implementing retry strategies. This interface defines the contract for different... |

## Classes

| Name | Description |
|------|-------------|
| [`CircuitBreaker`](./CircuitBreaker.md) | Circuit breaker implementation for preventing cascade failures in distributed systems. This class... |
| [`ExponentialBackoffRetryStrategy`](./ExponentialBackoffRetryStrategy.md) | Exponential backoff retry strategy implementation. This strategy implements exponential backoff... |
| [`FiberConcurrentExecutor`](./FiberConcurrentExecutor.md) | Fiber-based concurrent executor implementation. This implementation uses PHP 8.1+ Fibers to... |
| [`PsrHttpClient`](./PsrHttpClient.md) | PSR-18 compliant HTTP client implementation. This implementation wraps any PSR-18 compatible HTTP... |
| [`RequestContext`](./RequestContext.md) | Implementation of request context for OpenFGA API operations. This class provides a concrete... |
| [`RequestManager`](./RequestManager.md) | Concrete implementation of HTTP request management for OpenFGA API communication. This class... |
| [`RetryHandler`](./RetryHandler.md) | Concrete implementation of the retry handler using standard sleep delays. This final class... |
| [`SimpleConcurrentExecutor`](./SimpleConcurrentExecutor.md) | Simple concurrent executor implementation. This implementation provides a fallback for... |

## Enumerations

| Name | Description |
|------|-------------|
| [`RequestMethod`](./RequestMethod.md) | HTTP request methods supported by the OpenFGA API. This enum defines the specific HTTP methods... |

---

[← Back to API Documentation](../README.md)
