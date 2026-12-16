<?php

declare(strict_types=1);

$storeId = $_ENV['FGA_STORE_ID'];
$modelId = $_ENV['FGA_MODEL_ID'];

// example: parallelism
use OpenFGA\Client;
use Symfony\Component\HttpClient\HttplugClient;

use function OpenFGA\{tuple, tuples, writes};

$client = new Client(
    url: $_ENV['FGA_API_URL'] ?? 'http://localhost:8080',
    httpClient: new HttplugClient,
);

$grants = [];

for ($employee = 1; 200 >= $employee; ++$employee) {
    $grants[] = tuple("user:employee-{$employee}", 'viewer', 'document:handbook');
}

$result = writes(
    client: $client,
    store: $storeId,
    model: $modelId,
    writes: tuples(...$grants),
    maxTuplesPerChunk: 20,
    maxParallelRequests: 5,
);

echo "Wrote {$result->getSuccessfulChunks()} of {$result->getTotalChunks()} chunks, up to 5 at a time\n";
// end-example: parallelism
