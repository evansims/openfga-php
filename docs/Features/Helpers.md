**Helper functions turn common SDK tasks into one line that returns the value you want.** The helpers that call OpenFGA wrap a Client method, unwrap its result, and throw the exception when the call fails. `allowed()` is the exception: it returns `false` instead.

## Prerequisites

All examples in this guide assume the following setup:

```php
<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');
```

Helpers that act on a store take `client`, `store`, and often `model` arguments. When you leave the model out, and no `context()` sets one, the server uses the store's latest model.

## Context helper

Passing the same client, store, and model to every helper gets repetitive. The `context()` helper sets them once for everything its callback runs, and returns what the callback returns.

### Basic usage

```php
use function OpenFGA\{allowed, context, tuple, write};

$canView = context(function () {
    write(tuple('user:anne', 'viewer', 'document:roadmap'));

    return allowed(user: 'user:anne', relation: 'viewer', object: 'document:roadmap');
}, client: $client, store: $storeId, model: $modelId);
```

An argument you pass to a helper wins over the context. A helper that needs a client or a store and can't find one throws a `ClientException`, except `allowed()`, which returns `false`. Without a client, the message tells you how to fix it: `No client to send this request with. Pass $client to the helper, or call it inside context() with a client.`

### Nested contexts

A nested context inherits the client, store, and model of the one around it, and overrides what you pass. Here the inner call runs against the store's latest model, to see whether Anne would lose access when you switch to it:

```php
use function OpenFGA\{context, models, objects};

$latestModelId = models(client: $client, store: $storeId)[0]->getId();

context(function () use ($latestModelId) {
    $today = objects(type: 'document', relation: 'viewer', user: 'user:anne');

    $withLatest = context(
        fn () => objects(type: 'document', relation: 'viewer', user: 'user:anne'),
        model: $latestModelId,
    );

    $lost = array_diff($today, $withLatest);

    echo [] === $lost ? "Anne keeps her access\n" : 'Anne loses access to ' . implode(', ', $lost) . "\n";
}, client: $client, store: $storeId, model: $modelId);
```

A model belongs to one store, so a nested context that sets a different store doesn't inherit the outer model. Without a `model` of its own, its calls use that store's latest model. A nested context that sets the same store ID keeps the outer model.

## Model helpers

### Creating tuples

The `tuple()` helper creates a relationship tuple:

```php
use function OpenFGA\tuple;

$tuple = tuple(
    user: 'user:anne',
    relation: 'viewer',
    object: 'document:budget',
);
```

