<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// Setup: the engineering team can view the report
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\TupleKey;

$client->writeTuples(
    store: $storeId,
    model: $modelId,
    writes: new TupleKeys([
        new TupleKey('team:engineering#member', 'viewer', 'document:report'),
    ]),
)->unwrap();

// example: client
use function OpenFGA\{tuple, tuples};

// What if Anne joined the engineering team?
$result = $client->check(
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'viewer', 'document:report'),
    contextualTuples: tuples(
        tuple('user:anne', 'member', 'team:engineering'),
    ),
);

if ($result->failed()) {
    echo "Couldn't check: {$result->err()->getMessage()}\n";
} elseif ($result->unwrap()->getAllowed()) {
    echo "Anne would have viewer access through team membership\n";
} else {
    echo "Anne would not have viewer access through team membership\n";
}
// end-example: client

// The contextual tuple was never stored
$stored = $client->check(
    store: $storeId,
    model: $modelId,
    tuple: tuple('user:anne', 'viewer', 'document:report'),
)->unwrap();

echo $stored->getAllowed()
    ? "Anne can view the report\n"
    : "Anne still can't view the report\n";
