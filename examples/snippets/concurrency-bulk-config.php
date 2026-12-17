<?php

declare(strict_types=1);

use OpenFGA\Client;

// Initialize the OpenFGA client
$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

// Store configuration
$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

\OpenFGA\write(\OpenFGA\tuple('user:charlie', 'viewer', 'document:old-doc'), $client, $storeId, $modelId);

// example: config
use function OpenFGA\{tuple, tuples, writes};

// Prepare write and delete operations
$writeTuples = tuples(
    tuple(user: 'user:anne', relation: 'viewer', object: 'document:budget'),
    tuple(user: 'user:bob', relation: 'editor', object: 'document:report'),
    // ... more write tuples
);

$deleteTuples = tuples(
    tuple(user: 'user:charlie', relation: 'viewer', object: 'document:old-doc'),
    // ... more delete tuples
);

// Fine-tune bulk write behavior for your specific needs
$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: $writeTuples,
    deletes: $deleteTuples,
    maxParallelRequests: 10, // Chunks sent at once with an async HTTP client (default: 1)
    maxTuplesPerChunk: 50, // Tuples per request (max: 100)
    maxRetries: 3, // Retry attempts per chunk (default: 0, max: 10)
    retryDelaySeconds: 1.0, // Initial retry delay in seconds (max: 30)
    stopOnFirstError: false, // Continue on failures
);

echo "Processed {$result->getTotalOperations()} operations\n";
echo 'Success rate: ' . ($result->getSuccessRate() * 100) . "%\n";
// end-example: config