To make the relationship conditional, pass a `RelationshipCondition` that names a condition from your [model](../Essentials/Models.md#conditions-in-the-dsl), such as `in_office_hours(current_hour: int, start_hour: int, end_hour: int)`. Its `context` holds the values stored with the tuple. You supply the rest when you check:

```php
use OpenFGA\Models\RelationshipCondition;

use function OpenFGA\tuple;

$tuple = tuple(
    user: 'user:anne',
    relation: 'viewer',
    object: 'document:budget',
    condition: new RelationshipCondition(
        name: 'in_office_hours',
        context: ['start_hour' => 9, 'end_hour' => 18],
    ),
);
```

### Creating tuple collections

The `tuples()` helper collects tuples for helpers and methods that take several at once:

```php
use function OpenFGA\{tuple, tuples};

$tupleCollection = tuples(
    tuple(user: 'user:anne', relation: 'viewer', object: 'document:budget'),
    tuple(user: 'user:bob', relation: 'editor', object: 'document:budget'),
    tuple(user: 'user:charlie', relation: 'owner', object: 'document:budget'),
);
```

### Creating batch check items

The `check()` helper creates a `BatchCheckItem` for [`checks()`](#batch-authorization-checks):

```php
use function OpenFGA\{check, tuple};

$checkItem = check(
    tuple: tuple(user: 'user:anne', relation: 'viewer', object: 'document:budget'),
    correlation: 'anne-budget',
);
```

Instead of `tuple`, you can pass `user`, `relation`, and `object`. Without a `correlation`, the helper derives one from the whole check: the tuple, plus its `contextualTuples` and `context` when you pass them. Two identical checks get the same ID, and the same tuple checked with different `context` gets two.

### Creating stores

The `store()` helper creates a store and returns its ID:

```php
use function OpenFGA\store;

$storeId = store(
    name: 'document-management',
    client: $client,
);
```

### Creating authorization models from DSL

The `dsl()` helper turns a model written in the DSL, like this one, into an `AuthorizationModel`:

```yaml
model
  schema 1.1

type user

type document
  relations
    define viewer: [user]
    define editor: [user]
    define owner: [user]
```

```php
use function OpenFGA\dsl;

$model = dsl(
    dsl: file_get_contents(__DIR__ . '/authorization-model.fga'),
    client: $client,
);
```

### Creating models in a store

The `model()` helper writes an authorization model to a store and returns the new model's ID:

```php
use function OpenFGA\model;

$modelId = model(
    model: $model,
    client: $client,
    store: $storeId,
);
```

## Request helpers

### Granting permissions

The `grant()` helper writes tuples. It's the same as `write()`, named for permission management:

```php
use function OpenFGA\{grant, tuple, tuples};

grant(
    client: $client,
    store: $storeId,
    model: $modelId,
    tuples: tuple(user: 'user:anne', relation: 'viewer', object: 'document:budget'),
);

grant(
    client: $client,
    store: $storeId,
    model: $modelId,
    tuples: tuples(
        tuple(user: 'user:anne', relation: 'editor', object: 'document:forecast'),
        tuple(user: 'user:bob', relation: 'viewer', object: 'document:forecast'),
    ),
);
```

### Writing tuples

The `write()` helper writes one tuple or a collection:

```php
use function OpenFGA\{tuple, tuples, write};

write(
    client: $client,
    store: $storeId,
    model: $modelId,
    tuples: tuples(
        tuple(user: 'user:anne', relation: 'viewer', object: 'document:budget'),
        tuple(user: 'user:bob', relation: 'editor', object: 'document:forecast'),
    ),
);
```

`write()` throws when the server rejects the write. Writing a tuple that already exists is rejected, unless you pass `onDuplicateWrites: OnDuplicateWrites::IGNORE` as [Tuples](../Essentials/Tuples.md#writing-the-same-tuple-twice) explains. The exception's `getMessage()` is the generic status line. The server's explanation, such as `cannot write a tuple which already exists`, is in `context()['error']`, as [Exceptions](Exceptions.md#what-an-exception-carries) shows. With `transactional: false`, `write()` throws when any chunk fails, even if other chunks were written.

### Revoking permissions

The `revoke()` helper deletes tuples. It's the same as `delete()`, named for permission management:

```php
use function OpenFGA\{revoke, tuple, tuples};

revoke(
    client: $client,
    store: $storeId,
    model: $modelId,
    tuples: tuples(
        tuple(user: 'user:anne', relation: 'viewer', object: 'document:budget'),
        tuple(user: 'user:bob', relation: 'viewer', object: 'document:budget'),
    ),
);
```

### Deleting tuples

The `delete()` helper deletes one tuple or a collection. Like `write()`, it throws when the server rejects the request, including when the tuple doesn't exist, unless you pass `onMissingDeletes: OnMissingDeletes::IGNORE`:

```php
use function OpenFGA\{delete, tuple};

delete(
    client: $client,
    store: $storeId,
    model: $modelId,
    tuples: tuple(user: 'user:anne', relation: 'viewer', object: 'document:budget'),
);
```

### Checking permissions

The `allowed()` helper checks one permission and returns a boolean. Pass a `tuple`, or `user`, `relation`, and `object`:

```php
use function OpenFGA\allowed;

if (allowed(
    client: $client,
    store: $storeId,
    model: $modelId,
    user: 'user:anne',
    relation: 'viewer',
    object: 'document:budget',
)) {
    echo "Anne can view the budget\n";
} else {
    echo "Anne can't view the budget, or the check failed\n";
}
```

`allowed()` never throws. It returns `false` when the user has no access, and also when the check fails. A wrong store ID, a relation missing from the model, or a server that's down all give `false`. Treat `false` as a reason to refuse access, not as proof that access was denied. When you need to tell the two apart, call `$client->check()`, as [Results](Results.md#handling-a-failed-check) shows.

The helper also takes contextual tuples, a consistency preference, and `context` for conditions:

```php
use OpenFGA\Models\Enums\Consistency;

use function OpenFGA\{allowed, tuple, tuples};

$canView = allowed(
    client: $client,
    store: $storeId,
    model: $modelId,
    tuple: tuple(user: 'user:dave', relation: 'viewer', object: 'document:roadmap'),
    contextualTuples: tuples(
        tuple(user: 'user:dave', relation: 'member', object: 'group:engineering'),
    ),
    consistency: Consistency::HIGHER_CONSISTENCY,
);
```

For a conditional tuple such as the earlier `in_office_hours` one, pass the values the check supplies, such as `context: (object) ['current_hour' => 10]`. Without them the check fails, so `allowed()` returns `false`.

### Finding accessible objects

The `objects()` helper streams every object of a type that a user has a relation to, and collects them into an array. It throws when the request fails or the stream breaks part-way, so an empty array always means the user has access to nothing. To stop early, pass `maxItems`, as [Limiting a listing](#limiting-a-listing) shows:

```php
use function OpenFGA\objects;

$documents = objects(
    type: 'document',
    relation: 'viewer',
    user: 'user:anne',
    client: $client,
    store: $storeId,
    model: $modelId,
);

echo 'Anne can view: ' . implode(', ', $documents) . "\n";
```

It takes the same `context`, `contextualTuples`, and `consistency` options as `allowed()`:

```php
use OpenFGA\Models\Enums\Consistency;

use function OpenFGA\{objects, tuple, tuples};

$documents = objects(
    type: 'document',
    relation: 'viewer',
    user: 'user:dave',
    client: $client,
    store: $storeId,
    model: $modelId,
    contextualTuples: tuples(
        tuple(user: 'user:dave', relation: 'member', object: 'group:engineering'),
    ),
    consistency: Consistency::HIGHER_CONSISTENCY,
);
```

### Finding users with access

The `users()` helper lists the users that have a relation to an object. The `filters` argument names the type of user you want, and OpenFGA v1.23.1 accepts exactly one:

```php
use function OpenFGA\{filter, users};

$viewers = users(
    object: 'document:budget',
    relation: 'viewer',
    filters: filter('user'),
    client: $client,
    store: $storeId,
    model: $modelId,
);

echo 'Viewers: ' . implode(', ', $viewers) . "\n";
```

`users()` returns each user as a string, in the order the server sends them: an object such as `user:anne`, a wildcard such as `user:*` when every user of a type has the relation, and a userset such as `group:engineering#member` when you filter for one with `filter('group', 'member')`. If you split each entry on `:` to get an ID, expect `*` and `engineering#member` too.

### User type filters

The `filter()` helper builds a user type filter, with an optional relation for usersets. `filters()` puts a filter in the collection that the Client's `listUsers()` takes. OpenFGA v1.23.1 accepts exactly one filter there too, so make one call for each type of user:

```php
use function OpenFGA\{filter, filters};

$userFilter = filter('user');
$groupMemberFilter = filter('group', 'member');

$onlyUsers = filters($userFilter);
$onlyGroupMembers = filters($groupMemberFilter);
```

### Reading tuples

The `read()` helper reads every page of tuples that match a filter, unless you [limit it](#limiting-a-listing), and returns them as an array of tuple keys:

```php
use OpenFGA\Models\Enums\Consistency;

use function OpenFGA\{read, tuple};

$allTuples = read(
    client: $client,
    store: $storeId,
);

$annesDocuments = read(
    client: $client,
    store: $storeId,
    tuple: tuple(user: 'user:anne', relation: '', object: 'document:'),
    pageSize: 100,
    consistency: Consistency::HIGHER_CONSISTENCY,
);

foreach ($annesDocuments as $tupleKey) {
    echo "{$tupleKey->getUser()} {$tupleKey->getRelation()} {$tupleKey->getObject()}\n";
}
```

An empty `relation` matches any relation. The filter needs an object type, and with it an object ID, a user, or both. The server refuses a filter with only a user, such as `user:anne`, or only an object type, such as `document:`.

### Listing tuple changes

The `changes()` helper reads every page of the store's change log, oldest first, unless you [limit it](#limiting-a-listing). Narrow it by object type or start time:

```php
use function OpenFGA\changes;

$documentChanges = changes(
    client: $client,
    store: $storeId,
    type: 'document',
    startTime: new DateTimeImmutable('-1 day'),
);

foreach ($documentChanges as $change) {
    $tupleKey = $change->getTupleKey();

    echo "{$change->getTimestamp()->format('Y-m-d H:i:s')} {$change->getOperation()->value} "
        . "{$tupleKey->getUser()} {$tupleKey->getRelation()} {$tupleKey->getObject()}\n";
}
```

### Listing authorization models

The `models()` helper reads every page of a store's authorization models, newest first, unless you [limit it](#limiting-a-listing):

```php
use function OpenFGA\models;

$models = models(
    client: $client,
    store: $storeId,
);

foreach ($models as $model) {
    echo "Model: {$model->getId()}\n";
}
```

### Limiting a listing

`read()`, `changes()`, `models()`, and `objects()` hold everything they gather in memory, and by default they gather everything the server returns. For a large store, set `maxItems`, or page with the client's own `readTuples()`, `listTupleChanges()`, and `listAuthorizationModels()`, or read `streamedListObjects()` as it arrives:

```php
use function OpenFGA\{models, objects, read};

$firstTuples = read(
    client: $client,
    store: $storeId,
    maxItems: 1_000,
);

$latestModels = models(
    client: $client,
    store: $storeId,
    maxItems: 5,
);

$someDocuments = objects(
    type: 'document',
    relation: 'viewer',
    user: 'user:anne',
    client: $client,
    store: $storeId,
    model: $modelId,
    maxItems: 100,
);
```

A helper stops as soon as it has that many items, and never returns more. It doesn't tell you whether the server had more to give, so ask for one more than you need if that matters. A limit below 1 returns an empty array without calling the server, so for `objects()` that empty array says nothing about access.

### Batch write operations

The `writes()` helper writes and deletes large numbers of tuples in chunks, without a transaction:

```php
use function OpenFGA\{tuple, tuples, writes};

$response = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: tuples(
        tuple(user: 'user:anne', relation: 'viewer', object: 'document:1'),
        tuple(user: 'user:bob', relation: 'viewer', object: 'document:2'),
    ),
    maxParallelRequests: 10,
    maxTuplesPerChunk: 100,
    maxRetries: 3,
    stopOnFirstError: false,
);

echo "{$response->getSuccessfulChunks()} of {$response->getTotalChunks()} chunks written\n";
```

`maxParallelRequests` is capped at 20 and `maxTuplesPerChunk` at 100. `writes()` returns the response as long as the server confirmed at least one chunk. `getFailedChunks()` and `getErrors()` describe the chunks it rejected. When no chunk was confirmed, `writes()` throws the first error. An authentication failure part-way through also throws, even though earlier chunks may already have been written. [Concurrency](Concurrency.md) explains chunking, parallel requests, and retries.

### Batch authorization checks

The `checks()` helper sends several checks in one request and returns whether each is allowed, keyed by correlation ID. Its last parameter is variadic, so pass the client, store, and model positionally:

```php
use function OpenFGA\{check, checks};

$results = checks(
    $client,
    $storeId,
    $modelId,
    check(correlation: 'anne-views', user: 'user:anne', relation: 'viewer', object: 'document:budget'),
    check(correlation: 'bob-edits', user: 'user:bob', relation: 'editor', object: 'document:budget'),
    check(correlation: 'charlie-owns', user: 'user:charlie', relation: 'owner', object: 'document:budget'),
);

foreach ($results as $correlationId => $allowed) {
    $id = json_encode(substr((string) $correlationId, 0, 1_000), JSON_INVALID_UTF8_SUBSTITUTE);
    echo "{$id}: " . ($allowed ? 'allowed' : 'denied') . "\n";
}
```

`checks()` throws when the request fails, for example with more than the server's limit of 50 checks. A single check that fails comes back as `false`, like a denial.

PHP turns a correlation ID that is a decimal integer, such as `'42'`, into an integer array key. `$results['42']` still finds the result, but inside the loop `$correlationId` is the integer `42`, so cast it with `(string)` when you compare it with your own ID.

Items with the same correlation ID and the same check are sent once and appear once in the results. One correlation ID given to two different checks throws a `ClientException` (`ClientError::Validation`) before anything is sent. "The same check" means the same JSON on the wire, so a `context` with the same keys in another order counts as a different check.

## Result helpers

These helpers create and read the [results](Results.md) that Client methods return.

### Creating results

`ok()` wraps a value in a `Success`, and `err()` wraps an exception in a `Failure`. They're handy in your own functions and in tests:

```php
use function OpenFGA\{err, ok};

$success = ok(['document:budget', 'document:roadmap']);

$failure = err(new RuntimeException('The document service is unavailable'));
```

### Working with results

`result()` does two jobs. Given a closure, it runs it and returns a `Success` of what it returns, or a `Failure` of what it throws. Given a result, it returns the value or throws the exception:

```php
use function OpenFGA\{objects, result};

$outcome = result(fn () => objects(
    type: 'document',
    relation: 'viewer',
    user: 'user:anne',
    client: $client,
    store: $storeId,
    model: $modelId,
));

$documents = result($outcome);
```

### Handling success and failure

`success()` and `failure()` run a callback for that outcome and return whether the result was one. `unwrap()` is the function form of the result's `unwrap()` method:

```php
use function OpenFGA\{failure, success, unwrap};

$result = $client->getStore(store: $storeId);

success($result, fn ($store) => printf("Store: %s\n", $store->getName()));

failure($result, fn (Throwable $error) => printf("Error: %s\n", $error->getMessage()));

$storeName = unwrap($result, fn ($storeOrError) => $storeOrError instanceof Throwable ? 'Unknown store' : $storeOrError->getName());
```

As with the method, `unwrap()`'s callback receives the value on success and the exception on failure, and its return value replaces both. To fall back only on failure, use `$result->recover()` instead.

## Language helpers

The `lang()` and `trans()` helpers work with the SDK's [translated messages](Exceptions.md#error-messages-in-your-language):

```php
use OpenFGA\{Client, Language, Messages};

use function OpenFGA\{lang, trans};

$german = lang('de');
$portuguese = lang('pt_BR');
$fallback = lang('xx');

echo trans(Messages::NETWORK_ERROR, ['message' => 'Connection timeout']) . "\n";
echo trans(Messages::AUTH_USER_MESSAGE_TOKEN_EXPIRED, [], Language::German) . "\n";

$germanClient = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    language: lang('de'),
);
```

`lang()` returns the `Language` for a locale such as `de` or `pt_BR`, and English for a locale the SDK doesn't ship or when you pass none. `trans()` translates a message into the language you pass, or the default language.

## Next steps

- [Tuples](../Essentials/Tuples.md) covers writing, reading, and deleting relationship tuples in depth.
- [Concurrency](Concurrency.md) explains how `writes()` handles large batches.
- [Results](Results.md) shows how to handle the Client's results when you need more than a helper gives you.
- [Integration](Integration.md) shows the SDK in Laravel and Symfony applications.
