<?php

declare(strict_types=1);

use OpenFGA\Client;

$client = new Client(
    url: getenv('FGA_API_URL') ?: 'http://localhost:8080',
);

$storeId = getenv('FGA_STORE_ID') ?: throw new RuntimeException('Set FGA_STORE_ID to your store ID.');
$modelId = getenv('FGA_MODEL_ID') ?: throw new RuntimeException('Set FGA_MODEL_ID to your model ID.');

// Setup: Create some sample data for demonstration
use OpenFGA\Models\Collections\TupleKeys;
use OpenFGA\Models\TupleKey;

$client->writeTuples(
    store: $storeId,
    model: $modelId,
    writes: new TupleKeys([
        new TupleKey('user:anne', 'viewer', 'document:planning-doc'),
        new TupleKey('user:anne', 'editor', 'document:budget'),
        new TupleKey('user:bob', 'editor', 'document:planning-doc'),
    ]),
)->unwrap();

// example: helper
use function OpenFGA\{read, tuple};

// Every tuple on one object, across all pages
$tuples = read(
    client: $client,
    store: $storeId,
    tuple: tuple(user: '', relation: '', object: 'document:planning-doc'),
);

echo "Permissions for planning-doc:\n";

foreach ($tuples as $tuple) {
    echo "- {$tuple->getUser()} has {$tuple->getRelation()} access\n";
}
// end-example: helper

// example: client
// One user's tuples on one object type, a page at a time
$continuationToken = null;

echo "\nAnne's documents:\n";

do {
    $page = $client->readTuples(
        store: $storeId,
        tuple: tuple(user: 'user:anne', relation: '', object: 'document:'),
        pageSize: 50,
        continuationToken: $continuationToken,
    )->unwrap();

    foreach ($page->getTuples() as $tuple) {
        echo "- {$tuple->getKey()->getRelation()} on {$tuple->getKey()->getObject()}\n";
    }

    $continuationToken = $page->getContinuationToken();
} while (null !== $continuationToken);
// end-example: client
