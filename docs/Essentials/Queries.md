**Queries are how your application enforces access control.** With an [authorization model](Models.md) and [relationship tuples](Tuples.md) in place, it's time to put them to use.

## Prerequisites

Before diving into the examples, make sure you have the necessary setup:

[Snippet](../../examples/snippets/queries-setup.php)

## Queries

Queries let you ask OpenFGA about permissions. There are four types:

- **Check permissions**<br />
  "Can Alice edit this document?"
- **List accessible objects**<br />
  "What documents can Alice edit?"
- **Find users with permission**<br />
  "Who can edit this document?"
- **Expand relationships**<br />
  "How does Alice have edit access?"

### Check permissions

This is the query your application will make most often. Use the `allowed` [helper](../Features/Helpers.md) to check permissions and return a boolean value:

[Snippet](../../examples/snippets/queries-check.php#helper)

> The `allowed` helper wraps the Client `check` method and never throws. It returns `false` when the user has no access, and also when the check itself fails, for example because the store ID is wrong, the relation doesn't exist, or the server is down. Treat its `false` as a reason to refuse access, not as proof that access was denied.

<details>
<summary>Use the Client <code>check</code> method when you need to tell a denial from a failed check…</summary>

[Snippet](../../examples/snippets/queries-check.php#client)

</details>

#### Check multiple permissions at once

Use the `checks` helper to check multiple permissions at once. It takes the client, store, and model first, then any number of `check()` items, so pass those three by position:

[Snippet](../../examples/snippets/queries-batch-check.php#helper)

> The `checks` helper wraps the Client `batchCheck` method and returns an array of correlation ID to boolean. It throws when the whole request fails. A single check the server couldn't evaluate, such as one naming a relation the model doesn't define, comes back as `false`. Items with the same correlation ID and the same check are sent once, and one correlation ID given to two different checks throws before anything is sent, as [Helpers](../Features/Helpers.md#batch-authorization-checks) explains.

<details>
<summary>Use the Client <code>batchCheck</code> method to see each check's error…</summary>

[Snippet](../../examples/snippets/queries-batch-check.php#client)

A check's error message is the server's text exactly as sent, so cut and escape it, as here, before you print or log it.

</details>

### List accessible objects

Use the `objects` helper to retrieve a list of objects a user can access.

[Snippet](../../examples/snippets/queries-list-objects.php#helper)

> The `objects` helper wraps the Client `streamedListObjects` method and collects the results into an array. It throws when the request fails or the stream breaks part-way, so an empty array always means the user can access nothing.

<details>
<summary>Use the Client <code>streamedListObjects</code> or <code>listObjects</code> methods directly if you need more control over the operation…</summary>

[Snippet](../../examples/snippets/queries-list-objects.php#client)

</details>

### Find users with permission

Use the `users` helper to retrieve a list of users who have a specific permission on an object.

[Snippet](../../examples/snippets/queries-list-users.php#helper)

> The `users` helper wraps the Client `listUsers` method and returns the matching users as an array of strings: `type:id` for an object, `type:*` for a wildcard such as `user:*`, and `type:id#relation` for a userset such as `team:finance#member`. It throws when the request fails instead of returning an empty array. OpenFGA v1.23.1 accepts exactly one user type filter per request.

<details>
<summary>Use the Client <code>listUsers</code> method to read each user's type, ID, and relation separately…</summary>

[Snippet](../../examples/snippets/queries-list-users.php#client)

</details>

### Expand relationships

When permissions aren't working as expected, use the Client `expand` method to discover why. It returns one level of the relationship tree: the users assigned the relation directly, and the other relations that grant it, such as `document:budget#editor`. Expand those in turn to go deeper.

[Snippet](../../examples/snippets/queries-expand.php#client)

## Choosing the model

Every query runs against one authorization model. The helpers pick it in this order:

1. The `model` you pass.
2. The model set by the [`context()`](../Features/Helpers.md#context-helper) helper around the call.
3. The store's latest model, chosen by the server.

On the Client's `check`, `batchCheck`, `listObjects`, `streamedListObjects` and `listUsers` methods, `model` has no default: pass a model ID, or pass `model: null` for the store's latest model. On `expand`, it defaults to `null`. An empty model ID isn't the same as `null`: it fails with a `ClientException` of kind `ClientError::Validation`, and `allowed()` returns `false`.

This example also calls `allowed()` and `tuple()`, imported in the [Check permissions](#check-permissions) example:

[Snippet](../../examples/snippets/queries-check.php#model)

Pin the model in production. The store's latest model changes as soon as anyone writes a new one, and a check against it can then fail or answer differently. OpenFGA also recommends passing the model ID for better performance.

## Advanced patterns

### Contextual tuples

Contextual tuples count as stored for one query, and are never saved. Use them to preview a change, such as "could Anne view the report if she joined the engineering team?"

[Snippet](../../examples/snippets/queries-contextual.php#client)

### Consistency levels

OpenFGA can cache query results for a short time, so a check right after a write may not see it. Pass `consistency: Consistency::HIGHER_CONSISTENCY` when you need the freshest answer and can accept a slower one:

[Snippet](../../examples/snippets/queries-consistency.php#consistency)

Leaving `consistency` out, or passing `UNSPECIFIED`, behaves like `MINIMIZE_LATENCY`, the server's default. The Client's `check`, `batchCheck`, `expand`, `listObjects`, `streamedListObjects`, `listUsers` and `readTuples` methods take `consistency`, and so do the `allowed`, `objects`, `users` and `read` helpers. The `checks` helper doesn't; call `batchCheck` to set it for a batch.

### Handling failed checks

A check can fail for reasons that have nothing to do with the user: the server is down, a credential expired, or the relation doesn't exist. Decide up front what each failure means. This service denies access when the answer is unknown, but rethrows a rejected credential, an `AuthenticationException` or a 401 or 403 from the server, which needs fixing rather than a denial:

[Snippet](../../examples/snippets/queries-advanced.php#error-handling)

## Common query patterns

### Permission gates for routes

Map each request to a relation and refuse anything you can't map, so an unexpected HTTP method never falls through to access:

[Snippet](../../examples/snippets/queries-advanced.php#permission-gates)

### Efficient data filtering

Ask OpenFGA which objects a user can access, then load only those from your database. `objects()` throws when the request fails, so an empty list really means no access. It's imported with `tuple()` in the [Handling failed checks](#handling-failed-checks) example:

[Snippet](../../examples/snippets/queries-advanced.php#data-filtering)

### Debugging permission issues

Combine `expand` calls to trace how a user reached a relation. This version follows direct assignments and relations that grant other relations; extend it for groups, such as `team#member`, if your model uses them. It uses `tuple()`, imported in the [Handling failed checks](#handling-failed-checks) example, and the `Client` from the prerequisites:

[Snippet](../../examples/snippets/queries-advanced.php#debugging)
