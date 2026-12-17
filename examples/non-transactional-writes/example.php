<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use Buzz\Client\Curl;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Client;
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\TupleKey;
use Symfony\Component\HttpClient\HttplugClient;

use function OpenFGA\{dsl, model, store};

/*
 * Non-Transactional Writes and Parallel Processing Example
 *
 * This example writes a batch of tuples in chunks, first one chunk at a time
 * and then several at once through an HTTP client that can send asynchronously
 * (Symfony's HttplugClient with guzzlehttp/promises installed).
 */

$url = $_ENV['FGA_API_URL'] ?? getenv('FGA_API_URL') ?: 'http://localhost:8080';

$storeId = null;
$client = null;
$exitCode = 0;

try {
    echo "⚡ Non-Transactional Writes & Parallel Processing Example\n\n";

    // Initialize client
    $client = new Client(
        url: $url,
        httpClient: new Curl(new Psr17Factory),
        httpResponseFactory: new Psr17Factory,
        httpStreamFactory: new Psr17Factory,
        httpRequestFactory: new Psr17Factory,
    );

    // Create workspace
    echo "Setting up workspace...\n";
    $storeId = store(name: 'batch-processing-demo', client: $client);

    $authModel = dsl(client: $client, dsl: '
        model
          schema 1.1
        type user
        type document
          relations
            define viewer: [user]
    ');
    $modelId = model(model: $authModel, client: $client, store: $storeId);

    echo "✅ Workspace ready\n\n";

    // Create a batch of tuple operations
    echo "📝 Creating batch of 50 tuple operations...\n";
    $writes = new TupleKeys([]);

    for ($i = 1; 50 >= $i; ++$i) {
        $writes->add(new TupleKey(
            user: "user:user{$i}",
            relation: 'viewer',
            object: "document:doc{$i}",
        ));
    }

    echo "✅ Created {$writes->count()} tuple operations\n\n";

    // Example 1: Sequential Processing (default)
    echo "🔄 Example 1: Sequential Processing\n";
    $startTime = microtime(true);

    $sequentialResult = $client->writeTuples(
        store: $storeId,
        model: $modelId,
        writes: $writes,
        transactional: false,
        maxParallelRequests: 1,        // Sequential processing
        maxTuplesPerChunk: 10,         // 10 tuples per request
        maxRetries: 2,
        retryDelaySeconds: 0.1,
    )->unwrap();

    $sequentialTime = microtime(true) - $startTime;
    echo "✅ Sequential: {$sequentialResult->getTotalChunks()} chunks, " .
         'Success rate: ' . round($sequentialResult->getSuccessRate() * 100, 1) . '%, ' .
         'Time: ' . round($sequentialTime * 1000) . " ms\n\n";

    // Delete the tuples so the next example can write them again
    $client->writeTuples(
        store: $storeId,
        model: $modelId,
        deletes: $writes,
    )->unwrap();

    // Example 2: Concurrent chunks through an async HTTP client
    echo "⚡ Example 2: Concurrent Chunks (async HTTP client)\n";
    $asyncClient = new Client(
        url: $url,
        httpClient: new HttplugClient,
        httpResponseFactory: new Psr17Factory,
        httpStreamFactory: new Psr17Factory,
        httpRequestFactory: new Psr17Factory,
    );
    $startTime = microtime(true);

    $parallelResult = $asyncClient->writeTuples(
        store: $storeId,
        model: $modelId,
        writes: $writes,
        transactional: false,
        maxParallelRequests: 3,        // Up to 3 chunks in flight at once
        maxTuplesPerChunk: 10,         // 10 tuples per request
        maxRetries: 2,
        retryDelaySeconds: 0.1,
        stopOnFirstError: false,       // Continue processing even if some chunks fail
    )->unwrap();

    $parallelTime = microtime(true) - $startTime;
    echo "✅ Parallel: {$parallelResult->getTotalChunks()} chunks, " .
         'Success rate: ' . round($parallelResult->getSuccessRate() * 100, 1) . '%, ' .
         'Time: ' . round($parallelTime * 1000) . " ms\n";
    echo "   Sending 3 chunks at once saves round trips, so the gain grows with the server's latency\n\n";

    // Example 3: Error Handling with Partial Success
    echo "🎯 Example 3: Partial Success Handling\n";

    // The model has no owner relation, so the server refuses the chunk holding Grace's tuple.
    // A 400 isn't retried: only 409, 429, and 5xx answers are.
    $mixedWrites = new TupleKeys([
        new TupleKey('user:erin', 'viewer', 'document:handbook'),
        new TupleKey('user:frank', 'viewer', 'document:handbook'),
        new TupleKey('user:grace', 'owner', 'document:handbook'),
    ]);

    $mixedResult = $client->writeTuples(
        store: $storeId,
        model: $modelId,
        writes: $mixedWrites,
        transactional: false,
        maxParallelRequests: 2,
        maxTuplesPerChunk: 2,
        maxRetries: 3,
        retryDelaySeconds: 0.05,
        stopOnFirstError: false,       // Allow partial success
    )->unwrap();

    if ($mixedResult->isPartialSuccess() && 1 === $mixedResult->getFailedChunks()) {
        echo "✅ The write went on after a refused chunk: {$mixedResult->getSuccessfulChunks()} of " .
             "{$mixedResult->getTotalChunks()} chunks written\n";

        foreach ($mixedResult->getErrors() as $error) {
            echo "⚠️  Refused chunk: {$error->getMessage()}\n";
        }
    } else {
        echo "❌ Expected the server to refuse 1 of {$mixedResult->getTotalChunks()} chunks, " .
             "but {$mixedResult->getFailedChunks()} failed\n";
    }

    echo "\n";

    echo "✨ Non-transactional writes demonstration complete!\n\n";

    echo "🎯 Key Benefits:\n";
    echo "   • Concurrent chunks through an async HTTP client (HTTPlug HttpAsyncClient)\n";
    echo "   • Up to 20 chunks in flight at once\n";
    echo "   • Retries a chunk refused with 409, 429, or 5xx, doubling the wait each time\n";
    echo "   • Partial success: the chunks the server accepted stay written\n\n";

    echo "⚙️  Configuration Options:\n";
    echo "   • maxParallelRequests: Chunks sent at once with an async HTTP client\n";
    echo "   • maxTuplesPerChunk: Tuples in each request (at most 100)\n";
    echo "   • stopOnFirstError: Choose fail-fast vs partial success\n";
    echo "   • maxRetries: Retries for each refused chunk (0 by default, at most 10)\n";
} catch (Throwable $e) {
    echo '❌ Error: ' . $e->getMessage() . "\n";
    echo "💡 Make sure OpenFGA is running on {$url}\n";
    echo '   You can start it with: docker run -p 8080:8080 openfga/openfga run' . "\n";

    $exitCode = 1;
} finally {
    // Clean up the store regardless of success or failure
    if (null !== $storeId && null !== $client) {
        try {
            echo "\n🧹 Cleaning up...\n";
            $client->deleteStore(store: $storeId);
            echo "✅ Store deleted successfully\n";
        } catch (Throwable $cleanupError) {
            echo '⚠️  Failed to delete store: ' . $cleanupError->getMessage() . "\n";
        }
    }

    exit($exitCode);
}
