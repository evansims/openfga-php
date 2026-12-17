Writing thousands of relationship tuples one request at a time is slow. This guide shows you how the OpenFGA PHP SDK splits large writes into chunks, how to send those chunks concurrently, and how to keep a bulk write reliable when some chunks fail.

## Prerequisites

All examples in this guide assume you have the following setup:

[Snippet](../../examples/snippets/concurrency-setup.php)

With this setup established, the examples below focus on the concurrency features without repetitive boilerplate.

## Quickstart

Split a large write into chunks and send several at once. Chunks only go out together when your HTTP client can send asynchronously, so this example gives the SDK Symfony's `HttplugClient`; see [Sending chunks concurrently](#sending-chunks-concurrently) for what it needs and the other clients that work:

[Snippet](../../examples/snippets/concurrency-parallel.php#parallelism)

## Core concepts

### Why concurrency matters

When managing thousands or millions of authorization tuples, sequential processing becomes a bottleneck. The SDK's concurrency features let you:

- **Reduce latency** by processing multiple operations simultaneously
- **Maximize throughput** with configurable parallelism levels
- **Handle failures gracefully** without losing successful operations
- **Scale efficiently** while respecting API rate limits

### How chunks are sent

A non-transactional write splits your tuples into chunks of `maxTuplesPerChunk`. The SDK doesn't use Fibers or threads to run those chunks in parallel. It sends up to `maxParallelRequests` chunks at once only when your PSR-18 client also implements HTTPlug's `HttpAsyncClient` and can send asynchronously. With a client that can't send asynchronously, the chunks go out one after another; for Symfony's `HttplugClient` without `guzzlehttp/promises`, see [Sending chunks concurrently](#sending-chunks-concurrently).

## Bulk write operations

Use the `writes` helper function or `writeTuples` method to process large sets of tuple operations efficiently:

[Snippet](../../examples/snippets/concurrency-bulk-basic.php#helper)

[Snippet](../../examples/snippets/concurrency-bulk-basic.php#api)

### Configuration options

Fine-tune bulk write behavior for your specific needs:

[Snippet](../../examples/snippets/concurrency-bulk-config.php#config)

## Sending chunks concurrently

When your HTTP client can send asynchronously, a write of 1,000 tuples in chunks of 50 takes roughly the time of 4 round trips with `maxParallelRequests: 5`, instead of 20. Every request in a group is in flight at the same time (over HTTP/1.1, each on its own connection), so `maxParallelRequests` is how many requests the server sees from you at once, and the SDK limits it to 20. Values above 20 are treated as 20. Two clients work out of the box:

- Guzzle 7 through `php-http/guzzle7-adapter` (`Http\Adapter\Guzzle7\Client`)
- Symfony's `HttplugClient`, which needs `php-http/httplug` and `guzzlehttp/promises` to send asynchronously. Without `guzzlehttp/promises` it still works, but sends each group's requests one at a time: chunks still go in groups of `maxParallelRequests`, and `stopOnFirstError` is checked between groups

Give the client to `Client`, then write as usual:

```php
use OpenFGA\Client;
use Symfony\Component\HttpClient\HttplugClient;

use function OpenFGA\{tuple, tuples, writes};

// composer require symfony/http-client php-http/httplug guzzlehttp/promises
$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
    httpClient: new HttplugClient(),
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
    maxParallelRequests: 5,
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

Transactional writes always send a single request, so `maxParallelRequests` doesn't apply to them.

## Parallel processing patterns

The examples in the rest of this guide assume `$client` was built with an async HTTP client, as in [Sending chunks concurrently](#sending-chunks-concurrently). With a client that can't send asynchronously, the chunks go out one after another; that section also covers Symfony's `HttplugClient` without `guzzlehttp/promises`.

### Optimal parallelism levels

Choose parallelism based on your infrastructure and requirements:

```php
use function OpenFGA\{tuple, tuples, writes};

// Conservative: Good for shared environments
$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $tuplesToWrite,
    maxParallelRequests: 3
);

// Moderate: Balanced performance
$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $tuplesToWrite,
    maxParallelRequests: 5
);

// Aggressive: Maximum throughput
$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $tuplesToWrite,
    maxParallelRequests: 10
);
```

## Error handling and resilience

### Partial success handling

In non-transactional mode (which the `writes` helper always uses) the SDK will continue processing even when some operations fail. You get the response as long as the server confirmed at least one chunk. When no chunk was confirmed, `writes()` throws and `writeTuples` returns a `Failure`. An authentication failure part-way through is also a failure, even though earlier chunks may already have been written:

```php
use function OpenFGA\{tuple, tuples, writes};

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $tuplesToWrite,
    maxRetries: 3, // Retry chunks the server answered with 409, 429, or 5xx
    stopOnFirstError: false // Don't stop on first failure
);

if ($result->hasErrors()) {
    echo "Completed with {$result->getFailedChunks()} failed chunks\n";
    echo "Successfully processed: {$result->getSuccessfulOperations()} tuples\n";

    foreach ($result->getErrors() as $error) {
        error_log("Chunk failed: " . $error->getMessage());
    }
}
```

### Retry strategies

A chunk is a write, so the SDK sends it again only when the server answered and asked for another try: `409`, `429`, or a `5xx` status. Any other answer, such as a `400` for a tuple that already exists, fails the chunk at once. A connection failure is never retried either, because the server may have applied the chunk before the connection dropped. `maxRetries` is limited to 10, and no wait is longer than 30 seconds. When the server's answer carries a readable `Retry-After` header, the chunk waits as long as it asks instead of the doubling delay:

```php
use function OpenFGA\{tuple, tuples, writes};

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $tuplesToWrite,
    maxRetries: 3, // Retry up to 3 times (at most 10)
    retryDelaySeconds: 1.0, // Start with 1 second delay (at most 30)
    maxParallelRequests: 5
);

