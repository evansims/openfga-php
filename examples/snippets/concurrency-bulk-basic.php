<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: helper
use function OpenFGA\{tuple, tuples, writes};

$writes = [];

for ($i = 0; 1000 > $i; $i++) {
    $writes[] = tuple(user: "user:user_{$i}", relation: 'viewer', object: "document:doc_{$i}");
}

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: tuples(...$writes),
);

echo "Processed {$result->getTotalOperations()} operations\n";
echo 'Success rate: ' . ($result->getSuccessRate() * 100) . "%\n";
// end-example: helper

// example: api
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\TupleKey;
use OpenFGA\Responses\WriteTuplesResponseInterface;

$writes = [];
$deletes = [];

for ($i = 0; 1000 > $i; $i++) {
    $writes[] = new TupleKey(user: "user:user_{$i}", relation: 'editor', object: "document:doc_{$i}");
}

$result = $client->writeTuples(
    store: $storeId,
    model: $modelId,
    writes: new TupleKeys(...$writes),
    transactional: false,
)
    ->success(function (WriteTuplesResponseInterface $result): void {
        echo "Processed {$result->getTotalOperations()} operations\n";
        echo 'Success rate: ' . ($result->getSuccessRate() * 100) . "%\n";
    })
    ->failure(function (Throwable $error): void {
        echo "Error: {$error->getMessage()}\n";
    });
// end-example: api
