**Relationship tuples are where the rubber meets the road.** They're the actual permissions in your system - they define who can do what to which resource.

## Prerequisites

The examples in this guide assume you have the following setup:

[Snippet](../../examples/snippets/tuples-setup.php)

## Granting permissions

Use the `write` helper to give someone access:

[Snippet](../../examples/snippets/tuples-basic.php#write)

Passing `model` checks the tuples against that model. Leave it out, and the server uses the store's latest model.

## Removing permissions

Use the `delete` helper to take away access:

[Snippet](../../examples/snippets/tuples-basic.php#delete)

## Writing the same tuple twice

By default, the server refuses a write of a tuple that's already stored, and a delete of a tuple that doesn't exist. A transactional write, the default, then fails as a whole, so none of its tuples are written. That's a safe default, but it gets in the way when your code can't know what's stored, such as a sync job that runs again after a crash.

Pass `onDuplicateWrites: OnDuplicateWrites::IGNORE` to skip tuples that are already stored, and `onMissingDeletes: OnMissingDeletes::IGNORE` to skip deletes of tuples that are already gone:

[Snippet](../../examples/snippets/tuples-basic.php#ignore)

`IGNORE` skips a stored tuple only when its condition matches. If the stored tuple has a different condition, or one has a condition and the other doesn't, the write still fails, with a `NetworkException` of kind `NetworkError::Conflict` (409). To change a tuple's condition, delete it in one request and write it with the new condition in the next.

`write()` and `grant()` take `onDuplicateWrites`, `delete()` and `revoke()` take `onMissingDeletes`, and `writes()` and the Client's `writeTuples` method take both. Leaving them out, or passing `ERROR`, keeps the default.

## Bulk operations

Use the `writes` helper to send many permission changes in chunks of up to 100 tuples:

[Snippet](../../examples/snippets/tuples-bulk.php#helper)

The chunks are not one transaction. `writes()` returns the response as long as the server confirmed at least one chunk, `getFailedChunks()` gives the number of failed chunks, and `getErrors()` gives their errors. When no chunk was confirmed, it throws. An authentication failure part-way through also throws, even though earlier chunks may already have been written. Every chunk carries the `onDuplicateWrites` and `onMissingDeletes` settings you pass.

## Reading existing permissions

Use the `read` [helper](../Features/Helpers.md) to check what permissions exist. It follows every page for you, or stops at the `maxItems` you pass, and returns the tuples as an array:

[Snippet](../../examples/snippets/tuples-reading.php#helper)

The `tuple` filter needs an object. Give a whole object, such as `document:planning-doc`, to read every tuple on it, or a user with an object type, such as `user:anne` and `document:`, to read that user's tuples on that type. Leave the filter out to read every tuple in the store.

Use the Client's `readTuples` method to read one page at a time:

[Snippet](../../examples/snippets/tuples-reading.php#client)

Pass each page's `getContinuationToken()` back to get the next one. On the last page it returns `null`.

## Advanced patterns

### Conditional tuples

Use conditions to make permissions context-dependent. First, define the condition in your model:

[Snippet](../../examples/snippets/tuples-conditions.php#model)

Then attach the condition to the tuple with a `RelationshipCondition`, giving it the values you know when you grant access:

[Snippet](../../examples/snippets/tuples-conditions.php#write)

When you check, pass the rest of the values as the check's `context`. The tuple you check carries no condition; the server finds the stored one.

[Snippet](../../examples/snippets/tuples-conditions.php#check)

For the condition syntax and parameter types, see [Conditions in the DSL](Models.md#conditions-in-the-dsl).

### Auditing changes

Use the `changes` helper to see who was granted or lost access, and when. It reads every page of the store's change log, oldest first, or stops at the `maxItems` you pass:

[Snippet](../../examples/snippets/tuples-auditing.php#auditing)

### Working with groups

Use the `write` helper to grant permissions to groups instead of individual users:

[Snippet](../../examples/snippets/tuples-groups.php#groups)

Now Anne can edit the technical specs because she's a member of the engineering team. `allowed()` returns `false` both when access is denied and when the check itself fails, which is why the example's message says so. See [Check permissions](Queries.md#check-permissions) for how to tell the two apart.

For checking permissions and querying relationships, see [Queries](Queries.md).

## Error handling with tuples

A refused write never passes silently. `write()`, `grant()`, `delete()` and `revoke()` throw, and the Client's `writeTuples` method returns a `Failure`. With `transactional: false`, `writeTuples` returns a `Failure` only when no chunk was confirmed; otherwise check the response's `getFailedChunks()`.

The server refuses a duplicate write or a missing delete (unless you set `IGNORE`), and an unknown type or relation. Those arrive as a `NetworkException` of kind `NetworkError::Invalid` (400). `getMessage()` is the generic status line. The server's explanation, such as `cannot write a tuple which already exists`, is in the exception's `context()['error']`, and its error code, such as `write_failed_due_to_invalid_input`, in `context()['code']`.

[Snippet](../../examples/snippets/tuples-error-handling.php#error-handling)

The SDK refuses some requests before sending them, such as one that writes the same tuple twice with different conditions. Those fail with a `ClientException` of kind `ClientError::Validation`.

### Supporting multiple languages

The SDK's own messages follow the language you give the client, while the error kind stays the same, so your handling code works in every language:

[Snippet](../../examples/snippets/tuples-multilang.php)

The client's language applies during that client's calls. The server's explanation stays in English, and an exception thrown outside a client call, such as by `tuple()`, uses the default language.

## What's next

After writing tuples to grant permissions, you'll want to verify those permissions are working correctly. The [Queries](Queries.md) guide covers how to check permissions, list user access, and discover relationships using the tuples you've created.