// Without Retry-After, the SDK uses exponential backoff, capped at 30 seconds per wait:
// - First retry: 1 second delay
// - Second retry: 2 second delay
// - Third retry: 4 second delay
// With Retry-After, each wait is what the server asks, capped at 30 seconds.
```

## Integration with async frameworks

### Using with ReactPHP

SDK calls return once their requests finish, so they block the event loop while they run. You can still call them from async frameworks:

```php
use function OpenFGA\{tuple, tuples, writes};

use React\EventLoop\Loop;
use React\Promise\Promise;

// Wrap SDK calls in promises
function batchTuplesAsync($client, $storeId, $modelId, $writes, $deletes, $options = []) {
    return new Promise(function ($resolve, $reject) use ($client, $storeId, $modelId, $writes, $deletes, $options) {
        Loop::futureTick(function () use ($resolve, $reject, $client, $storeId, $modelId, $writes, $deletes, $options) {
            try {
                $result = writes(
                    client: $client,
                    store: $storeId,
                    model: $modelId,
                    writes: $writes,
                    deletes: $deletes,
                    maxParallelRequests: $options['maxParallelRequests'] ?? 1
                );
                $resolve($result);
            } catch (\Exception $e) {
                $reject($e);
            }
        });
    });
}

// Use in async context
batchTuplesAsync($client, $storeId, $modelId, $writes, $deletes, ['maxParallelRequests' => 10])
    ->then(function ($result) {
        echo "Batch completed: {$result->getSuccessfulOperations()} operations\n";
    })
    ->catch(function ($error) {
        echo "Batch failed: {$error->getMessage()}\n";
    });
```

### Using with Swoole

Integrate with Swoole coroutines:

```php
use Swoole\Coroutine;
use function OpenFGA\writes;

Coroutine\run(function () use ($client, $storeId, $modelId, $tuplesToWrite) {
    $result = Coroutine::create(function () use ($client, $storeId, $modelId, $tuplesToWrite) {
        return writes(
            client: $client,
            store: $storeId,
            model: $modelId,
            writes: $tuplesToWrite,
            maxParallelRequests: 10
        );
    });

    echo "Processed in coroutine: {$result->getTotalOperations()} tuples\n";
});
```

## Performance optimization

### Chunk size optimization

Find the optimal chunk size for your use case:

```php
use function OpenFGA\{tuple, tuples, writes};

// Generate test tuples
$testTuples = [];
for ($i = 0; $i < 1000; $i++) {
    $testTuples[] = tuple("user:test_{$i}", 'member', 'org:acme');
}
$tuplesToWrite = tuples(...$testTuples);

// Test different chunk sizes
$chunkSizes = [10, 25, 50, 75, 100];
$results = [];

foreach ($chunkSizes as $chunkSize) {
    $start = microtime(true);

    $result = writes(
        client: $client,
        store: $storeId,
        model: $modelId,
        writes: $tuplesToWrite,
        maxTuplesPerChunk: $chunkSize,
        maxParallelRequests: 5
    );

    $duration = microtime(true) - $start;
    $throughput = count($testTuples) / $duration;

    $results[$chunkSize] = [
        'duration' => $duration,
        'throughput' => $throughput,
        'chunks' => $result->getTotalChunks(),
    ];
}

// Find optimal chunk size
$optimal = array_reduce(array_keys($results), function ($carry, $size) use ($results) {
    return $results[$size]['throughput'] > $results[$carry]['throughput'] ? $size : $carry;
}, array_key_first($results));

echo "Optimal chunk size: {$optimal} (throughput: {$results[$optimal]['throughput']} tuples/sec)\n";
```

### Memory management

Handle large datasets efficiently:

```php
use function OpenFGA\{tuple, tuples, writes};

