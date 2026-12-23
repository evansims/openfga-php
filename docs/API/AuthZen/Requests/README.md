# Requests

[API Documentation](../../README.md) > AuthZen > Requests

Request objects for the AuthZEN endpoints.

**Total Components:** 12

## Interfaces

| Name | Description |
|------|-------------|
| [`ActionSearchRequestInterface`](./ActionSearchRequestInterface.md) | Finds the actions a subject may perform on a resource, the AuthZEN way. |
| [`ConfigurationRequestInterface`](./ConfigurationRequestInterface.md) | Reads a store's AuthZEN configuration: the Policy Decision Point and the endpoints it serves. |
| [`EvaluationRequestInterface`](./EvaluationRequestInterface.md) | Asks whether one subject may perform one action on one resource, the AuthZEN way. |
| [`EvaluationsRequestInterface`](./EvaluationsRequestInterface.md) | Asks several AuthZEN access questions in one request. |
| [`ResourceSearchRequestInterface`](./ResourceSearchRequestInterface.md) | Finds the resources a subject may perform an action on, the AuthZEN way. |
| [`SubjectSearchRequestInterface`](./SubjectSearchRequestInterface.md) | Finds the subjects that may perform an action on a resource, the AuthZEN way. |

## Classes

| Name | Description |
|------|-------------|
| [`ActionSearchRequest`](./ActionSearchRequest.md) | Request for an AuthZEN action search: which actions may this subject perform on this resource? |
| [`ConfigurationRequest`](./ConfigurationRequest.md) | Request for a store's AuthZEN configuration. |
| [`EvaluationRequest`](./EvaluationRequest.md) | Request for an AuthZEN access evaluation: may this subject perform this action on this resource? |
| [`EvaluationsRequest`](./EvaluationsRequest.md) | Request for a batch of AuthZEN access evaluations that share defaults. |
| [`ResourceSearchRequest`](./ResourceSearchRequest.md) | Request for an AuthZEN resource search: which resources of a type may this subject perform this... |
| [`SubjectSearchRequest`](./SubjectSearchRequest.md) | Request for an AuthZEN subject search: which subjects of a type may perform this action on this... |

---

[← Back to API Documentation](../../README.md)
