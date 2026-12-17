**Every Client method that calls OpenFGA returns a result: a `Success` that holds the response, or a `Failure` that holds the exception explaining what went wrong.** You decide where a failure is handled, instead of discovering an uncaught exception halfway through a request.

## Prerequisites

The examples on this page use this setup:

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

## Why results

A call to OpenFGA can fail in many ways: the store doesn't exist, the relation isn't in your model, or the server is down. The Client doesn't throw for any of them. It returns a [`Failure`](../API/Results/Failure.md), or a [`Success`](../API/Results/Success.md) when the call works. Both implement `ResultInterface`, so you handle them with the same methods:

```php
use OpenFGA\Responses\GetStoreResponseInterface;

$client->getStore(store: $storeId)
    ->success(fn (GetStoreResponseInterface $store) => printf("Using the %s store\n", $store->getName()))
    ->failure(fn (Throwable $error) => printf("Can't read the store: %s\n", $error->getMessage()));
```

The exception in a `Failure` is one of the SDK's [exceptions](Exceptions.md), such as a `NetworkException` for a store that doesn't exist. The [helper functions](Helpers.md) work differently: they unwrap the result for you and throw that exception, except `allowed()`, which returns `false`.

## Getting the value

`unwrap()` returns the value of a `Success` and throws the exception of a `Failure`. Use it where a failure should stop the work, such as in a script or a queued job:

```php
$store = $client->getStore(store: $storeId)->unwrap();
```

To fall back to a default instead, turn the failure into a success with `recover()` before you unwrap:

```php
use OpenFGA\Responses\GetStoreResponseInterface;

$storeName = $client->getStore(store: $storeId)
    ->then(fn (GetStoreResponseInterface $store) => $store->getName())
    ->recover(fn (Throwable $error) => 'Unknown store')
    ->unwrap();
```

`unwrap()` also takes a callback, which receives the value on success and the exception on failure. `unwrap()` returns what the callback returns, so the callback has to handle both:

```php
use OpenFGA\Responses\GetStoreResponseInterface;

$storeName = $client->getStore(store: $storeId)->unwrap(
    fn (GetStoreResponseInterface | Throwable $outcome) => $outcome instanceof Throwable ? 'Unknown store' : $outcome->getName(),
);
```

## Branching on the outcome

`succeeded()` and `failed()` tell you which one you have. `val()` returns the value of a `Success`, and `err()` returns the exception of a `Failure`:

```php
$result = $client->getStore(store: $storeId);

if ($result->failed()) {
    echo "Can't read the store: {$result->err()->getMessage()}\n";
} else {
    echo "Using the {$result->val()->getName()} store\n";
}
```

Calling `err()` on a `Success` or `val()` on a `Failure` throws a `ClientException` (`ClientError::Validation`), so check first.

## Chaining operations

Each method below returns a result, so you can chain them. Each callback runs only for the outcome the table names, and the chain passes the other outcome along untouched.

| Method | Runs on | Its callback receives | Returns |
| --- | --- | --- | --- |
| `success($fn)` | `Success` | The value | The same result |
| `failure($fn)` | `Failure` | The exception | The same result |
| `then($fn)` | `Success` | The value | A `Success` of what the callback returns, or the result it returns |
| `recover($fn)` | `Failure` | The exception | A `Success` of what the callback returns, or the result it returns |
| `rethrow($error)` | `Failure` | No callback | Throws `$error`, or the failure's exception when you pass none |
| `unwrap($fn)` | Either | The value or the exception | The value, or what the callback returns |

Because `then()` accepts a result from its callback, you can chain one call to the next. The second call only runs if the first succeeds:

```php
use OpenFGA\Responses\{GetAuthorizationModelResponseInterface, GetStoreResponseInterface};

$model = $client->getStore(store: $storeId)
    ->then(fn (GetStoreResponseInterface $store) => $client->getAuthorizationModel(store: $store->getId(), model: $modelId))
    ->then(fn (GetAuthorizationModelResponseInterface $response) => $response->getModel())
    ->failure(fn (Throwable $error) => error_log("Can't load the model: {$error->getMessage()}"))
    ->unwrap();
```

The result doesn't catch what your callbacks throw: an exception thrown inside `then()` or `recover()` leaves the chain at once. That's how you turn a failure into an exception of your own:

```php
$model = $client->getAuthorizationModel(store: $storeId, model: $modelId)
    ->recover(fn (Throwable $error) => throw new RuntimeException("Model {$modelId} is unavailable", previous: $error))
    ->unwrap();
```

## Handling a failed check

`allowed()` returns `false` both when the user has no access and when the check fails. When you need to tell those apart, call `check()` and look at the `Failure`. The exception's `kind()` names what went wrong:

```php
use OpenFGA\Exceptions\{NetworkError, NetworkException};

use function OpenFGA\tuple;

$result = $client->check(
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'viewer', 'document:budget'),
);

if ($result->succeeded()) {
    echo $result->unwrap()->getAllowed() ? "Anne can view the budget\n" : "Anne can't view the budget\n";
} else {
    $error = $result->err();

    $reason = match (true) {
        $error instanceof NetworkException && NetworkError::Invalid === $error->kind() => 'the server refused the request',
        $error instanceof NetworkException && NetworkError::Request === $error->kind() => 'the server could not be reached',
        default => $error->getMessage(),
    };

    echo "The check failed: {$reason}\n";
}
```

A relation your model doesn't define, or a condition missing from the context, comes back as `NetworkError::Invalid`. [Exceptions](Exceptions.md) lists every kind and how to read the server's explanation.

You rarely need to retry a call yourself. The client already resends requests that are safe to repeat after a transport failure or a refusal from a busy server, as [Retries and limits](Retries.md) explains.

## Results in your own code

`ok()` and `err()` build a `Success` and a `Failure`, and `result()` runs a closure and returns its outcome as a result. Use `result()` to handle a helper's exception the same way as a Client failure:

```php
use function OpenFGA\{objects, result};

$documents = result(fn () => objects(
    type: 'document',
    relation: 'viewer',
    user: 'user:anne',
    client: $client,
    store: $storeId,
    model: $modelId,
));

$documents
    ->success(fn (array $objects) => printf("Anne can view %d documents\n", count($objects)))
    ->failure(fn (Throwable $error) => error_log("Listing Anne's documents failed: {$error->getMessage()}"));
```

[Result helpers](Helpers.md#result-helpers) covers `ok()`, `err()`, `result()`, and their companions.

## Choosing a method

- **`unwrap()`** when a failure should become an exception
- **`success()` and `failure()`** for side effects such as logging, without changing the result
- **`then()`** to transform a value or chain another call
- **`recover()`** to fall back to a default, or to throw an exception of your own
- **`succeeded()` or `failed()`** with `val()` and `err()` when you branch on the outcome

## Related topics

- [Exceptions](Exceptions.md) explains what's inside a `Failure` and how to tell failures apart.
- [Helper functions](Helpers.md) shows the shortcuts that unwrap results for you.
- [Integration](Integration.md) shows the SDK in Laravel and Symfony applications.