// Process large datasets in chunks to manage memory
function processLargeTupleSet($client, $storeId, $modelId, $totalTuples) {
    $batchSize = 10000;  // Process 10k at a time
    $processed = 0;

    while ($processed < $totalTuples) {
        // Generate batch (in real app, fetch from database)
        $batchTuples = [];
        $remaining = min($batchSize, $totalTuples - $processed);

        for ($i = 0; $i < $remaining; $i++) {
            $batchTuples[] = tuple(
                "user:" . ($processed + $i),
                'member',
                'org:acme'
            );
        }

        $tuplesToWrite = tuples(...$batchTuples);

        // Process batch with high parallelism
        $result = writes(
            client: $client,
            store: $storeId,
            model: $modelId,
            writes: $tuplesToWrite,
            maxParallelRequests: 10,
            maxTuplesPerChunk: 100
        );

        $processed += $remaining;
        echo "Processed: {$processed}/{$totalTuples}\n";

        // Allow garbage collection between batches
        unset($batchTuples, $tuplesToWrite, $result);
    }
}
```

## Monitoring and debugging

### Performance metrics

Track performance metrics for optimization:

```php
use function OpenFGA\{tuple, tuples, writes};

// Note: This is an example helper class and not part of the SDK.
class BatchMetrics {
    public static function track($client, $storeId, $modelId, $tuplesToWrite, $options) {
        $start = microtime(true);
        $startMemory = memory_get_usage(true);

        $result = writes(
            client: $client,
            store: $storeId,
            model: $modelId,
            writes: $tuplesToWrite,
            maxParallelRequests: $options['parallelism'] ?? 1
        );

        $duration = microtime(true) - $start;
        $memoryUsed = memory_get_usage(true) - $startMemory;

        return [
            'duration' => $duration,
            'throughput' => count($tuplesToWrite) / $duration,
            'memory_mb' => $memoryUsed / 1024 / 1024,
            'chunks' => $result->getTotalChunks(),
            'failures' => $result->getFailedChunks(),
            'efficiency' => $result->getSuccessfulOperations() / count($tuplesToWrite),
        ];
    }
}

// Use metrics to compare strategies
$metrics = BatchMetrics::track($client, $storeId, $modelId, $tuplesToWrite, ['parallelism' => 10]);
echo "Throughput: {$metrics['throughput']} tuples/sec\n";
echo "Memory usage: {$metrics['memory_mb']} MB\n";
echo "Efficiency: " . ($metrics['efficiency'] * 100) . "%\n";
```

### Debug logging

Enable detailed logging for troubleshooting:

```php
use Psr\Log\LoggerInterface;

// Note: This is an example helper class and not part of the SDK.
class BatchLogger {
    private LoggerInterface $logger;

    public function logBatchOperation($result) {
        $this->logger->info('Batch operation completed', [
            'total_operations' => $result->getTotalOperations(),
            'successful_chunks' => $result->getSuccessfulChunks(),
            'failed_chunks' => $result->getFailedChunks(),
            'duration' => $result->getDuration(),
        ]);

        if ($result->hasErrors()) {
            foreach ($result->getErrors() as $error) {
                $this->logger->error('Chunk failed', [
                    'error' => $error->getMessage(),
                    'code' => $error->getCode(),
                ]);
            }
        }
    }
}
```

## Best practices

### 1. Start conservative, scale up

Begin with lower parallelism and increase based on monitoring:

```php
use function OpenFGA\{tuple, tuples, writes};

// Development environment
$parallelism = 2;

// Staging environment
$parallelism = 5;

// Production (after load testing)
$parallelism = 10;
```

### 2. Handle rate limits gracefully

Implement backoff when hitting rate limits:

```php
$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $tuplesToWrite,
    maxParallelRequests: 5,
    maxRetries: 5, // More retries for rate limits
    retryDelaySeconds: 2.0, // Longer initial delay
    stopOnFirstError: false // Continue on error
);
```

### 3. Monitor resource usage

Keep an eye on system resources:

```php
use function OpenFGA\{tuple, tuples, writes};

// Monitor CPU and memory during batch operations
$cpuBefore = sys_getloadavg()[0];
$memBefore = memory_get_usage(true);

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $writes,
    deletes: $deletes,
    maxParallelRequests: 10
);

$cpuAfter = sys_getloadavg()[0];
$memAfter = memory_get_usage(true);

echo "CPU load increase: " . ($cpuAfter - $cpuBefore) . "\n";
echo "Memory increase: " . (($memAfter - $memBefore) / 1024 / 1024) . " MB\n";
```

### 4. Use appropriate chunk sizes

Balance between API limits and efficiency:

- **Small chunks (10-25)**: Lower latency per request, more overhead
- **Medium chunks (50)**: Good balance for most use cases
- **Large chunks (75-100)**: Maximum efficiency, higher latency per request

### 5. Implement circuit breakers

Protect against cascading failures:

```php
use function OpenFGA\{tuple, tuples, writes};

// Note: This is an example helper class and not part of the SDK.
class BatchCircuitBreaker {
    private int $failures = 0;
    private int $threshold = 5;
    private bool $open = false;

    public function executeBatch($client, $storeId, $modelId, $tuplesToWrite) {
        if ($this->open) {
            throw new \RuntimeException('Circuit breaker is open');
        }

        try {
            $result = writes(
                client: $client,
                store: $storeId,
                model: $modelId,
                writes: $tuplesToWrite
            );
            $this->failures = 0; // Reset on success
            return $result;
        } catch (\Exception $e) {
            $this->failures++;
            if ($this->failures >= $this->threshold) {
                $this->open = true;
            }
            throw $e;
        }
    }
}
```
