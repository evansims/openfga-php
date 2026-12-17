<?php

declare(strict_types=1);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// example: parallelism
use OpenFGA\Client;
use Symfony\Component\HttpClient\HttplugClient;

use function OpenFGA\{tuple, tuples, writes};

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
    httpClient: new HttplugClient,
);

$grants = [];

foreach (range(1, 200) as $employee) {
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
