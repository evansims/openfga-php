# Responses

[API Documentation](../../README.md) > AuthZen > Responses

Response objects for the AuthZEN endpoints.

**Total Components:** 12

## Interfaces

| Name | Description |
|------|-------------|
| [`ActionSearchResponseInterface`](./ActionSearchResponseInterface.md) | The actions an AuthZEN action search found, a page at a time. Read `getResults()` for the actions... |
| [`ConfigurationResponseInterface`](./ConfigurationResponseInterface.md) | A store's AuthZEN configuration: the Policy Decision Point and the endpoints it serves. OpenFGA r... |
| [`EvaluationResponseInterface`](./EvaluationResponseInterface.md) | The answer to an AuthZEN access evaluation. Read `getDecision()` to learn whether the subject may... |
| [`EvaluationsResponseInterface`](./EvaluationsResponseInterface.md) | The answers to a batch of AuthZEN access evaluations. The results are in the order of the evaluat... |
| [`ResourceSearchResponseInterface`](./ResourceSearchResponseInterface.md) | The resources an AuthZEN resource search found, a page at a time. Read `getResults()` for the res... |
| [`SubjectSearchResponseInterface`](./SubjectSearchResponseInterface.md) | The subjects an AuthZEN subject search found, a page at a time. Read `getResults()` for the subje... |

## Classes

| Name | Description |
|------|-------------|
| [`ActionSearchResponse`](./ActionSearchResponse.md) | The actions an AuthZEN action search found, decoded from the server's response. A response withou... |
| [`ConfigurationResponse`](./ConfigurationResponse.md) | A store's AuthZEN configuration, decoded from the server's response. |
| [`EvaluationResponse`](./EvaluationResponse.md) | The answer to an AuthZEN access evaluation, decoded from the server's response. |
| [`EvaluationsResponse`](./EvaluationsResponse.md) | The answers to a batch of AuthZEN access evaluations, decoded from the server's response. A respo... |
| [`ResourceSearchResponse`](./ResourceSearchResponse.md) | The resources an AuthZEN resource search found, decoded from the server's response. A response wi... |
| [`SubjectSearchResponse`](./SubjectSearchResponse.md) | The subjects an AuthZEN subject search found, decoded from the server's response. A response with... |

---

[← Back to API Documentation](../../README.md)
