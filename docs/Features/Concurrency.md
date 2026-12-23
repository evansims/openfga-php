Writing thousands of relationship tuples one request at a time is slow. This guide shows you how the OpenFGA PHP SDK splits large writes into chunks, how to send those chunks concurrently, and how to keep a bulk write reliable when some chunks fail.

## Prerequisites

The examples in this guide assume this setup:

[Snippet](../../examples/snippets/concurrency-setup.php)

## Quickstart

Split a large write into chunks and send several at once. Chunks only go out together when your HTTP client can send asynchronously, so this example gives the SDK Symfony's `HttplugClient`; see [Sending chunks concurrently](#sending-chunks-concurrently) for what it needs and the other clients that work:

[Snippet](../../examples/snippets/concurrency-parallel.php#parallelism)

## How chunks are sent

A non-transactional write splits your tuples into chunks of `maxTuplesPerChunk`, at most 100 each. The SDK doesn't use Fibers or threads to run those chunks in parallel. It sends up to `maxParallelRequests` chunks at once only when your PSR-18 client also implements HTTPlug's `HttpAsyncClient` and can send asynchronously. With any other client, the chunks go out one after another.

A transactional write always sends a single request, so `maxParallelRequests` doesn't apply to it.

## Bulk write operations

Use the `writes` helper or the `writeTuples` method with `transactional: false` to write a large set of tuples in chunks. The helper throws when the write fails:

[Snippet](../../examples/snippets/concurrency-bulk-basic.php#helper)

The method returns a `Success` or a `Failure` instead:

[Snippet](../../examples/snippets/concurrency-bulk-basic.php#api)

### Configuration options

Both take the same options for writes, deletes, chunking, and retries:

[Snippet](../../examples/snippets/concurrency-bulk-config.php#config)

## Sending chunks concurrently

When your HTTP client can send asynchronously, a write of 1,000 tuples in chunks of 50 takes roughly the time of 4 round trips with `maxParallelRequests: 5`, instead of 20. The SDK hands each group of chunks to your HTTP client at once, so `maxParallelRequests` is the most requests the server sees from you at a time. The SDK limits it to 20, and treats higher values as 20. Two clients work out of the box:

- Guzzle 7 through `php-http/guzzle7-adapter` (`Http\Adapter\Guzzle7\Client`)
- Symfony's `HttplugClient`, which needs `php-http/httplug` and `guzzlehttp/promises` to send asynchronously. Without `guzzlehttp/promises` it still works, but sends each group's requests one at a time: chunks still go in groups of `maxParallelRequests`, and `stopOnFirstError` is checked between groups.

Your HTTP client can also hold requests back. Symfony's HttpClient opens at most 6 connections to one host unless you raise `maxHostConnections`, so with more than 6 chunks in a group, the rest wait for a free connection.

Give the client to `Client`, then write as usual:

```php
use OpenFGA\Client;
use Symfony\Component\HttpClient\{HttpClient, HttplugClient};

use function OpenFGA\{tuple, tuples, writes};

// composer require symfony/http-client php-http/httplug guzzlehttp/promises
$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    httpClient: new HttplugClient(HttpClient::create(maxHostConnections: 10)),
);

$teamRoster = [
    'anne' => 'platform',
    'bob' => 'payments',
    'charlie' => 'platform',
    // ... thousands more from your HR system
];

$memberships = [];

foreach ($teamRoster as $employeeId => $teamId) {
    $memberships[] = tuple("user:{$employeeId}", 'member', "team:{$teamId}");
}

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: tuples(...$memberships),
    maxTuplesPerChunk: 50,
    maxParallelRequests: 10,
    maxRetries: 3,
);

echo "Wrote {$result->getSuccessfulChunks()} of {$result->getTotalChunks()} chunks\n";
```

A few things behave differently from a write sent one chunk at a time:

- **Groups:** the SDK sends up to `maxParallelRequests` chunks, waits for all of them, then sends the next group.
- **Retries:** a chunk refused with 409, 429, or 5xx goes out again in a later group, after the longest wait any refused chunk in its group asked for. Chunks that succeeded are never resent.
- **`stopOnFirstError`:** chunks already in flight finish and are reported, but no new group starts.
- **Results:** errors and counts are reported in chunk order, whatever order the responses arrive in, and `getLastRequest()` and `getLastResponse()` hold the last chunk's.
- **Telemetry:** every chunk gets its own span, but a group's spans close when the whole group settles, so each span's duration is the group's.

### Choosing a parallelism level

More parallel requests finish a large write sooner, but they also put more load on the server and its database at once. OpenFGA doesn't refuse writes for coming too fast: v1.23.1 has no rate-limit setting, and its throttling settings, such as `--check-dispatch-throttling-enabled`, apply only to Check, ListObjects, and ListUsers queries. A `429` comes from something in front of the server instead, such as an API gateway or a hosted service with request quotas. Start low, such as 2 to 5, and raise the value while you watch for refused chunks and slower responses. Give `maxRetries` a value above its default of 0 when you raise it, so a chunk refused with `409`, `429`, or `5xx` is retried instead of failing.

## Error handling and resilience

### Partial success handling

A non-transactional write keeps going when some chunks fail. You get the response as long as the server confirmed at least one chunk, and it tells you which chunks failed. When no chunk was confirmed, `writes()` throws and `writeTuples` returns a `Failure`. A failure to get an access token part-way through also fails the whole write, even though earlier chunks may already have been written:

```php
use function OpenFGA\{tuple, tuples, writes};

$documentShares = tuples(
    tuple('user:anne', 'viewer', 'document:roadmap'),
    tuple('user:bob', 'editor', 'document:roadmap'),
    tuple('user:charlie', 'viewer', 'document:budget'),
);

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $documentShares,
    maxTuplesPerChunk: 1,
    maxRetries: 3, // Retry chunks the server answered with 409, 429, or 5xx
    stopOnFirstError: false, // Keep sending the remaining chunks after a failure
);

if ($result->isPartialSuccess()) {
    echo "{$result->getFailedChunks()} of {$result->getTotalChunks()} chunks failed\n";

    foreach ($result->getErrors() as $error) {
        error_log('Chunk failed: ' . $error->getMessage());
    }
} else {
    echo "All {$result->getTotalChunks()} chunks written\n";
}
```

Only `getTotalOperations()` counts tuples: it's the number of tuples in the whole write. The other counts are per chunk, and `getSuccessRate()` is the share of chunks the server confirmed.

### Running an import again

The server refuses a chunk that writes a tuple it already stores, so running the same import twice fails every chunk the first run wrote. Pass `onDuplicateWrites: OnDuplicateWrites::IGNORE` to skip those tuples instead. A tuple stored with a different condition still fails. `onMissingDeletes: OnMissingDeletes::IGNORE` does the same for deletes of tuples that are already gone:

```php
use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes};

use function OpenFGA\{tuple, tuples, writes};

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: tuples(
        tuple('user:anne', 'viewer', 'document:roadmap'),
        tuple('user:bob', 'editor', 'document:roadmap'),
    ),
    deletes: tuples(
        tuple('user:dave', 'viewer', 'document:roadmap'),
    ),
    onDuplicateWrites: OnDuplicateWrites::IGNORE,
    onMissingDeletes: OnMissingDeletes::IGNORE,
);

echo $result->isCompleteSuccess() ? "Import is up to date\n" : "Some chunks failed\n";
```

### Retry strategies

A chunk is a write, so the SDK sends it again only when the server answered and asked for another try: `409`, `429`, or a `5xx` status. Any other answer, such as a `400` for a tuple that already exists, fails the chunk at once. A connection failure is never retried either, because the server may have applied the chunk before the connection dropped. These chunk retries are the only ones a chunk gets: the client's own [retry settings](Retries.md), such as `httpMaxRetries`, don't apply to it. The one exception is a `401` to a token the SDK can renew, such as a client credentials token: when chunks go out one at a time, each refused chunk is [sent once more with a new token](../Getting%20Started/Authentication.md#refused-tokens). If your HTTP client suspends the current Fiber while it waits for that token, two Fibers refused at the same moment can each fetch one.

`maxRetries` defaults to 0 and is limited to 10, and no wait is longer than 30 seconds. When the server's answer carries a readable `Retry-After` header, the chunk waits as long as it asks instead of the doubling delay:

```php
use function OpenFGA\{tuple, tuples, writes};

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: tuples(
        tuple('user:anne', 'viewer', 'document:roadmap'),
        tuple('user:bob', 'viewer', 'document:roadmap'),
    ),
    maxRetries: 3, // Retry up to 3 times (at most 10)
    retryDelaySeconds: 1.0, // Start with 1 second delay (at most 30)
);

// Without Retry-After, the SDK uses exponential backoff, capped at 30 seconds per wait:
// - First retry: 1 second delay
// - Second retry: 2 second delay
// - Third retry: 4 second delay
// With Retry-After, each wait is what the server asks, capped at 30 seconds.
```

## Async runtimes

Every SDK call returns its result directly, so it runs to completion before your code continues. In an event loop such as ReactPHP's, nothing else on the loop runs while a write is in progress, and wrapping the call in a promise doesn't change that. Inside a write, the only concurrency comes from an async HTTP client, as [Sending chunks concurrently](#sending-chunks-concurrently) describes.

The values you set with `context()` are kept per Fiber. Coroutine runtimes whose coroutines aren't Fibers share one context, so pass `client`, `store`, and `model` to the helpers explicitly there.

## Large imports

### Writing in batches

`writes()` needs every tuple in memory at once. For millions of tuples, read your source in batches and write each batch:

```php
use function OpenFGA\{tuple, tuples, writes};

/**
 * @param iterable<array{employee: string, team: string}> $rows
 */
function importMemberships(iterable $rows, int $batchSize = 10_000): Generator
{
    $batch = [];

    foreach ($rows as $row) {
        $batch[] = tuple("user:{$row['employee']}", 'member', "team:{$row['team']}");

        if (count($batch) === $batchSize) {
            yield tuples(...$batch);
            $batch = [];
        }
    }

    if ($batch !== []) {
        yield tuples(...$batch);
    }
}

// In a real import, $rows comes from your database or HR system
$rows = (function (): Generator {
    foreach (range(1, 25_000) as $employee) {
        yield ['employee' => "employee-{$employee}", 'team' => 'team-' . ($employee % 40)];
    }
})();

$written = 0;

foreach (importMemberships($rows) as $batch) {
    $result = writes(
        client: $client,
        store: $storeId,
        model: $modelId,
        writes: $batch,
        maxParallelRequests: 5,
        maxRetries: 3,
    );

    $written += $result->getTotalOperations();
    echo "Sent {$written} tuples, {$result->getFailedChunks()} chunks failed in this batch\n";
}
```

### Logging results

Log each bulk write's counts, and every chunk's error, so you can find and resend what failed. A chunk error's `getMessage()` only names the status, so this also logs the server's explanation, as [What an exception carries](Exceptions.md#what-an-exception-carries) describes:

```php
use OpenFGA\Exceptions\NetworkException;
use OpenFGA\Responses\WriteTuplesResponseInterface;
use Psr\Log\LoggerInterface;

function logBulkWrite(LoggerInterface $logger, WriteTuplesResponseInterface $result): void
{
    $logger->info('Bulk write completed', [
        'total_operations' => $result->getTotalOperations(),
        'successful_chunks' => $result->getSuccessfulChunks(),
        'failed_chunks' => $result->getFailedChunks(),
    ]);

    foreach ($result->getErrors() as $error) {
        $serverMessage = $error instanceof NetworkException ? $error->context()['error'] ?? null : null;

        $logger->error('Chunk failed', [
            'error' => $error->getMessage(),
            'server_message' => $serverMessage,
            'exception' => $error,
        ]);
    }
}
```

## Best practices

- **Set `maxRetries`.** Its default is 0, so without it a throttled chunk fails at once.
- **Make imports repeatable.** Use `OnDuplicateWrites::IGNORE` and `OnMissingDeletes::IGNORE` so a second run doesn't fail on what the first one wrote.
- **Check the result.** A write that returns has written at least one chunk, not all of them, so read `getFailedChunks()` or `isCompleteSuccess()`.

## Related topics

- [Tuples](../Essentials/Tuples.md) covers writing and deleting single tuples.
- [Helpers](Helpers.md) lists every option of `writes()`.
- [Observability](Observability.md) shows how to trace the requests a write sends.
- [Retries and limits](Retries.md) explains the client's own retries and how they differ from chunk retries.
