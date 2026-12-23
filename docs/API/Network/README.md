# Network

[API Documentation](../README.md) > Network

HTTP client abstractions, retry strategies, and low-level networking components.

**Total Components:** 16

## Interfaces

| Name | Description |
|------|-------------|
| [`CircuitBreakerInterface`](./CircuitBreakerInterface.md) | Circuit breaker interface for preventing cascade failures in distributed systems. |
| [`ConcurrentExecutorInterface`](./ConcurrentExecutorInterface.md) | Interface for concurrent task execution. |
| [`HttpClientInterface`](./HttpClientInterface.md) | HTTP client interface for sending HTTP requests. |
| [`RequestContextInterface`](./RequestContextInterface.md) | Represents the context for an HTTP request to the OpenFGA API. |
| [`RequestManagerInterface`](./RequestManagerInterface.md) | Manages HTTP requests and responses for OpenFGA API communication. |
| [`RetryHandlerInterface`](./RetryHandlerInterface.md) | Retry handler interface for advanced HTTP request retry strategies. |
| [`RetryStrategyInterface`](./RetryStrategyInterface.md) | Interface for implementing retry strategies. |

## Classes

| Name | Description |
|------|-------------|
| [`CircuitBreaker`](./CircuitBreaker.md) | Circuit breaker implementation for preventing cascade failures in distributed systems. |
| [`ExponentialBackoffRetryStrategy`](./ExponentialBackoffRetryStrategy.md) | Exponential backoff retry strategy implementation. |
| [`FiberConcurrentExecutor`](./FiberConcurrentExecutor.md) | Fiber-based concurrent executor implementation. |
| [`PsrHttpClient`](./PsrHttpClient.md) | PSR-18 compliant HTTP client implementation. |
| [`RequestContext`](./RequestContext.md) | Implementation of request context for OpenFGA API operations. |
| [`RequestManager`](./RequestManager.md) | Concrete implementation of HTTP request management for OpenFGA API communication. |
| [`RetryHandler`](./RetryHandler.md) | Concrete implementation of the retry handler using standard sleep delays. |
| [`SimpleConcurrentExecutor`](./SimpleConcurrentExecutor.md) | Simple concurrent executor implementation. |

## Enumerations

| Name | Description |
|------|-------------|
| [`RequestMethod`](./RequestMethod.md) | HTTP request methods supported by the OpenFGA API. |

---

[← Back to API Documentation](../README.md)
