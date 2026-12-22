**When a call fails, the SDK tells you why with an exception whose `kind()` is an enum case, so your code can react to the failure without parsing a message.** This page lists the exceptions the SDK raises, shows how to tell failures apart, and explains what each exception carries.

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

## Where exceptions come from

You meet the SDK's exceptions in three places:

- **Client methods** don't throw. They return a `Failure` that holds the exception: `err()` returns it and `unwrap()` throws it. [Results](Results.md) covers this.
- **Helper functions** such as `write()` and `objects()` throw the exception. `allowed()` is the one exception to that rule: it returns `false` when the check fails.
- **The `Client` constructor** throws a `ConfigurationException` (`ConfigurationError::InvalidUrl`) for a URL it can't use: an empty one, or one that isn't an `http` or `https` URL with a host.

Every exception class of the SDK implements `OpenFGA\Exceptions\ClientThrowable`, so `instanceof ClientThrowable` tells you the SDK raised it.

## Exception types

There are five exception classes, and each one's `kind()` returns a case of its own enum:

```text
ClientThrowable (interface)
├── NetworkException          kind(): NetworkError
├── ClientException           kind(): ClientError
├── AuthenticationException   kind(): AuthenticationError
├── ConfigurationException    kind(): ConfigurationError
└── SerializationException    kind(): SerializationError
```

### NetworkException

Most failures you handle are a `NetworkException`: the server refused the request, or it couldn't be reached. Its kind follows the HTTP status:

