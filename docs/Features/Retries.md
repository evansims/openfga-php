A permission check that fails because one packet went missing, or because the server was briefly busy, is a failure your users notice. The SDK retries those failures for you, within limits you control. It also limits how much it reads from the server, so you can bound the memory a misbehaving server costs you. Timeouts are yours to set on your HTTP client, as [Response limits](#response-limits) shows. This page explains what's retried, how long the SDK waits, and the settings that bound both.

## What's retried

The SDK sends a request again only when a second send can't store anything twice. What it retries depends on what went wrong and whether the request is safe to repeat:

| What went wrong | Requests safe to repeat | Other requests |
| --- | --- | --- |
| A transport failure: the connection failed or dropped, so no answer arrived | Retried | Never retried |
| A `429 Too Many Requests` answer | Retried | Retried |
| A `408`, `422`, `502`, `503`, or `504` answer | Retried | Never retried |
| A `401` to a request with a token the SDK can renew, such as a client credentials token | Sent once more with a new token | Sent once more with a new token |
| Any other error status, such as `400` or `500` | Never retried | Never retried |

A request is safe to repeat when sending it twice has the same effect as sending it once:

- Checks, batch checks, and `expand()`
- Listing objects and users
- Reading tuples and tuple changes
- Getting and listing stores and models, and `deleteStore()`
- Reading and writing assertions, since a write replaces the model's assertions
- The [AuthZEN](AuthZEN.md) calls
- The token request of client credentials authentication

`createStore()`, `createAuthorizationModel()`, and `writeTuples()` aren't safe to repeat. When their connection fails, the server may already have applied them, and sending them again could create a second store or model. So they're never sent again after a transport failure or one of those statuses. A `429` is different: the server refused the request without applying it, so `createStore()`, `createAuthorizationModel()`, and a transactional `writeTuples()` are sent again after one. A non-transactional `writeTuples()` retries its chunks itself, as [Chunk retries](#chunk-retries) explains.

When the retries run out, you get the last failure: a `Failure` from a client method, or an exception from a helper. A transport failure is a `NetworkException` of kind `NetworkError::Request`. A `429`, `408`, `502`, `503`, or `504` is `NetworkError::Unexpected`, and a `422` is `NetworkError::Timeout`. [Exceptions](Exceptions.md) lists every kind.

A request sent again after a refused answer carries the access token that's current when it's sent, so a long wait can't send an expired client credentials token.

A `401` means the server refused the token before acting on the request, so even a write is safe to send again. The SDK discards the client credentials token, fetches a new one, and resends the request without waiting. It does that at most once for each request, outside the retry budget below, so `httpMaxRetries: 0` doesn't turn it off. A second `401` is the request's failure. The same goes for [a strategy of your own](../Getting%20Started/Authentication.md#an-authentication-strategy-of-your-own) that can renew its token. With a pre-shared key, or a strategy that can't, a `401` is never retried, and neither is one to a chunk sent at the same time as others. [Refused tokens](../Getting%20Started/Authentication.md#refused-tokens) has the details.

## How long the SDK waits

Before it resends a refused request, the SDK waits as long as the server's `Retry-After` header asks, but never more than 30 seconds, whatever the header says. It reads the header's first value, as a whole number of seconds or as an HTTP date. A date in the past means no wait.

Without a readable `Retry-After`, and after a transport failure, your `retryStrategy` decides. The default, `ExponentialBackoffRetryStrategy`, waits 100 milliseconds before the first retry. Each later wait doubles until it reaches 5 seconds, and a random jitter of up to 10% either way keeps clients from retrying in step. With the default three retries, the waits are about 100, 200, and 400 milliseconds.

A strategy of your own decides the waits after a transport failure in its `execute()` method, and the SDK doesn't limit those. Its `getRetryDelay()` sets the wait after a refused answer without `Retry-After`, still capped at 30 seconds.

## Limiting the number of retries

`httpMaxRetries` is how many times one request may be sent again. It defaults to `3`, `null` also means `3`, and values outside 0 to 15 are clamped to that range. Set it to `0` to turn off every retry in this budget, after transport failures too:

```php
use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    httpMaxRetries: 0,
);
```

Transport retries and retries after a refused answer share this one budget, so a request is sent at most `httpMaxRetries` + 1 times in all, four by default. The resend after a `401` comes on top. A custom `retryStrategy` gets the retries left as `max_retries` in its `execute()` config.

Since each wait can last 30 seconds, a request to a server that keeps answering `429` can wait up to `httpMaxRetries` × 30 seconds before it fails, but never more than `httpMaxRetryAfterWait` in all, which is 90 seconds by default. That's fine for a background job. In a web request, it isn't.

## Failing fast in a web request

A visitor won't wait 90 seconds for a page. To keep the retries but shorten the waiting, lower `httpMaxRetryAfterWait`, the most seconds one request may spend waiting before it resends refused answers. When the next wait would take the request's total past that, the SDK stops and returns the refused answer's failure without waiting:

```php
use OpenFGA\Client;

use function OpenFGA\tuple;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    httpMaxRetryAfterWait: 2.0,
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

$result = $client->check(
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'viewer', 'document:roadmap'),
);

if ($result->failed()) {
    error_log('Permission check failed: ' . $result->err()->getMessage());
    http_response_code(503);
    header('Retry-After: 5');
    exit('We could not check your access. Please try again in a moment.');
}

if (true !== $result->unwrap()->getAllowed()) {
    http_response_code(403);
    exit('You do not have access to this document.');
}
```

A few things to know about the limit:

- It covers one API request together with the client credentials token requests made for it, so a busy server and a busy issuer can't add up to more. When a token request would pass it, the call fails with an `AuthenticationException` (`TokenRequestFailed`).
- It doesn't cover a whole SDK call. A call that sends several API requests, such as a helper that reads every page of a listing, gives each one its own limit.
- Waits that add up to exactly the limit are still made. With `Retry-After: 1` and a limit of 2 seconds, the request is sent three times and then fails.
- A wait longer than the limit ends retrying at once. A `Retry-After` of 120 seconds fails the request after one send.
- Transport retries aren't counted and aren't stopped. A dropped connection is still retried up to `httpMaxRetries` times.
- `0` turns off retries after refused answers, and keeps transport retries. A negative value counts as `0`.
- The default is `90.0`, the most that three retries can wait. If you raise `httpMaxRetries` above 3 and want to wait out long `Retry-After` answers every time, raise this limit too.
- `null` sets no limit beyond `httpMaxRetries` and the 30-second cap on each wait. The API request and each token request can then wait that long on their own.

Your background workers can keep the defaults, so they wait out a busy server instead of failing.

## Chunk retries

A non-transactional `writeTuples()`, and the `writes()` helper, splits the write into chunks of `maxTuplesPerChunk` tuples, 100 at most. A chunk is a write, so the client's retries above don't apply to it: `httpMaxRetries` and `httpMaxRetryAfterWait` have no effect on chunks. Instead, the write retries each chunk itself:

- A chunk is sent again only after a `409`, a `429`, or a `5xx` answer. Any other answer fails the chunk at once, except a `401` to a token the SDK can renew when chunks go out one at a time, which gets the chunk sent once more with a new token, and a transport failure is never retried, because the server may have applied the chunk.
- `maxRetries` sets how many times one chunk may be sent again. It defaults to `0`, so a refused chunk fails unless you raise it, and it's limited to 10.
- `retryDelaySeconds` sets the first wait, `1.0` by default, and each later wait doubles, up to 30 seconds. A negative value counts as `0`.
- When the answer carries a readable `Retry-After`, the chunk waits as long as it asks instead, up to 30 seconds.

A transactional `writeTuples()` sends a single request and ignores `maxRetries` and `retryDelaySeconds`. It gets the client's retries after a `429` instead.

[Retry strategies](Concurrency.md#retry-strategies) in the Concurrency guide shows chunk retries in a bulk write, and [Sending chunks concurrently](Concurrency.md#sending-chunks-concurrently) explains how they work when chunks go out together.

## Response limits

To bound what a runaway response can cost you, the SDK reads at most `httpMaxResponseBytes` of a response body, 16 MiB (`16_777_216` bytes) by default. A response whose body, or whose `Content-Length`, is larger fails the call with a `NetworkException` of kind `NetworkError::Unexpected`, and a declared length that's too large fails it before the body is read. The limit also applies to error responses. A value below 1 counts as 1.

Some operations never have a large answer: a check is a few dozen bytes. So the SDK reads at most 1 MiB (`1_048_576` bytes) of the response to these, or `httpMaxResponseBytes` when that's lower:

- `check()` and a single AuthZEN evaluation
- `writeTuples()`, for each request it sends, and `writeAssertions()`
- `createStore()`, `getStore()`, `deleteStore()`, and `createAuthorizationModel()`

You can't raise that limit, and a valid answer never comes near it. A larger one usually means that something other than OpenFGA answered, so check the client's `url`. Every other operation, including `batchCheck()` and AuthZEN batch evaluations, uses `httpMaxResponseBytes` alone.

The limit counts the bytes of the body, and decoding them takes far more memory. JSON made of many small objects decodes to about 50 times its size: on PHP 8.6, a 16 MiB body took about 850 MB. So the default limit doesn't keep such a response to a listing or a read within a `memory_limit` of 128 MB, or even 512 MB, and PHP stops with a fatal error you can't catch. The operations held to 1 MiB need about 75 MB to spare at worst, whatever `httpMaxResponseBytes` is.

To choose `httpMaxResponseBytes`, take your `memory_limit`, subtract what your application already uses at its peak, and divide the rest by 75. That covers the worst case we measured for a whole call, about 60 times the body, with some room to spare. With a `memory_limit` of 128 MB and an application that uses 40 MB, that's a little over 1 MB, so set `httpMaxResponseBytes: 1_000_000`. If your application only checks permissions and writes tuples, the 1 MiB limit already covers it as long as it has those 75 MB, and you can leave the setting alone. The 4 MiB limit in the example below needs about 315 MB to spare. If a limit that low refuses responses you need, ask for smaller pages or raise `memory_limit`. The limit holds for one response, so to bound what a helper gathers over many pages or from a stream, pass `maxItems`, as [Limiting a listing](Helpers.md#limiting-a-listing) shows.

A few other limits are fixed:

- A streamed list of objects answered with `200` is read line by line instead, so `httpMaxResponseBytes` doesn't apply to it. A line over 1 MiB fails with a `SerializationException`.
- A client credentials token response over 1 MiB fails with an `AuthenticationException` of kind `AuthenticationError::TokenInvalid`.
- Error text from the server is cut to 8 KiB before it goes into an exception's message or `context()`, and its control characters are escaped, so a line break reads `%0A`.
- A client credentials token is reused for at most 24 hours, even when the issuer gives it a longer life.
- A non-transactional write sends at most 100 tuples per chunk (`maxTuplesPerChunk`) and at most 20 chunks at once (`maxParallelRequests`). Higher values count as the limit.

The SDK sets no connect or read timeouts of its own. Set them on the PSR-18 client you pass as `httpClient`, for example with Guzzle:

```php
use GuzzleHttp\Client as GuzzleClient;
use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    httpClient: new GuzzleClient(['connect_timeout' => 5, 'timeout' => 30]),
    httpMaxResponseBytes: 4_194_304,
);
```

### Redirects

The client you pass as `httpClient` shouldn't follow redirects either. OpenFGA's API doesn't use them, and a client that follows a `307` or `308` sends the request's body again to wherever the answer points, which can be another host or plain `http`. That body holds your tuples, or your client secret when it's a token request. With redirects off, the `3xx` answer fails the call like any other error status.

Symfony's client follows up to 20 redirects by default, so turn them off:

```php
use OpenFGA\Client;
use Symfony\Component\HttpClient\{HttpClient, Psr18Client};

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    httpClient: new Psr18Client(HttpClient::create(['max_redirects' => 0, 'timeout' => 30])),
);
```

Guzzle 7 and 8 need no setting: their PSR-18 `sendRequest()`, which the SDK calls, always turns redirects off.

When you pass no client and the SDK discovers Symfony's, it turns redirects off itself, from `symfony/http-client` 6.2 on. It never changes the settings of a client you pass, or of any other client it discovers.

## Streamed responses

`streamedListObjects()`, and the `objects()` helper built on it, read the server's answer line by line as it arrives. A stream that goes wrong part-way fails while you iterate it, instead of being read forever:

- After 100 lines in a row without a result, it fails with a `NetworkException` of kind `NetworkError::Unexpected`.
- When it stops sending before it ends, it fails with a `NetworkException` of kind `NetworkError::Request` once a read reports a timeout, or after 100 reads in a row return nothing. A read that blocks waits as long as your HTTP client's read timeout allows, so set one.
- When the server sends an error in the stream, it fails with a `NetworkException` of kind `NetworkError::Unexpected` whose `context()` carries the server's message.

If you stop reading early and drop the stream, the SDK closes the response's body.

The objects you've read before the failure stay yours, so you can tell a short answer from a broken one. With the `$client`, `$storeId`, and `$modelId` from the web request example:

```php
use OpenFGA\Exceptions\{NetworkException, SerializationException};

$stream = $client->streamedListObjects(
    store: $storeId,
    model: $modelId,
    type: 'document',
    relation: 'viewer',
    user: 'user:anne',
)->unwrap();

$documents = [];

try {
    foreach ($stream as $streamed) {
        $documents[] = $streamed->getObject();
    }
} catch (NetworkException | SerializationException $error) {
    error_log('Listed ' . count($documents) . ' documents before the stream failed: ' . $error->getMessage());

    throw $error;
}

echo 'Anne can view ' . count($documents) . " documents\n";
```

A stream the server refuses outright, such as one for a store that doesn't exist, returns a `Failure` before you iterate, so `unwrap()` throws there.

## Related topics

- [Installation](../Getting%20Started/Installation.md#configuring-the-client) lists the other `Client` options.
- [Concurrency](Concurrency.md) covers chunked writes and their retries in depth.
- [Exceptions](Exceptions.md) explains the kind of each failure and what it carries.
- [Observability](Observability.md) shows each attempt of a retried request as its own span, and counts retries in `openfga.retries.total`.
