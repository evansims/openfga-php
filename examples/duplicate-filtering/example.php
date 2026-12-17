<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use Buzz\Client\Curl;
use Nyholm\Psr7\Factory\Psr17Factory;
use OpenFGA\Client;
use OpenFGA\Exceptions\{NetworkError, NetworkException};
use OpenFGA\Models\Enums\{OnDuplicateWrites, OnMissingDeletes};

use function OpenFGA\{dsl, model, read, store, tuple, tuples, write};

/*
 * Duplicate Filtering Example
 *
 * A write can repeat a tuple in three ways, and each is handled differently:
 * - A tuple listed twice in one request: the SDK sends it once, because the server refuses the repeat.
 * - A tuple both written and deleted in one request: the SDK only deletes it.
 * - A tuple already stored, or a delete of one that isn't: the server refuses the write,
 *   unless you pass OnDuplicateWrites::IGNORE or OnMissingDeletes::IGNORE.
 */

/**
 * Lists the tuples stored on an object, such as "user:anne reader", in a stable order.
 *
 * @param  Client       $client
 * @param  string       $storeId
 * @param  string       $object
 * @return list<string>
 */
function storedOn(Client $client, string $storeId, string $object): array
{
    $stored = [];

    foreach (read(client: $client, store: $storeId, tuple: tuple(user: '', relation: '', object: $object)) as $tuple) {
        $stored[] = "{$tuple->getUser()} {$tuple->getRelation()}";
    }

    sort($stored);

    return $stored;
}

$url = $_ENV['FGA_API_URL'] ?? getenv('FGA_API_URL') ?: 'http://localhost:8080';

$storeId = null;
$client = null;
$exitCode = 0;

try {
    echo "🔍 OpenFGA Duplicate Filtering Example\n\n";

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
    $storeId = store(name: 'duplicate-filtering-demo', client: $client);

    // Define authorization model
    $authModel = dsl(client: $client, dsl: '
        model
          schema 1.1
        type user
        type document
          relations
            define reader: [user]
            define editor: [user]
            define viewer: [user]
            define owner: [user]
    ');
    $modelId = model(model: $authModel, client: $client, store: $storeId);

    echo "✅ Workspace ready\n\n";

    // Example 1: Repeats within one request
    echo "1️⃣ Example 1: A tuple listed twice in one request\n";
    echo "Writing 5 tuples, 2 of them repeats...\n";

    $writes = tuples(
        tuple('user:anne', 'reader', 'document:budget'),
        tuple('user:bob', 'editor', 'document:budget'),
        tuple('user:anne', 'reader', 'document:budget'), // repeat: the SDK drops it
        tuple('user:charlie', 'viewer', 'document:budget'),
        tuple('user:bob', 'editor', 'document:budget'), // repeat: the SDK drops it
    );

    // The server refuses a request that lists a tuple twice, so the SDK sends the 3 unique tuples
    $client->writeTuples(
        store: $storeId,
        model: $modelId,
        writes: $writes,
    )->unwrap();

    $stored = storedOn($client, $storeId, 'document:budget');
    echo ['user:anne reader', 'user:bob editor', 'user:charlie viewer'] === $stored
        ? '✅ Stored the 3 unique tuples: ' . implode(', ', $stored) . "\n\n"
        : '❌ Expected 3 tuples, found: ' . implode(', ', $stored) . "\n\n";

    // Example 2: Tuples that are already stored
    echo "2️⃣ Example 2: A tuple that's already stored\n";

    // By default, the server refuses to write a tuple it already stores
    $again = $client->writeTuples(
        store: $storeId,
        model: $modelId,
        writes: tuples(tuple('user:anne', 'reader', 'document:budget')),
    );

    $refused = $again->failed()
        && $again->err() instanceof NetworkException
        && NetworkError::Invalid === $again->err()->kind();

    echo $refused
        ? "✅ Without IGNORE, the server refused Anne's tuple: {$again->err()->getMessage()}\n"
        : "❌ Expected the server to refuse Anne's tuple with a 400\n";

    echo "Writing and deleting in one request, with IGNORE...\n";

    $writes = tuples(
        tuple('user:anne', 'reader', 'document:budget'),
        tuple('user:bob', 'editor', 'document:budget'),
        tuple('user:charlie', 'viewer', 'document:budget'),
    );

    $deletes = tuples(
        tuple('user:bob', 'editor', 'document:budget'),
        tuple('user:david', 'owner', 'document:old-file'),
    );

    // Bob is in both lists, so the SDK drops his write and deletes his tuple.
    // Anne and Charlie are already stored, so OnDuplicateWrites::IGNORE skips them.
    // David's tuple was never written, so OnMissingDeletes::IGNORE skips its delete.
    $client->writeTuples(
        store: $storeId,
        model: $modelId,
        writes: $writes,
        deletes: $deletes,
        onDuplicateWrites: OnDuplicateWrites::IGNORE,
        onMissingDeletes: OnMissingDeletes::IGNORE,
    )->unwrap();

    $stored = storedOn($client, $storeId, 'document:budget');
    echo ['user:anne reader', 'user:charlie viewer'] === $stored
        ? '✅ Bob was deleted and nothing else changed: ' . implode(', ', $stored) . "\n\n"
        : '❌ Expected only Anne and Charlie, found: ' . implode(', ', $stored) . "\n\n";

    // Example 3: The write() helper drops repeats too
    echo "3️⃣ Example 3: Repeats in a larger batch\n";

    $batchTuples = [];

    for ($i = 1; 10 >= $i; $i++) {
        $batchTuples[] = tuple("user:user{$i}", 'reader', 'document:report');

        if (0 === $i % 3) {
            $batchTuples[] = tuple("user:user{$i}", 'reader', 'document:report');
        }
    }

    echo 'Writing ' . count($batchTuples) . " tuples, 3 of them repeats...\n";

    write(
        client: $client,
        store: $storeId,
        model: $modelId,
        tuples: tuples(...$batchTuples),
    );

    $stored = storedOn($client, $storeId, 'document:report');
    echo 10 === count($stored)
        ? "✅ Stored the 10 unique tuples\n\n"
        : '❌ Expected 10 tuples, found ' . count($stored) . "\n\n";

    echo "✨ Duplicate filtering demonstration complete!\n\n";

    echo "🎯 Key Takeaways:\n";
    echo "   • The SDK sends a tuple repeated within one request once, since the server refuses repeats\n";
    echo "   • A tuple both written and deleted in one request is only deleted\n";
    echo "   • The server refuses a tuple it already stores, and a delete of one it doesn't\n";
    echo "   • OnDuplicateWrites::IGNORE and OnMissingDeletes::IGNORE skip those instead\n";
    echo "   • IGNORE skips a stored tuple only when its condition matches\n";
} catch (Throwable $e) {
    echo '❌ Error: ' . $e->getMessage() . "\n";
    echo "💡 Make sure OpenFGA is running on {$url}\n";
    echo "   You can start it with: docker run -p 8080:8080 openfga/openfga run\n";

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
