# Models

[API Documentation](../../README.md) > AuthZen > Models

The subjects, actions, resources, and results of AuthZEN requests.

**Total Components:** 16

## Subdirectories

| Directory | Description |
|-----------|-------------|
| [`Collections`](./Collections/README.md) | Type-safe collections of AuthZEN evaluations, results, subjects, actions, and resources. |
| [`Enums`](./Enums/README.md) | Enumeration types for AuthZEN requests. |

## Interfaces

| Name | Description |
|------|-------------|
| [`ActionInterface`](./ActionInterface.md) | Represents the action of an AuthZEN request: what a subject wants to do with a resource. OpenFGA ... |
| [`EvaluationItemInterface`](./EvaluationItemInterface.md) | Represents one evaluation in an AuthZEN batch request. A batch request can set a subject, action,... |
| [`EvaluationResultInterface`](./EvaluationResultInterface.md) | Represents the answer to one AuthZEN evaluation: whether the subject may perform the action on th... |
| [`PageInterface`](./PageInterface.md) | Represents where an AuthZEN search page sits in the full result set. A search returns its results... |
| [`ResourceFilterInterface`](./ResourceFilterInterface.md) | Represents the resource side of an AuthZEN resource search: the type of resource you want back. A... |
| [`ResourceInterface`](./ResourceInterface.md) | Represents the resource of an AuthZEN request: the object a subject wants to act on. A resource i... |
| [`SubjectFilterInterface`](./SubjectFilterInterface.md) | Represents the subject side of an AuthZEN subject search: the type of subject you want back. A su... |
| [`SubjectInterface`](./SubjectInterface.md) | Represents the subject of an AuthZEN request: the user, service or other principal asking for acc... |

## Classes

| Name | Description |
|------|-------------|
| [`Action`](./Action.md) | The action an AuthZEN request asks about, named after a relation in your authorization model. Cre... |
| [`EvaluationItem`](./EvaluationItem.md) | One evaluation in an AuthZEN batch request, setting only what differs from the request's defaults... |
| [`EvaluationResult`](./EvaluationResult.md) | The answer to one AuthZEN evaluation, as the server returns it. Read `getDecision()` to learn whe... |
| [`Page`](./Page.md) | The paging details an AuthZEN search returns with its results. An empty next token means there ar... |
| [`Resource`](./Resource.md) | The object an AuthZEN request asks about, such as a document, folder or repository. Create one wi... |
| [`ResourceFilter`](./ResourceFilter.md) | The type of resource an AuthZEN resource search returns. Use one to ask, for example, which docum... |
| [`Subject`](./Subject.md) | The user, service or other principal an AuthZEN request asks about. Create one with the type and ... |
| [`SubjectFilter`](./SubjectFilter.md) | The type of subject an AuthZEN subject search returns. Use one to ask, for example, which users m... |

---

[← Back to API Documentation](../../README.md)
