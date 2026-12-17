<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
);

$storeId = $_ENV['FGA_STORE_ID'];
$modelId = $_ENV['FGA_MODEL_ID'];

// example: helper
use function OpenFGA\{tuple, tuples, writes};

// Bulk operations using the writes() helper
$response = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: tuples(
        tuple('user:anne', 'viewer', 'document:roadmap'),
        tuple('user:bob', 'editor', 'document:roadmap'),
        tuple('user:alice', 'owner', 'document:roadmap'),
    ),
);

echo "✓ Wrote {$response->getSuccessfulChunks()} of {$response->getTotalChunks()} chunks\n";

foreach ($response->getErrors() as $error) {
    echo "✗ A chunk failed: {$error->getMessage()}\n";
}
// end-example: helper