| Kind | When |
| --- | --- |
| `NetworkError::Invalid` | `400`. The server refused the request. Causes include a relation your model doesn't define, a duplicate write, a delete of a missing tuple, and a check without a condition's context. |
| `NetworkError::Unauthenticated` | `401`. The credentials are missing or wrong, such as a wrong pre-shared key. |
| `NetworkError::Forbidden` | `403`. The server accepted the credentials but doesn't allow them this request. |
| `NetworkError::UndefinedEndpoint` | `404`. A store that doesn't exist, or an AuthZEN call to a server without AuthZEN. |
| `NetworkError::Conflict` | `409`. For example, a write with `OnDuplicateWrites::IGNORE` of a tuple stored with a different condition. |
| `NetworkError::Timeout` | `422`. Despite its name, a timeout in your HTTP client is `Request`, not `Timeout`. |
| `NetworkError::Server` | `500`. |
| `NetworkError::Request` | Your HTTP client couldn't complete the request, for example the connection was refused or timed out. |
| `NetworkError::Unexpected` | Any other status, such as a `429` or `503` that the client's [retries](Retries.md) didn't get past, a response over its [size limit](Retries.md#response-limits), and a listing the server never finishes: it repeats a continuation token, or returns 100 pages in a row with a token but no results. |

### The other exception types

- **`ClientException`**: the SDK refused to send the request. `ClientError::Validation` covers input it rejects, such as an empty store ID or a tuple, context, or other request field that isn't valid UTF-8, and calling `err()` on a `Success`. `ClientError::Configuration` means a helper had no client, because you passed none and no `context()` set one. Its message says so and tells you to pass `$client` or call the helper inside `context()`. The SDK also uses `ClientError::Network` and `ClientError::Serialization` for a few internal failures.
- **`AuthenticationException`**: the client credentials flow failed. `AuthenticationError::TokenRequestFailed` means the issuer gave no token, `TokenInvalid` means a token or its response couldn't be used, and `TokenExpired` means a token has expired.
- **`ConfigurationException`**: the SDK can't work with how it's set up. The constructor throws `ConfigurationError::InvalidUrl`, and every call fails with `ConfigurationError::HttpClientMissing` (`HTTP client is not configured`) when you passed no PSR-18 client and none can be discovered. With client credentials authentication, the token request fails first, as an `AuthenticationException` (`TokenRequestFailed`) whose message ends in `HTTP client is not configured`.
- **`SerializationException`**: a response or model couldn't be read. `SerializationError::Response` means a response body wasn't what the API returns, and `SerializationError::InvalidItemType` means a value in it wasn't, such as a schema version the SDK doesn't know. When a model refused the value, `context()['error']` says why. When a body wasn't valid JSON, `previous()` holds the JSON error.

A wrong pre-shared key is a `NetworkException` of kind `Unauthenticated`, not an `AuthenticationException`: the server refuses the key, and no token flow is involved.

## Telling failures apart

Catch the exception class you expect, then branch on `kind()`. This write fails when Anne can already view the budget:

```php
use OpenFGA\Exceptions\{NetworkError, NetworkException};

use function OpenFGA\{tuple, write};

try {
    write(
        tuples: tuple('user:anne', 'viewer', 'document:budget'),
        client: $client,
        store: $storeId,
        model: $modelId,
    );

    echo "Anne can now view the budget\n";
} catch (NetworkException $error) {
    $explanation = $error->context()['error'] ?? $error->getMessage();

    echo match ($error->kind()) {
        NetworkError::Invalid => "OpenFGA refused the write: {$explanation}\n",
        NetworkError::Unauthenticated, NetworkError::Forbidden => "Check the client's credentials\n",
        NetworkError::Request => "OpenFGA can't be reached right now\n",
        default => "The write failed: {$error->getMessage()}\n",
    };
}
```

`kind()` is declared on `ClientThrowable`, so a single `match` can cover every exception type. This works for the exception of a `Failure` too:

```php
use OpenFGA\Exceptions\{AuthenticationError, ClientError, ClientThrowable, NetworkError};

function describeFailure(Throwable $error): string
{
    if (! $error instanceof ClientThrowable) {
        return "Unexpected error: {$error->getMessage()}";
    }

    return match ($error->kind()) {
        NetworkError::Request => 'OpenFGA is unreachable',
        NetworkError::Unauthenticated,
        AuthenticationError::TokenRequestFailed,
        AuthenticationError::TokenInvalid,
        AuthenticationError::TokenExpired => 'The client could not authenticate',
        NetworkError::UndefinedEndpoint => 'The store or endpoint does not exist',
        ClientError::Validation => "The SDK refused the request: {$error->getMessage()}",
        default => "The call failed: {$error->getMessage()}",
    };
}

$result = $client->getStore(store: $storeId);

if ($result->failed()) {
    echo describeFailure($result->err()) . "\n";
}
```

## What an exception carries

- **`getMessage()`** is a short message in the client's language. For an HTTP error it's the status line, such as `Bad Request (400): The request is invalid`, not the server's explanation.
- **`kind()`** is the enum case. Branch on it rather than on the message.
- **`response()`** is the PSR-7 response when the server answered.
- **`request()`** is the PSR-7 request that failed. The `Authorization`, `Proxy-Authorization`, and `Cookie` headers read `[redacted]`, so you can log it.
- **`context()`** holds extra details. Its keys vary by failure. When the server answered with an error, `error` holds its explanation, such as `cannot write a tuple which already exists: …`, and `code` its error code, such as `write_failed_due_to_invalid_input`. The server writes both in English. Text from the server is cut to 8 KiB, and its control characters are escaped, so a line break reads `%0A` and can't forge a line in your log. For `NetworkError::Request`, `exception` names the class your HTTP client threw, and `message` holds what it said, with the request's URL shown without user info, query, or fragment. When `getStore()` or `deleteStore()` can't find a store, the `NetworkError::UndefinedEndpoint` failure's message names the store ID, as in `Store 01JDZ4M9V8Q3T6R2W5X7Y1K0BC was not found`, `code` is `store_id_not_found`, and the failure keeps the request, the response, and `error`, with the server's original exception as `previous()`. Any other `404`, such as one from a wrong base URL, is a plain `UndefinedEndpoint` failure.
- **`previous()`** is the exception this one wraps, if any. What your HTTP client throws isn't kept, so the client's credentials can't leak through it. Read `context()` instead.

## Error messages in your language

Pass a `Language` to the client, and the SDK's messages come back in that language. The server's explanation in `context()['error']` stays in English:

```php
use OpenFGA\{Client, Language};
use OpenFGA\Exceptions\NetworkException;

use function OpenFGA\tuple;

$spanishClient = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    language: Language::Spanish,
);

$result = $spanishClient->check(
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'approver', 'document:budget'),
);

$result->failure(function (Throwable $error): void {
    echo $error->getMessage() . "\n";

    if ($error instanceof NetworkException && isset($error->context()['error'])) {
        echo $error->context()['error'] . "\n";
    }
});
```

`document` has no `approver` relation, so this prints:

```text
Solicitud incorrecta (400): La solicitud no es válida
invalid relation: relation 'document#approver' not found
```

The SDK ships translations for Chinese (Simplified), Dutch, English, French, German, Italian, Japanese, Korean, Portuguese (Brazil), Russian, Spanish, Swedish, Turkish, and Ukrainian. The language changes the message, never the kind, which is one more reason to compare `kind()` instead of `getMessage()`. The [`lang()` and `trans()` helpers](Helpers.md#language-helpers) look up a language and translate a message.

## Testing error paths

Your failure handling deserves tests as much as your happy path. Every enum case has an `exception()` method, so you can hand your code a `Failure` without a server. Take a class that refuses access and logs when a check fails:

```php
use OpenFGA\ClientInterface;
use OpenFGA\Responses\CheckResponseInterface;

use function OpenFGA\tuple;

final readonly class DocumentAccess
{
    public function __construct(
        private ClientInterface $client,
        private string $storeId,
        private string $modelId,
    ) {
    }

    public function canView(string $user, string $document): bool
    {
        return $this->client->check(
            store: $this->storeId,
            model: $this->modelId,
            tuple: tuple($user, 'viewer', $document),
        )
            ->failure(fn (Throwable $error) => error_log("Check failed for {$user} on {$document}: {$error->getMessage()}"))
            ->then(fn (CheckResponseInterface $response) => $response->getAllowed() ?? false)
            ->recover(fn (Throwable $error) => false)
            ->unwrap();
    }
}
```

A PHPUnit test can stub `ClientInterface` to return a `Failure`:

```php
use OpenFGA\ClientInterface;
use OpenFGA\Exceptions\NetworkError;
use OpenFGA\Results\Failure;
use PHPUnit\Framework\TestCase;

final class DocumentAccessTest extends TestCase
{
    public function testRefusesAccessWhenOpenFgaIsUnreachable(): void
    {
        $client = $this->createStub(ClientInterface::class);
        $client->method('check')->willReturn(new Failure(NetworkError::Request->exception()));

        $access = new DocumentAccess($client, storeId: 'store-id', modelId: 'model-id');

        $this->assertFalse($access->canView('user:anne', 'document:budget'));
    }
}
```

## Best practices

- **Compare `kind()`, never the message.** Messages change with the client's language.
- **Read the server's explanation from `context()['error']`.** `getMessage()` only names the status.
- **Catch the narrowest type you can handle**, and `ClientThrowable` when you mean any SDK failure.
- **Don't let a default hide a failure.** `allowed()` returns `false` when a check fails, and `recover()` turns any failure into a value, so log the error where you do either.
- **Test your failure paths** with a `Failure` built from an enum case.

## Related topics

- [Results](Results.md) shows how to handle a `Failure` without exceptions.
- [Helper functions](Helpers.md) lists which helpers throw.
- [Retries and limits](Retries.md) explains which failures the client retries before you see them.
